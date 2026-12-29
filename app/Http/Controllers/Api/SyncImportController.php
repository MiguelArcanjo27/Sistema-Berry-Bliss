<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SyncImporter;
use App\Services\SyncOutbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SyncImportController extends Controller
{
    private const EVENT_RULES = [
        'fornecedores' => [
            'nome' => 'required|string|max:255',
            'cnpj' => 'nullable|string|max:255',
            'contato' => 'nullable|string|max:255',
            'telefone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'endereco' => 'nullable|string|max:255',
        ],
        'clientes' => [
            'nome' => 'required|string|max:255',
            'cpf_cnpj' => 'nullable|string|max:255',
            'telefone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'endereco' => 'nullable|string|max:255',
            'pontos' => 'required|integer|min:0',
        ],
        'produtos' => [
            'nome' => 'required|string|max:255',
            'barcode' => 'nullable|string|max:40',
            'sku' => 'nullable|string|max:40',
            'categoria' => 'nullable|string|max:40',
            'unidade' => 'nullable|string|max:40',
            'custo' => 'required|numeric|min:0',
            'venda' => 'required|numeric|min:0',
            'estoque' => 'required|numeric',
            'minimo' => 'required|numeric|min:0',
            'fornecedor_id' => 'nullable|integer|min:1',
            'ativo' => 'required|boolean',
        ],
        'caixas' => [
            'aberto' => 'nullable|boolean',
            'abertura' => 'required|numeric|min:0',
            'valor_real' => 'nullable|numeric|min:0',
            'obs' => 'nullable|string|max:2000',
            'aberto_em' => 'required|date',
            'fechado_em' => 'nullable|date',
        ],
        'vendas' => [
            'caixa_id' => 'required|integer|min:1',
            'cliente' => 'nullable|string|max:120',
            'subtotal' => 'required|numeric|min:0',
            'desconto' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'forma' => 'required|in:dinheiro,credito,debito,pix',
            'status' => 'required|in:concluida,cancelada',
            'pago' => 'required|numeric|min:0',
            'troco' => 'required|numeric|min:0',
            'criada' => 'required|date',
            'operador_email' => 'nullable|email|max:255',
            'itens' => 'required|array|min:1',
            'itens.*.produto_id' => 'required|integer|min:1',
            'itens.*.qtd' => 'required|numeric|min:0.001',
            'itens.*.preco' => 'required|numeric|min:0',
        ],
        'movimentos' => [
            'produto_id' => 'required|integer|min:1',
            'tipo' => 'required|in:entrada,saida,venda',
            'qtd' => 'required|numeric|min:0',
            'antes' => 'required|numeric',
            'depois' => 'required|numeric',
            'ref' => 'required|string|max:255',
            'criado' => 'required|date',
            'operador_email' => 'nullable|email|max:255',
        ],
    ];

    public function store(Request $request, SyncImporter $importer): array
    {
        $secret = config('services.sync.shared_secret');
        $allowedStoreId = config('services.sync.allowed_store_id');

        abort_unless(
            is_string($secret) && strlen($secret) >= 32 && is_string($allowedStoreId) && $allowedStoreId !== '',
            503,
            'A integração de sincronização não está configurada.'
        );

        $token = $request->bearerToken();
        abort_unless(is_string($token) && hash_equals($secret, $token), 401, 'Token de sincronização inválido.');

        $storeId = $request->validate(['store_id' => 'required|uuid'])['store_id'];
        abort_unless(hash_equals($allowedStoreId, $storeId), 403, 'Loja não autorizada para sincronização.');

        $events = $request->validate([
            'events' => 'required|array|min:1|max:100',
            'events.*' => 'required|array',
        ])['events'];

        $accepted = [];
        foreach ($events as $event) {
            $identity = Validator::make($event, [
                'event_id' => 'required|uuid',
                'entity' => 'required|string|in:'.implode(',', SyncOutbox::ENTITIES),
                'local_id' => 'required|integer|min:1',
                'action' => 'required|in:upsert,delete',
            ])->validate();

            $rules = self::EVENT_RULES[$identity['entity']];
            $eventRules = [
                'event_id' => 'required|uuid',
                'entity' => 'required|string|in:'.implode(',', SyncOutbox::ENTITIES),
                'local_id' => 'required|integer|min:1',
                'action' => 'required|in:upsert,delete',
                'payload' => $identity['action'] === 'upsert' ? ['required', 'array'] : ['nullable', 'array'],
            ];

            foreach ($rules as $field => $rule) {
                $eventRules["payload.{$field}"] = $rule;
            }

            $validated = Validator::make($event, $eventRules)->validate();
            $validated['payload'] = $identity['action'] === 'upsert'
                ? Validator::make($validated['payload'], $rules)->validate()
                : null;

            $importer->import($storeId, $validated);
            $accepted[] = $validated['event_id'];
        }

        return ['accepted' => $accepted];
    }
}
