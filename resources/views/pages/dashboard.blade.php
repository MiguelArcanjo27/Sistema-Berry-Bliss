@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  <div class="panel p-4 bg-gradient-to-br from-blue-950/60 to-[#0b1322] flex items-center justify-between">
    <div><div class="text-[11px] uppercase tracking-wider text-slate-400">Vendas Hoje</div><div id="kpi-vendas-hoje" class="text-2xl font-bold text-white mt-1">R$ 0,00</div></div>
    <div class="w-9 h-9 rounded-lg bg-blue-500/20 text-blue-300 flex items-center justify-center font-bold">$</div>
  </div>
  <div class="panel p-4 bg-gradient-to-br from-teal-950/60 to-[#0b1322] flex items-center justify-between">
    <div><div class="text-[11px] uppercase tracking-wider text-slate-400">Vendas Hoje (Qtd)</div><div id="kpi-qtd-hoje" class="text-2xl font-bold text-white mt-1">0</div></div>
    <div class="w-9 h-9 rounded-lg bg-teal-500/20 text-teal-300 flex items-center justify-center font-bold">#</div>
  </div>
  <div class="panel p-4 bg-gradient-to-br from-purple-950/60 to-[#0b1322] flex items-center justify-between">
    <div><div class="text-[11px] uppercase tracking-wider text-slate-400">Ticket Médio</div><div id="kpi-ticket" class="text-2xl font-bold text-white mt-1">R$ 0,00</div></div>
    <div class="w-9 h-9 rounded-lg bg-purple-500/20 text-purple-300 flex items-center justify-center font-bold">%</div>
  </div>
  <div class="panel p-4 bg-gradient-to-br from-amber-950/40 to-[#0b1322] flex items-center justify-between">
    <div><div class="text-[11px] uppercase tracking-wider text-slate-400">Produtos Ativos</div><div id="kpi-produtos" class="text-2xl font-bold text-white mt-1">0</div></div>
    <div class="w-9 h-9 rounded-lg bg-amber-500/20 text-amber-300 flex items-center justify-center font-bold">[]</div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
  <div class="panel p-5">
    <h2 class="text-sm font-semibold text-white mb-4">Vendas dos Últimos 7 Dias</h2>
    <canvas id="chart-7d" height="140"></canvas>
    <p id="chart-7d-offline" class="hidden text-sm text-slate-400">Gráfico indisponível sem internet.</p>
  </div>
  <div class="panel p-5">
    <h2 class="text-sm font-semibold text-white mb-4">Vendas por Categoria</h2>
    <canvas id="chart-cat" height="140"></canvas>
    <p id="chart-cat-offline" class="hidden text-sm text-slate-400">Gráfico indisponível sem internet.</p>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
  <div class="panel p-5">
    <h2 class="text-sm font-semibold text-white mb-3">Vendas Recentes</h2>
    <div id="vendas-recentes" class="text-sm text-slate-400">Nenhuma venda registrada</div>
  </div>
  <div class="panel p-5">
    <h2 id="estoque-baixo-title" class="text-sm font-semibold text-amber-400 mb-3">Estoque Baixo (0)</h2>
    <div id="estoque-baixo-lista" class="space-y-2 text-sm text-slate-300">Nenhum produto abaixo do mínimo.</div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(async function loadDashboard() {
  try {
    const d = await api('painel');
    const r = d.resumo || {};
    document.getElementById('kpi-vendas-hoje').textContent = BRL(r.total || 0);
    document.getElementById('kpi-qtd-hoje').textContent = r.n || 0;
    document.getElementById('kpi-ticket').textContent = BRL(r.medio || 0);
    document.getElementById('kpi-produtos').textContent = d.ativos || 0;

    const dias = d.dias || [];
    const recentes = d.recentes || [];
    document.getElementById('vendas-recentes').innerHTML = recentes.length
      ? recentes.map(v => `<div class="flex justify-between py-2 border-b border-slate-800/70"><span>Venda #${v.id} (${ESC(v.forma)})</span><span class="text-white font-medium">${BRL(v.total)}</span></div>`).join('')
      : 'Nenhuma venda registrada';

    const baixos = d.baixo || [];
    document.getElementById('estoque-baixo-title').textContent = `Estoque Baixo (${baixos.length})`;
    document.getElementById('estoque-baixo-lista').innerHTML = baixos.length
      ? baixos.map(p => `<div class="flex justify-between py-1.5 border-b border-slate-800/70"><span>${ESC(p.nome)}</span><span class="text-amber-400 font-medium">${Number(p.estoque)} un</span></div>`).join('')
      : 'Nenhum produto abaixo do mínimo.';

    const chartLibrary = await window.chartReady;
    if (!chartLibrary) {
      document.getElementById('chart-7d').classList.add('hidden');
      document.getElementById('chart-7d-offline').classList.remove('hidden');
      document.getElementById('chart-cat').classList.add('hidden');
      document.getElementById('chart-cat-offline').classList.remove('hidden');
      return;
    }

    new chartLibrary.Chart(document.getElementById('chart-7d'), {
      type: 'line',
      data: {
        labels: dias.map(x => x.d),
        datasets: [{ label: 'Receita (R$)', data: dias.map(x => Number(x.t || 0)), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.15)', fill: true, tension: 0.3 }]
      },
      options: { plugins: { legend: { display: false } }, scales: { x: { ticks: { color: '#94a3b8' } }, y: { ticks: { color: '#94a3b8' } } } }
    });

    const grupos = d.grupos || [];
    new chartLibrary.Chart(document.getElementById('chart-cat'), {
      type: 'bar',
      data: {
        labels: grupos.map(c => c.nome || 'Sem categoria'),
        datasets: [{ label: 'Vendas', data: grupos.map(c => Number(c.t || 0)), backgroundColor: '#2563eb' }]
      },
      options: { plugins: { legend: { display: false } }, scales: { x: { ticks: { color: '#94a3b8' } }, y: { ticks: { color: '#94a3b8' } } } }
    });
  } catch (_) {}
})();
</script>
@endpush
