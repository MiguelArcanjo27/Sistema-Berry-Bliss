@extends('layouts.app')
@section('title', 'Relatórios')
@section('content')
<div class="flex flex-wrap items-center gap-3 mb-5">
  <div class="flex items-center gap-2 text-sm">
    <span class="text-slate-400">De</span>
    <input id="data-de" type="date" value="{{ now()->subDays(30)->format('Y-m-d') }}" class="input-dark w-auto">
  </div>
  <div class="flex items-center gap-2 text-sm">
    <span class="text-slate-400">Até</span>
    <input id="data-ate" type="date" value="{{ now()->format('Y-m-d') }}" class="input-dark w-auto">
  </div>
  <button onclick="loadRel()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm">Filtrar</button>
  <span id="badge-vendas" class="text-xs px-3 py-1.5 rounded-full bg-slate-800 text-slate-300">0 vendas no período</span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="panel p-4"><div class="text-xs text-slate-400">Receita Total</div><div id="rel-receita" class="text-2xl font-bold text-white mt-1">R$ 0,00</div></div>
  <div class="panel p-4"><div class="text-xs text-slate-400">Ticket Médio</div><div id="rel-ticket" class="text-2xl font-bold text-white mt-1">R$ 0,00</div></div>
  <div class="panel p-4"><div class="text-xs text-slate-400">Total de Vendas</div><div id="rel-total-vendas" class="text-2xl font-bold text-white mt-1">0</div></div>
  <div class="panel p-4"><div class="text-xs text-slate-400">Descontos</div><div id="rel-descontos" class="text-2xl font-bold text-white mt-1">R$ 0,00</div></div>
</div>

<div class="panel p-5 mb-6">
  <h2 class="text-sm font-semibold text-white mb-3">Vendas no Período</h2>
  <canvas id="rel-chart" height="90"></canvas>
  <p id="rel-chart-offline" class="hidden text-sm text-slate-400">Gráfico indisponível sem internet.</p>
</div>

<div class="panel p-5 mb-6">
  <h2 class="text-sm font-semibold text-white mb-3">Vendas do Caixa Atual (Cancelamento)</h2>
  <div id="rel-vendas-caixa" class="text-sm text-slate-400 text-center py-4">Nenhuma venda no caixa aberto</div>
</div>

<div class="panel p-5 mb-6">
  <h2 class="text-sm font-semibold text-white mb-3">Produtos Mais Vendidos</h2>
  <div id="rel-top-produtos" class="text-sm text-slate-400 text-center py-4">Sem dados no período</div>
</div>

<div class="panel p-5">
  <h2 class="text-sm font-semibold text-white mb-3">Últimas Movimentações de Estoque</h2>
  <div id="rel-movimentos" class="text-sm text-slate-400 text-center py-4">Sem movimentações</div>
</div>
@endsection

@push('scripts')
<script>
let relChart = null;

async function cancelarVendaRel(id) {
  if (!confirm(`Cancelar a venda #${id}? O estoque será estornado.`)) return;
  await api(`vendas/${id}/cancelar`, {}, 'POST');
  loadRel();
}

