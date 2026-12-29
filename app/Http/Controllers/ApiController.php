<?php

namespace App\Http\Controllers;

use App\Services\SyncOutbox;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApiController extends Controller
{
    const CAMPOS = ['clientes' => ['nome', 'cpf_cnpj', 'telefone', 'email', 'endereco'],
        'fornecedores' => ['nome', 'cnpj', 'contato', 'telefone', 'email', 'endereco'],
        'produtos' => ['nome', 'barcode', 'sku', 'categoria', 'unidade', 'custo', 'venda', 'estoque', 'minimo', 'fornecedor_id', 'ativo'],
        'users' => ['name', 'email', 'password', 'perfil']];

    public function __construct(private SyncOutbox $syncOutbox)
    {
        date_default_timezone_set('America/Fortaleza');
    }

    private function admin()
    {
        abort_unless(Auth::user()->perfil === 'admin', 403, 'Acesso restrito ao Administrador Total.');
    }

    private function permitir($e)
    {
        abort_unless(isset(self::CAMPOS[$e]), 404);

        if ($e === 'produtos' && request()->isMethod('post') && ! request()->filled('id')) {
            return;
        }

        if ($e !== 'clientes' && ! ($e === 'produtos' && request()->isMethod('get'))) {
            $this->admin();
        }
    }

    private function mover($p, $tipo, $qtd, $antes, $depois, $ref)
    {
        $id = DB::table('movimentos')->insertGetId(['produto_id' => $p, 'user_id' => Auth::id(), 'tipo' => $tipo, 'qtd' => $qtd, 'antes' => $antes, 'depois' => $depois, 'ref' => $ref, 'criado' => now()]);
        $this->syncOutbox->recordCurrent('movimentos', $id);
    }

    private function aberto()
    {
        return DB::table('caixas')->where('aberto', 1)->lockForUpdate()->first();
    }

    public function login(Request $r)
    {
        $d = $r->validate([
            'email' => 'required|email',
            'password' => 'required|min:8',
            'perfil_escolhido' => 'nullable|in:admin,operador',
        ]);
        abort_unless(
            DB::table('users')->exists(),
            422,
            'Nenhuma conta cadastrada. O responsável deve configurar o primeiro administrador pela tela de login.'
        );
        abort_unless(Auth::attempt(['email' => $d['email'], 'password' => $d['password']]), 422, 'E-mail ou senha incorretos.');
        $user = Auth::user();
        if (! empty($d['perfil_escolhido']) && $user->perfil !== $d['perfil_escolhido']) {
            Auth::logout();
            $r->session()->invalidate();
            $rotulo = $d['perfil_escolhido'] === 'admin' ? 'Administrador Total' : 'Funcionário (Operador)';
            abort(403, "Esta conta não possui permissão de {$rotulo}.");
        }
        $r->session()->regenerate();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'perfil' => $user->perfil,
            'token' => csrf_token(),
        ];
    }

    public function eu()
    {
        $u = Auth::user();

        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'perfil' => $u->perfil];
    }

    public function sair(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();

        return ['ok' => true];
    }

    public function listar($e)
    {
        $this->permitir($e);
        $q = DB::table($e)->orderBy($e === 'users' ? 'name' : 'nome');
        if ($e === 'users') {
            $q->select('id', 'name', 'email', 'perfil');
        }
        if ($e === 'produtos' && Auth::user()->perfil !== 'admin') {
            $q->select('id', 'nome', 'barcode', 'sku', 'categoria', 'unidade', 'venda', 'estoque', 'minimo', 'ativo', 'sync_conflict');
        }

        return $q->get();
    }

    public function salvar(Request $r, $e)
    {
        $this->permitir($e);
        $d = $r->only(self::CAMPOS[$e]);
        $id = $r->integer('id');
        if ($e === 'users') {
            $r->validate([
                'name' => 'required',
                'email' => 'required|email|unique:users,email,'.$id,
                'perfil' => 'required|in:admin,operador',
                'password' => ($id ? 'nullable' : 'required').'|min:8',
            ]);
            if (empty($d['password'])) {
                unset($d['password']);
            } else {
                $d['password'] = Hash::make($d['password']);
            }
        } else {
            $r->validate(['nome' => 'required']);
        }
        if ($e === 'produtos') {
            $r->validate([
                'venda' => 'required|numeric|min:0',
                'custo' => 'required|numeric|min:0',
                'estoque' => 'required|numeric|min:0',
                'minimo' => 'required|numeric|min:0',
                'fornecedor_id' => 'nullable|exists:fornecedores,id',
                'ativo' => 'required|boolean',
            ]);
        }
        DB::transaction(function () use ($e, $d, $id) {
            $antes = 0;
            if ($id) {
                abort_unless(DB::table($e)->where('id', $id)->exists(), 404, 'Registro não encontrado.');
            }
            if ($e === 'produtos' && $id) {
                $antes = (float) DB::table($e)->where('id', $id)->lockForUpdate()->value('estoque');
            }
            if ($e === 'produtos') {
                $d['estoque'] = (float) $d['estoque'];
            }
            $novo = $id;
            if ($id) {
                DB::table($e)->where('id', $id)->update($d);
            } else {
                $novo = DB::table($e)->insertGetId($d);
            }
            if ($e !== 'users') {
                $this->syncOutbox->recordCurrent($e, (int) $novo);
            }
            if ($e === 'produtos' && abs($d['estoque'] - $antes) > 0.0001) {
                $this->mover($novo, $d['estoque'] > $antes ? 'entrada' : 'saida', abs($d['estoque'] - $antes), $antes, $d['estoque'], 'Cadastro');
            }
        });

        return ['ok' => true];
    }

    public function excluir($e, $id)
    {
        $this->permitir($e);
        abort_if($e === 'users' && $id == Auth::id(), 422, 'Você não pode excluir o próprio usuário.');
        try {
            $exists = DB::table($e)->where('id', $id)->exists();
            DB::table($e)->where('id', $id)->delete();
            if ($exists && $e !== 'users') {
                $this->syncOutbox->recordDeleted($e, (int) $id);
            }
        } catch (QueryException $x) {
            abort(422, 'Registro em uso. Se for um produto, marque como inativo.');
        }

        return ['ok' => true];
    }

    private function totais($id)
    {
        return DB::table('vendas')->where('caixa_id', $id)->where('status', 'concluida')->groupBy('forma')->selectRaw('forma,SUM(total) t')->pluck('t', 'forma');
    }

    public function caixa()
    {
        $lista = DB::table('caixas')->orderByDesc('id')->limit(30)->get()->map(function ($c) {
            $c->totais = $this->totais($c->id);

            return $c;
        });
        $a = $lista->firstWhere('aberto', 1);

        $vendas = $a
            ? DB::table('vendas as v')
                ->leftJoin('users as u', 'u.id', '=', 'v.user_id')
                ->where('v.caixa_id', $a->id)
                ->orderByDesc('v.id')
                ->get(['v.*', 'u.name as operador'])
            : [];

        return ['caixas' => $lista, 'vendas' => $vendas];
    }

    public function abrirFechar(Request $r)
    {
        $d = $r->validate([
            'acao' => 'required|in:abrir,fechar',
            'valor' => 'required|numeric|min:0',
            'obs' => 'nullable|string|max:2000',
        ]);
        DB::transaction(function () use ($d) {
            $c = $this->aberto();
            if ($d['acao'] === 'abrir') {
                abort_if((bool) $c, 422, 'Já existe um caixa aberto.');
                $id = DB::table('caixas')->insertGetId(['aberto' => 1, 'abertura' => $d['valor'], 'aberto_em' => now()]);
                $this->syncOutbox->recordCurrent('caixas', $id);
            } else {
                abort_unless((bool) $c, 422, 'Não há caixa aberto.');
                DB::table('caixas')->where('id', $c->id)->update(['aberto' => null, 'valor_real' => $d['valor'], 'obs' => $d['obs'] ?? null, 'fechado_em' => now()]);
                $this->syncOutbox->recordCurrent('caixas', (int) $c->id);
            }
        });

        return ['ok' => true];
    }

    public function vender(Request $r)
    {
        $d = $r->validate([
            'itens' => 'required|array|min:1',
            'itens.*' => 'numeric|min:0.001',
            'forma' => 'required|in:dinheiro,credito,debito,pix',
            'desconto' => 'nullable|numeric|min:0',
            'pago' => 'nullable|numeric|min:0',
            'cliente' => 'nullable|string|max:120',
        ]);

        return DB::transaction(function () use ($d) {
            $c = $this->aberto();
            abort_unless((bool) $c, 422, 'Abra o caixa antes de vender.');
            $sub = 0;
            $linhas = [];
            foreach ($d['itens'] as $id => $qtd) {
                $p = DB::table('produtos')->where('id', $id)->where('ativo', 1)->lockForUpdate()->first();
                abort_unless((bool) $p, 422, 'Produto indisponível.');
                abort_if($qtd > $p->estoque, 422, "Estoque insuficiente de {$p->nome}.");
                $sub += round($qtd * $p->venda, 2);
                $linhas[] = [$p, $qtd];
            }
            $desc = $d['desconto'] ?? 0;
            abort_if($desc > $sub, 422, 'Desconto maior que o subtotal.');
            $total = round($sub - $desc, 2);
            $f = $d['forma'];
            $pago = $f === 'dinheiro' ? ($d['pago'] ?? 0) : $total;
            abort_if($f === 'dinheiro' && $pago < $total, 422, 'Valor pago menor que o total.');
            $troco = $f === 'dinheiro' ? $pago - $total : 0;
            $id = DB::table('vendas')->insertGetId([
                'caixa_id' => $c->id, 'user_id' => Auth::id(), 'cliente' => $d['cliente'] ?? null, 'subtotal' => $sub, 'desconto' => $desc,
                'total' => $total, 'forma' => $f, 'pago' => $pago, 'troco' => $troco, 'criada' => now(),
            ]);
            foreach ($linhas as [$p,$qtd]) {
                DB::table('venda_itens')->insert(['venda_id' => $id, 'produto_id' => $p->id, 'qtd' => $qtd, 'preco' => $p->venda]);
                DB::table('produtos')->where('id', $p->id)->decrement('estoque', $qtd);
                $this->syncOutbox->recordCurrent('produtos', (int) $p->id);
                $this->mover($p->id, 'venda', $qtd, $p->estoque, $p->estoque - $qtd, "Venda #$id");
            }
            $this->syncOutbox->recordCurrent('vendas', (int) $id);

            return ['id' => $id, 'troco' => $troco];
        });
    }

    public function cancelar($id)
    {
        $this->admin();
        DB::transaction(function () use ($id) {
            $c = $this->aberto();
            $v = DB::table('vendas')->where('id', $id)->lockForUpdate()->first();
            abort_unless($c && $v && $v->status === 'concluida' && $v->caixa_id == $c->id, 422, 'Só é possível cancelar venda do caixa aberto.');
            foreach (DB::table('venda_itens')->where('venda_id', $id)->get() as $i) {
                $a = DB::table('produtos')->where('id', $i->produto_id)->lockForUpdate()->value('estoque');
                DB::table('produtos')->where('id', $i->produto_id)->increment('estoque', $i->qtd);
                $this->syncOutbox->recordCurrent('produtos', (int) $i->produto_id);
                $this->mover($i->produto_id, 'entrada', $i->qtd, $a, $a + $i->qtd, "Cancelamento venda #$id");
            }
            DB::table('vendas')->where('id', $id)->update(['status' => 'cancelada']);
            $this->syncOutbox->recordCurrent('vendas', (int) $id);
        });

        return ['ok' => true];
    }

    public function painel(Request $r)
    {
        $temPeriodo = $r->has('de') || $r->has('ate');
        if ($temPeriodo) {
            $this->admin();
        }
        if ($temPeriodo) {
            $periodo = $r->validate([
                'de' => 'required|date_format:Y-m-d',
                'ate' => 'required|date_format:Y-m-d',
            ]);
            abort_if($periodo['de'] > $periodo['ate'], 422, 'A data inicial deve ser anterior ou igual à data final.');
            $de = $periodo['de'];
            $ate = $periodo['ate'];
        } else {
            $de = now()->toDateString();
            $ate = $de;
        }
        $vendas = fn () => DB::table('vendas')->where('status', 'concluida')->whereBetween('criada', ["$de 00:00:00", "$ate 23:59:59"]);
        $itens = fn () => DB::table('venda_itens as i')->join('produtos as p', 'p.id', '=', 'i.produto_id')->whereIn('i.venda_id', $vendas()->select('id'));
        $ini = $r->has('de') ? $de : now()->subDays(6)->toDateString();

        return [
            'resumo' => $vendas()->selectRaw('COUNT(*) n,COALESCE(SUM(total),0) total,COALESCE(AVG(total),0) medio,COALESCE(SUM(desconto),0) descontos')->first(),
            'dias' => DB::table('vendas')->where('status', 'concluida')->whereBetween('criada', ["$ini 00:00:00", "$ate 23:59:59"])->selectRaw('DATE(criada) d,SUM(total) t')->groupBy('d')->orderByDesc('d')->limit(30)->get()->reverse()->values(),
            'grupos' => $r->has('de') ? $vendas()->selectRaw('forma nome,SUM(total) t')->groupBy('forma')->get() : $itens()->selectRaw('p.categoria nome,SUM(i.qtd*i.preco) t')->groupBy('p.categoria')->get(),
            'top' => $itens()->selectRaw('p.nome,SUM(i.qtd) qtd,SUM(i.qtd*i.preco) faturamento')->groupBy('p.id', 'p.nome')->orderByDesc('qtd')->limit(10)->get(),
            'recentes' => $vendas()->orderByDesc('id')->limit(10)->get(['id', 'forma', 'total']),
            'baixo' => DB::table('produtos')->where('ativo', 1)->whereColumn('estoque', '<=', 'minimo')->get(['nome', 'estoque']),
            'ativos' => DB::table('produtos')->where('ativo', 1)->count(),
            'movimentos' => DB::table('movimentos as m')
                ->join('produtos as p', 'p.id', '=', 'm.produto_id')
                ->leftJoin('users as u', 'u.id', '=', 'm.user_id')
                ->whereBetween('m.criado', ["$de 00:00:00", "$ate 23:59:59"])
                ->orderByDesc('m.id')
                ->limit(20)
                ->get(['p.nome', 'u.name as operador', 'm.tipo', 'm.qtd', 'm.antes', 'm.depois', 'm.ref']),
        ];
    }

    public function pontuar(Request $r, $id)
    {
        $delta = (int) $r->validate(['delta' => 'required|integer|in:-1,1'])['delta'];

        return DB::transaction(function () use ($id, $delta) {
            $cliente = DB::table('clientes')->where('id', $id)->lockForUpdate()->first();
            abort_unless((bool) $cliente, 404, 'Cliente não encontrado.');
            $pontos = max(0, min(10, (int) $cliente->pontos + $delta));
            abort_if($pontos === (int) $cliente->pontos, 422, $delta > 0 ? 'Este cliente já completou os 10 pontos.' : 'O cartão já está sem pontos.');
            DB::table('clientes')->where('id', $id)->update(['pontos' => $pontos]);
            $this->syncOutbox->recordCurrent('clientes', (int) $id);

            return ['pontos' => $pontos];
        });
    }
}
