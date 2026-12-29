@extends('layouts.app')
@section('title', 'PDV')
@section('content')
<div id="alerta-caixa" class="hidden mb-4 px-4 py-3 rounded-lg bg-amber-950/50 border border-amber-700/60 text-amber-300 text-sm">
  Nenhum caixa aberto. <a href="{{ route('caixa') }}" class="underline font-semibold">Abra um caixa</a> para registrar vendas.
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
  <div class="lg:col-span-8 space-y-4">
    <input id="busca-pdv" type="text" placeholder="Buscar por nome, código de barras ou SKU..." class="input-dark">
    <div id="lista-produtos-pdv" class="panel min-h-[420px] p-6 flex flex-col items-center justify-center text-slate-500">
      <div class="text-sm">Digite para buscar produtos</div>
    </div>
  </div>

  <div class="lg:col-span-4 panel p-5 flex flex-col justify-between min-h-[480px]">
    <div>
      <div class="flex items-center justify-between pb-3 border-b border-slate-800">
        <h2 class="font-semibold text-white">Carrinho</h2>
        <span id="cart-count" class="text-xs px-2 py-0.5 rounded bg-slate-800 text-slate-300">0 itens</span>
      </div>
      <div id="cart-items" class="py-4 space-y-2 text-sm text-slate-400 text-center">Carrinho vazio</div>
    </div>

    <div class="pt-4 border-t border-slate-800 space-y-3">
      <input id="pdv-cliente" type="text" placeholder="Cliente (opcional)" class="input-dark text-sm">
      <div class="grid grid-cols-2 gap-2">
        <input id="pdv-desconto" type="number" step="0.01" min="0" placeholder="Desconto R$" class="input-dark text-sm">
        <select id="pdv-forma" class="input-dark text-sm">
          <option value="pix">PIX</option>
          <option value="dinheiro">Dinheiro</option>
          <option value="credito">Crédito</option>
          <option value="debito">Débito</option>
        </select>
      </div>
      <input id="pdv-pago" type="number" step="0.01" min="0" placeholder="Valor pago (R$)" class="input-dark text-sm">
      <div id="troco-box" class="text-xs text-emerald-400 hidden"></div>
      <div class="flex items-center justify-between text-base font-bold text-white">
        <span>Total</span>
        <span id="cart-total" class="text-blue-400">R$ 0,00</span>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <button onclick="limparCarrinho()" class="py-2.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-sm">Limpar</button>
        <button onclick="finalizarVenda()" class="py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm">Finalizar</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
let produtosCache = [];
let carrinho = [];

function calcTotal() {
  const subtotal = carrinho.reduce((s, i) => s + i.qtd * i.preco, 0);
  const desc = Number(document.getElementById('pdv-desconto').value || 0);
  return Math.max(0, subtotal - desc);
}

function atualizarTroco() {
  const total = calcTotal();
  const pago = Number(document.getElementById('pdv-pago').value || 0);
  const box = document.getElementById('troco-box');
  if (pago > total && total > 0) {
    box.textContent = 'Troco: ' + BRL(pago - total);
    box.classList.remove('hidden');
  } else {
    box.classList.add('hidden');
  }
}

function renderCarrinho() {
  const el = document.getElementById('cart-items');
  const count = document.getElementById('cart-count');
  const totalEl = document.getElementById('cart-total');
  count.textContent = carrinho.reduce((s, i) => s + i.qtd, 0) + ' itens';
  if (!carrinho.length) {
    el.className = 'py-4 space-y-2 text-sm text-slate-400 text-center';
    el.innerHTML = 'Carrinho vazio';
    totalEl.textContent = BRL(0);
    atualizarTroco();
    return;
  }
  totalEl.textContent = BRL(calcTotal());
  atualizarTroco();
  el.className = 'py-3 space-y-2 text-sm';
  el.innerHTML = carrinho.map((item, idx) => `
    <div class="flex items-center justify-between bg-slate-900/70 px-3 py-2 rounded-lg">
      <div>
        <div class="text-white font-medium">${ESC(item.nome)}</div>
        <div class="text-xs text-slate-400">${item.qtd}x ${BRL(item.preco)}</div>
      </div>
      <button onclick="removerItem(${idx})" class="text-rose-400 text-xs hover:underline">Remover</button>
    </div>
  `).join('');
}

