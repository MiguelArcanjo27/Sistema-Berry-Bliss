@extends('layouts.app')
@section('title', 'Fornecedores')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <input id="busca-forn" type="text" placeholder="Buscar fornecedores..." class="input-dark max-w-sm">
  <button onclick="abrirModalForn()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm">+ Novo Fornecedor</button>
</div>

<div class="panel overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
      <tr><th class="p-3">Fornecedor</th><th class="p-3">CNPJ</th><th class="p-3">Contato</th><th class="p-3">Telefone</th><th class="p-3 text-right">Ações</th></tr>
    </thead>
    <tbody id="tbody-forn" class="divide-y divide-slate-800/60">
      <tr><td colspan="5" class="p-8 text-center text-slate-400">Nenhum fornecedor encontrado</td></tr>
    </tbody>
  </table>
</div>

<div id="modal-forn" class="fixed inset-0 bg-black/75 hidden items-center justify-center z-50 p-4">
  <form id="form-forn" class="panel w-full max-w-md p-6 space-y-3">
    <h3 class="text-lg font-semibold text-white">Fornecedor</h3>
    <input type="hidden" name="id">
    <input name="nome" required placeholder="Razão social / Nome" class="input-dark">
    <input name="cnpj" placeholder="CNPJ" class="input-dark">
    <input name="contato" placeholder="Contato" class="input-dark">
    <input name="telefone" placeholder="Telefone" class="input-dark">
    <input name="email" type="email" placeholder="E-mail" class="input-dark">
    <input name="endereco" placeholder="Endereço" class="input-dark">
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="fecharModalForn()" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 text-sm">Cancelar</button>
      <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold text-sm">Salvar</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
let fornecedores = [];
function abrirModalForn(fData = null) {
  const f = document.getElementById('form-forn'); f.reset();
  if (fData) Object.keys(fData).forEach(k => { if (f[k]) f[k].value = fData[k] ?? ''; });
  const m = document.getElementById('modal-forn'); m.classList.remove('hidden'); m.classList.add('flex');
}
function fecharModalForn() {
  const m = document.getElementById('modal-forn'); m.classList.add('hidden'); m.classList.remove('flex');
}
document.getElementById('form-forn').addEventListener('submit', async (e) => {
  e.preventDefault();
  await api('dados/fornecedores', Object.fromEntries(new FormData(e.target)), 'POST');
  fecharModalForn(); loadForn();
});
async function excluirForn(id) {
  if (!confirm('Excluir fornecedor?')) return;
  await api('dados/fornecedores/' + id, null, 'DELETE'); loadForn();
}
function renderForn(list) {
  const tb = document.getElementById('tbody-forn');
  if (!list.length) { tb.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-400">Nenhum fornecedor encontrado</td></tr>'; return; }
  tb.innerHTML = list.map(x => `
    <tr>
      <td class="p-3 font-medium text-white">${ESC(x.nome)}</td>
      <td class="p-3 text-slate-400">${ESC(x.cnpj || '-')}</td>
      <td class="p-3 text-slate-400">${ESC(x.contato || '-')}</td>
      <td class="p-3 text-slate-400">${ESC(x.telefone || '-')}</td>
      <td class="p-3 text-right space-x-2">
        <button data-edit-id="${x.id}" class="text-blue-400 hover:underline text-xs">Editar</button>
        <button onclick="excluirForn(${x.id})" class="text-rose-400 hover:underline text-xs">Excluir</button>
      </td>
    </tr>
  `).join('');
}
document.getElementById('tbody-forn').addEventListener('click', event => {
  const button = event.target.closest('[data-edit-id]');
  if (!button) return;
  const fornecedor = fornecedores.find(item => item.id === Number(button.dataset.editId));
  if (fornecedor) abrirModalForn(fornecedor);
});
document.getElementById('busca-forn').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderForn(fornecedores.filter(x => (x.nome || '').toLowerCase().includes(q) || (x.cnpj || '').toLowerCase().includes(q)));
});
async function loadForn() { try { fornecedores = await api('dados/fornecedores'); renderForn(fornecedores); } catch (_) {} }
loadForn();
</script>
@endpush