async function loadRel() {
  try {
    const de = document.getElementById('data-de').value;
    const ate = document.getElementById('data-ate').value;
    const [d, cx] = await Promise.all([
      api(`painel?de=${de}&ate=${ate}`),
      api('caixa')
    ]);

    const r = d.resumo || {};
    document.getElementById('rel-receita').textContent = BRL(r.total || 0);
    document.getElementById('rel-ticket').textContent = BRL(r.medio || 0);
    document.getElementById('rel-total-vendas').textContent = r.n || 0;
    document.getElementById('rel-descontos').textContent = BRL(r.descontos || 0);
    document.getElementById('badge-vendas').textContent = `${r.n || 0} vendas no período`;

    const dias = d.dias || [];
    const vendasCx = cx.vendas || [];
    const boxVendas = document.getElementById('rel-vendas-caixa');
    if (vendasCx.length) {
      boxVendas.className = 'overflow-x-auto';
      boxVendas.innerHTML = `
        <table class="w-full text-sm text-left">
          <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
            <tr><th class="py-2">Nº</th><th class="py-2">Cliente</th><th class="py-2">Operador</th><th class="py-2">Forma</th><th class="py-2">Total</th><th class="py-2">Status</th><th class="py-2 text-right">Ações</th></tr>
          </thead>
          <tbody>
            ${vendasCx.map(v => `
              <tr class="border-b border-slate-800/60">
                <td class="py-2">#${v.id}</td>
                <td class="py-2 text-slate-300">${ESC(v.cliente || '-')}</td>
                <td class="py-2 text-slate-300">${ESC(v.operador || '-')}</td>
                <td class="py-2 text-slate-400">${ESC(v.forma)}</td>
                <td class="py-2 text-white font-medium">${BRL(v.total)}</td>
                <td class="py-2"><span class="text-xs px-2 py-0.5 rounded ${v.status === 'concluida' ? 'bg-emerald-950 text-emerald-300' : 'bg-rose-950 text-rose-300'}">${ESC(v.status)}</span></td>
                <td class="py-2 text-right">
                  ${v.status === 'concluida' ? `<button onclick="cancelarVendaRel(${v.id})" class="text-xs text-rose-400 hover:underline">Cancelar venda</button>` : '-'}
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>`;
    } else {
      boxVendas.className = 'text-sm text-slate-400 text-center py-4';
      boxVendas.textContent = 'Nenhuma venda no caixa aberto';
    }

    const top = d.top || [];
    const boxTop = document.getElementById('rel-top-produtos');
    if (top.length) {
      boxTop.className = 'overflow-x-auto';
      boxTop.innerHTML = `
        <table class="w-full text-sm text-left">
          <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
            <tr><th class="py-2">#</th><th class="py-2">Produto</th><th class="py-2">Qtd Vendida</th><th class="py-2 text-right">Faturamento</th></tr>
          </thead>
          <tbody>
            ${top.map((p, i) => `<tr class="border-b border-slate-800/60"><td class="py-2">${i + 1}</td><td class="py-2 text-white">${ESC(p.nome)}</td><td class="py-2">${Number(p.qtd)}</td><td class="py-2 text-right">${BRL(p.faturamento)}</td></tr>`).join('')}
          </tbody>
        </table>`;
    } else {
      boxTop.className = 'text-sm text-slate-400 text-center py-4';
      boxTop.textContent = 'Sem dados no período';
    }

    const movs = d.movimentos || [];
    const boxMovs = document.getElementById('rel-movimentos');
    if (movs.length) {
      boxMovs.className = 'overflow-x-auto';
      boxMovs.innerHTML = `
        <table class="w-full text-sm text-left">
          <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
            <tr><th class="py-2">Produto</th><th class="py-2">Responsável</th><th class="py-2">Tipo</th><th class="py-2">Qtd</th><th class="py-2">Estoque</th><th class="py-2">Referência</th></tr>
          </thead>
          <tbody>
            ${movs.map(m => `<tr class="border-b border-slate-800/60"><td class="py-2 text-white">${ESC(m.nome)}</td><td class="py-2">${ESC(m.operador || '-')}</td><td class="py-2">${ESC(m.tipo)}</td><td class="py-2">${Number(m.qtd)}</td><td class="py-2">${Number(m.antes)} &rarr; ${Number(m.depois)}</td><td class="py-2 text-slate-400">${ESC(m.ref)}</td></tr>`).join('')}
          </tbody>
        </table>`;
    } else {
      boxMovs.className = 'text-sm text-slate-400 text-center py-4';
      boxMovs.textContent = 'Sem movimentações';
    }

    const chartLibrary = await window.chartReady;
    if (chartLibrary) {
      if (relChart) relChart.destroy();
      document.getElementById('rel-chart').classList.remove('hidden');
      document.getElementById('rel-chart-offline').classList.add('hidden');
      relChart = new chartLibrary.Chart(document.getElementById('rel-chart'), {
        type: 'line',
        data: { labels: dias.map(x => x.d), datasets: [{ label: 'Receita', data: dias.map(x => Number(x.t || 0)), borderColor: '#3b82f6', fill: false }] },
        options: { plugins: { legend: { display: false } } }
      });
    } else {
      document.getElementById('rel-chart').classList.add('hidden');
      document.getElementById('rel-chart-offline').classList.remove('hidden');
    }
  } catch (_) {}
}
loadRel();
</script>
@endpush