function adicionarItem(id) {
  const p = produtosCache.find(x => x.id === id);
  if (!p) return;
  const existente = carrinho.find(x => x.produto_id === p.id);
  const proxQtd = (existente ? existente.qtd : 0) + 1;
  if (proxQtd > Number(p.estoque)) return alert('Estoque insuficiente.');
  if (existente) existente.qtd = proxQtd;
  else carrinho.push({ produto_id: p.id, nome: p.nome, preco: Number(p.venda), qtd: 1 });
  renderCarrinho();
}

function removerItem(idx) { carrinho.splice(idx, 1); renderCarrinho(); }
function limparCarrinho() { carrinho = []; renderCarrinho(); }

async function finalizarVenda() {
  if (!carrinho.length) return alert('Adicione itens ao carrinho.');
  const itensMap = {};
  carrinho.forEach(i => { itensMap[i.produto_id] = i.qtd; });
  const desconto = Number(document.getElementById('pdv-desconto').value || 0);
  const forma = document.getElementById('pdv-forma').value;
  const total = calcTotal();
  const pago = Number(document.getElementById('pdv-pago').value || (forma === 'dinheiro' ? total : 0));
  const cliente = document.getElementById('pdv-cliente').value.trim() || null;

  const res = await api('vendas', { itens: itensMap, desconto, forma, pago, cliente }, 'POST');
  alert(`Venda #${res.id} registrada! Troco: ${BRL(res.troco || 0)}`);
  limparCarrinho();
  document.getElementById('pdv-desconto').value = '';
  document.getElementById('pdv-pago').value = '';
  produtosCache = (await api('dados/produtos')).filter(p => Number(p.ativo) === 1);
}

document.getElementById('pdv-desconto').addEventListener('input', renderCarrinho);
document.getElementById('pdv-pago').addEventListener('input', atualizarTroco);

document.getElementById('busca-pdv').addEventListener('input', (e) => {
  const q = e.target.value.trim().toLowerCase();
  const box = document.getElementById('lista-produtos-pdv');
  if (!q) {
    box.className = 'panel min-h-[420px] p-6 flex flex-col items-center justify-center text-slate-500';
    box.innerHTML = '<div class="text-sm">Digite para buscar produtos</div>';
    return;
  }
  const matches = produtosCache.filter(p =>
    (p.nome || '').toLowerCase().includes(q) ||
    (p.barcode || '').toLowerCase().includes(q) ||
    (p.sku || '').toLowerCase().includes(q)
  );
  box.className = 'panel p-4 grid grid-cols-1 sm:grid-cols-2 gap-3';
  box.innerHTML = matches.length ? matches.map(p => `
    <button onclick="adicionarItem(${p.id})" class="text-left p-3 rounded-lg bg-slate-900 hover:bg-slate-800 border border-slate-800">
      <div class="font-semibold text-white">${ESC(p.nome)}</div>
      <div class="text-xs text-slate-400 mt-1">Estoque: ${Number(p.estoque)} | ${BRL(p.venda)}</div>
    </button>
  `).join('') : '<div class="text-slate-400 text-sm">Nenhum produto encontrado.</div>';
});

(async function initPDV() {
  try {
    const cx = await api('caixa');
    const aberto = (cx.caixas || []).find(c => Number(c.aberto) === 1);
    if (!aberto) document.getElementById('alerta-caixa').classList.remove('hidden');
    produtosCache = (await api('dados/produtos')).filter(p => Number(p.ativo) === 1);
  } catch (_) {}
})();
</script>
@endpush
