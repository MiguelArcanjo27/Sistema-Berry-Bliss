@extends('layouts.app')
@section('title', 'Clientes e Fidelidade')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <h2 class="text-lg font-bold text-[#681477]">Clientes {{ config('branding.name') }}</h2>
    <p class="text-sm text-slate-500">Gerencie seus clientes e acompanhe o cartão fidelidade</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <input id="busca-cli" type="text" placeholder="Buscar clientes..." class="input-dark max-w-sm">
    <button onclick="abrirModalCli()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm">+ Novo Cliente</button>
  </div>
</div>

<div class="panel overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="text-xs uppercase text-slate-500 border-b border-slate-800">
      <tr><th class="p-3">Nome</th><th class="p-3">Telefone</th><th class="p-3">Cartão fidelidade</th><th class="p-3 text-right">Ações</th></tr>
    </thead>
    <tbody id="tbody-cli" class="divide-y divide-slate-800/60">
      <tr><td colspan="4" class="p-8 text-center text-slate-400">Nenhum cliente encontrado</td></tr>
    </tbody>
  </table>
</div>

<div id="modal-cli" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-50 p-4">
  <form id="form-cli" class="panel w-full max-w-md p-6 space-y-3">
    <h3 class="text-lg font-semibold text-[#681477]">Cadastro de cliente</h3>
    <input type="hidden" name="id">
    <input name="nome" required placeholder="Nome completo" class="input-dark">
    <input name="cpf_cnpj" placeholder="CPF/CNPJ" class="input-dark">
    <input name="telefone" placeholder="Telefone" class="input-dark">
    <input name="email" type="email" placeholder="E-mail" class="input-dark">
    <input name="endereco" placeholder="Endereço" class="input-dark">
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="fecharModalCli()" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-700 text-sm">Cancelar</button>
      <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold text-sm">Salvar cliente</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
let clientes = [];
function pontosCliente(cliente) { return Math.max(0, Math.min(10, Number(cliente.pontos || 0))); }
async function alterarPontos(id, delta) {
  try {
    const resultado = await api(`clientes/${id}/pontos`, { delta });
    const cliente = clientes.find(item => item.id === id);
    if (cliente) cliente.pontos = resultado.pontos;
    renderCli(clientes);
    if (resultado.pontos === 10) alert('Parabéns! Cartão fidelidade completo: 10 de 10 pontos.');
  } catch (error) {
    console.error('Não foi possível atualizar os pontos de fidelidade.', error);
  }
}
function cartaoVisual(id) {
  const pontos = pontosCliente(id);
  const bolinhas = Array.from({length: 10}, (_, i) => `<span title="Ponto ${i+1}" class="inline-flex w-5 h-5 rounded-full items-center justify-center text-[10px] ${i < pontos ? 'bg-[#681477] text-white' : 'bg-[#eee6d5] border border-[#d8c9aa] text-[#9a8c9a]'}">${i < pontos ? '✓' : i+1}</span>`).join('');
  return `<div class="min-w-[205px]"><div class="flex flex-wrap gap-1 mb-1">${bolinhas}</div><div class="text-xs font-semibold text-[#4d7d2b]">${pontos}/10 pontos</div></div>`;
}
function abrirModalCli(c = null) {
  const f = document.getElementById('form-cli'); f.reset();
  if (c) Object.keys(c).forEach(k => { if (f.elements[k]) f.elements[k].value = c[k] ?? ''; });
  const m = document.getElementById('modal-cli'); m.classList.remove('hidden'); m.classList.add('flex');
}
function fecharModalCli() {
  const m = document.getElementById('modal-cli'); m.classList.add('hidden'); m.classList.remove('flex');
}
document.getElementById('form-cli').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await api('dados/clientes', Object.fromEntries(new FormData(e.target)), 'POST');
    fecharModalCli(); await loadCli();
  } catch (_) {}
});
async function excluirCli(id) {
  if (!confirm('Excluir cliente?')) return;
  try {
    await api('dados/clientes/' + id, null, 'DELETE');
    await loadCli();
  } catch (_) {}
}
function renderCli(list) {
  const tb = document.getElementById('tbody-cli');
  if (!list.length) { tb.innerHTML = '<tr><td colspan="4" class="p-8 text-center text-slate-400">Nenhum cliente encontrado</td></tr>'; return; }
  tb.innerHTML = list.map(c => `
    <tr>
      <td class="p-3"><div class="font-semibold text-[#321536]">${ESC(c.nome)}</div><div class="text-xs text-slate-500">${ESC(c.cpf_cnpj || 'Cliente')}</div></td>
      <td class="p-3 text-slate-500">${ESC(c.telefone || '-')}</td>
      <td class="p-3">${cartaoVisual(c.id)}</td>
      <td class="p-3 text-right whitespace-nowrap space-x-1">
        <button onclick="alterarPontos(${c.id}, 1)" ${pontosCliente(c) >= 10 ? 'disabled' : ''} class="px-2 py-1 rounded bg-[#e8f0dc] text-[#426b27] text-xs font-bold disabled:opacity-40" title="Adicionar um ponto">+ Ponto</button>
        <button onclick="alterarPontos(${c.id}, -1)" ${pontosCliente(c) <= 0 ? 'disabled' : ''} class="px-2 py-1 rounded bg-[#f4e8f4] text-[#681477] text-xs font-bold disabled:opacity-40" title="Retirar um ponto">− Ponto</button>
        <button data-edit-id="${c.id}" class="text-[#681477] hover:underline text-xs">Editar</button>
        <button onclick="excluirCli(${c.id})" class="text-rose-500 hover:underline text-xs">Excluir</button>
      </td>
    </tr>
  `).join('');
}
document.getElementById('tbody-cli').addEventListener('click', event => {
  const button = event.target.closest('[data-edit-id]');
  if (!button) return;
  const cliente = clientes.find(item => item.id === Number(button.dataset.editId));
  if (cliente) abrirModalCli(cliente);
});
document.getElementById('busca-cli').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderCli(clientes.filter(c => (c.nome || '').toLowerCase().includes(q) || (c.cpf_cnpj || '').toLowerCase().includes(q) || (c.telefone || '').toLowerCase().includes(q)));
});
async function loadCli() { try { clientes = await api('dados/clientes'); renderCli(clientes); } catch (_) {} }
loadCli();
</script>
@endpush
