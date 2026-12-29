@extends('layouts.app')
@section('title', 'Caixa')
@section('content')
<div class="panel p-5 mb-6 flex flex-wrap items-center justify-between gap-4">
  <div>
    <div id="caixa-icone" class="text-slate-300 font-semibold">Caixa Fechado</div>
    <div id="caixa-detalhe" class="text-xs text-slate-400 mt-1"></div>
  </div>
  <button id="btn-toggle-caixa" onclick="abrirModalCaixa()" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm">
    Abrir Caixa
  </button>
</div>

<div id="vendas-caixa-card" class="panel p-5 mb-6 hidden">
  <h2 class="text-sm font-semibold text-white mb-4">Vendas do Caixa Aberto</h2>
  <div id="vendas-caixa-lista" class="overflow-x-auto"></div>
</div>

<div class="panel p-5">
  <h2 class="text-sm font-semibold text-white mb-4">Histórico de Caixas</h2>
  <div id="historico-caixas" class="text-sm text-slate-400 text-center py-6">Nenhum caixa encerrado ainda</div>
</div>

<div id="modal-caixa" class="fixed inset-0 bg-black/75 hidden items-center justify-center z-50 p-4">
  <form id="form-caixa" class="panel w-full max-w-md p-6 space-y-4">
    <h3 id="modal-caixa-titulo" class="text-lg font-semibold text-white">Abrir Caixa</h3>
    <input name="valor" type="number" step="0.01" min="0" required placeholder="Valor (R$)" class="input-dark">
    <textarea name="obs" rows="2" placeholder="Observações (opcional)" class="input-dark"></textarea>
    <div class="flex justify-end gap-2">
      <button type="button" onclick="fecharModalCaixa()" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 text-sm">Cancelar</button>
      <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white font-semibold text-sm">Confirmar</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
let caixaAtual = null;

function abrirModalCaixa() {
  document.getElementById('modal-caixa-titulo').textContent = caixaAtual ? 'Fechar Caixa' : 'Abrir Caixa';
  const m = document.getElementById('modal-caixa');
  m.classList.remove('hidden'); m.classList.add('flex');
}
function fecharModalCaixa() {
  const m = document.getElementById('modal-caixa');
  m.classList.add('hidden'); m.classList.remove('flex');
}

async function cancelarVenda(id) {
  if (!confirm(`Cancelar a venda #${id}? O estoque será estornado.`)) return;
  await api(`vendas/${id}/cancelar`, {}, 'POST');
  carregarCaixa();
}

document.getElementById('form-caixa').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = Object.fromEntries(new FormData(e.target));
  await api('caixa', { acao: caixaAtual ? 'fechar' : 'abrir', ...fd }, 'POST');
  fecharModalCaixa();
  carregarCaixa();
});

async function carregarCaixa() {
  try {
    const d = await api('caixa');
    const lista = d.caixas || [];
    caixaAtual = lista.find(c => Number(c.aberto) === 1) || null;
    const btn = document.getElementById('btn-toggle-caixa');
    const icone = document.getElementById('caixa-icone');
    const somaTotais = c => Object.values(c.totais || {}).reduce((s, v) => s + Number(v || 0), 0);

    if (caixaAtual) {
      const esperado = Number(caixaAtual.abertura || 0) + Number((caixaAtual.totais || {}).dinheiro || 0);
      icone.textContent = 'Caixa Aberto';
      icone.className = 'text-emerald-400 font-semibold';
      document.getElementById('caixa-detalhe').textContent =
        `Abertura: ${BRL(caixaAtual.abertura)} | Vendas: ${BRL(somaTotais(caixaAtual))} | Esperado em dinheiro: ${BRL(esperado)}`;
      btn.textContent = 'Fechar Caixa';
      btn.className = 'px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 text-white font-semibold text-sm';

      const vendas = d.vendas || [];
      const card = document.getElementById('vendas-caixa-card');
      card.classList.remove('hidden');
      document.getElementById('vendas-caixa-lista').innerHTML = vendas.length ? `
        <table class="w-full text-sm text-left">
          <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
            <tr><th class="py-2">Nº</th><th class="py-2">Cliente</th><th class="py-2">Operador</th><th class="py-2">Forma</th><th class="py-2">Total</th><th class="py-2">Status</th><th class="py-2 text-right">Ações</th></tr>
          </thead>
          <tbody>
            ${vendas.map(v => `
              <tr class="border-b border-slate-800/60">
                <td class="py-2">#${v.id}</td>
                <td class="py-2 text-slate-300">${ESC(v.cliente || '-')}</td>
                <td class="py-2 text-slate-300">${ESC(v.operador || '-')}</td>
                <td class="py-2 text-slate-400">${ESC(v.forma)}</td>
                <td class="py-2 text-white font-medium">${BRL(v.total)}</td>
                <td class="py-2"><span class="text-xs px-2 py-0.5 rounded ${v.status === 'concluida' ? 'bg-emerald-950 text-emerald-300' : 'bg-rose-950 text-rose-300'}">${ESC(v.status)}</span></td>
                <td class="py-2 text-right">
                  ${(v.status === 'concluida' && (sessionStorage.getItem('perfil') === 'admin')) ? `<button onclick="cancelarVenda(${v.id})" class="text-xs text-rose-400 hover:underline">Cancelar venda</button>` : '-'}
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>` : '<div class="text-sm text-slate-400">Nenhuma venda neste caixa ainda.</div>';
    } else {
      icone.textContent = 'Caixa Fechado';
      icone.className = 'text-slate-300 font-semibold';
      document.getElementById('caixa-detalhe').textContent = '';
      btn.textContent = 'Abrir Caixa';
      btn.className = 'px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm';
      document.getElementById('vendas-caixa-card').classList.add('hidden');
    }

    const encerrados = lista.filter(c => Number(c.aberto) !== 1);
    if (encerrados.length) {
      document.getElementById('historico-caixas').className = 'overflow-x-auto';
      document.getElementById('historico-caixas').innerHTML = `
        <table class="w-full text-sm text-left">
          <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
            <tr><th class="py-2">Abertura</th><th class="py-2">Fechamento</th><th class="py-2">Total Vendas</th><th class="py-2">Valor Conferido</th></tr>
          </thead>
          <tbody>
            ${encerrados.map(h => `<tr class="border-b border-slate-800/60"><td class="py-2">${ESC(h.aberto_em)}</td><td class="py-2">${ESC(h.fechado_em || '-')}</td><td class="py-2">${BRL(somaTotais(h))}</td><td class="py-2">${BRL(h.valor_real)}</td></tr>`).join('')}
          </tbody>
        </table>`;
    }
  } catch (_) {}
}
carregarCaixa();
</script>
@endpush
