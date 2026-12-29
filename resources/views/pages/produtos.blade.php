@extends('layouts.app')
@section('title', 'Produtos')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <input id="busca-prod" type="text" placeholder="Buscar produtos..." class="input-dark max-w-sm">
  <button data-admin-only onclick="abrirModalProd()" class="hidden px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm">+ Novo Produto</button>
</div>

<div class="panel overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
      <tr><th class="p-3">Produto</th><th class="p-3">Categoria</th><th class="p-3">Custo</th><th class="p-3">Venda</th><th class="p-3">Estoque</th><th class="p-3 text-right">Ações</th></tr>
    </thead>
    <tbody id="tbody-prod" class="divide-y divide-slate-800/60">
      <tr><td colspan="6" class="p-8 text-center text-slate-400">Nenhum produto encontrado</td></tr>
    </tbody>
  </table>
</div>

<div id="modal-prod" class="fixed inset-0 bg-black/75 hidden items-center justify-center z-50 p-4">
  <form id="form-prod" class="panel w-full max-w-lg p-6 space-y-3">
    <h3 class="text-lg font-semibold text-white">Produto</h3>
    <input type="hidden" name="id">
    <input name="nome" required placeholder="Nome do produto" class="input-dark">
    <div class="grid grid-cols-2 gap-3">
      <input name="barcode" placeholder="Código de barras" class="input-dark">
      <input name="sku" placeholder="SKU" class="input-dark">
    </div>
    <div class="grid grid-cols-2 gap-3">
      <input name="categoria" placeholder="Categoria" class="input-dark">
      <input name="unidade" placeholder="Unidade (un, kg)" class="input-dark">
    </div>
    <div class="grid grid-cols-2 gap-3">
      <input name="custo" type="number" step="0.01" min="0" required placeholder="Custo (R$)" class="input-dark">
      <input name="venda" type="number" step="0.01" min="0" required placeholder="Venda (R$)" class="input-dark">
    </div>
    <div class="grid grid-cols-2 gap-3">
      <input name="estoque" type="number" step="0.001" min="0" required placeholder="Estoque atual" class="input-dark">
      <input name="minimo" type="number" step="0.001" min="0" required placeholder="Estoque mínimo" class="input-dark">
    </div>
    <select name="ativo" class="input-dark">
      <option value="1">Ativo</option>
      <option value="0">Inativo</option>
    </select>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="fecharModalProd()" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 text-sm">Cancelar</button>
      <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold text-sm">Salvar</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
let prods = [];
function abrirModalProd(p = null) {
  const f = document.getElementById('form-prod');
  f.reset();
  f.ativo.value = p ? (p.ativo ?? 1) : 1;
  if (p) Object.keys(p).forEach(k => { if (f[k]) f[k].value = p[k] ?? ''; });
  const m = document.getElementById('modal-prod');
  m.classList.remove('hidden'); m.classList.add('flex');
}
function fecharModalProd() {
  const m = document.getElementById('modal-prod');
  m.classList.add('hidden'); m.classList.remove('flex');
}
document.getElementById('form-prod').addEventListener('submit', async (e) => {
  e.preventDefault();
  const body = Object.fromEntries(new FormData(e.target));
  await api('dados/produtos', body, 'POST');
  fecharModalProd();
  loadProds();
});
async function excluirProd(id) {
  if (!confirm('Excluir produto?')) return;
  await api('dados/produtos/' + id, null, 'DELETE');
  loadProds();
}
function renderProds(list) {
  const tb = document.getElementById('tbody-prod');
  const isAdmin = (sessionStorage.getItem('perfil') || window.USER_PERFIL) === 'admin';
  if (!list.length) {
    tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400">Nenhum produto encontrado</td></tr>';
    return;
  }
  tb.innerHTML = list.map(p => `
    <tr>
      <td class="p-3 font-medium text-white">${ESC(p.nome)}</td>
      <td class="p-3 text-slate-400">${ESC(p.categoria || '-')}</td>
      <td class="p-3">${isAdmin ? BRL(p.custo) : '-'}</td>
      <td class="p-3 text-emerald-400 font-medium">${BRL(p.venda)}</td>
      <td class="p-3">
        ${Number(p.estoque)}
        ${p.sync_conflict ? '<span class="block text-xs text-rose-400">Conflito: estoque negativo conciliado</span>' : ''}
      </td>
      <td class="p-3 text-right space-x-2">
        ${isAdmin ? `
          <button data-edit-id="${p.id}" class="text-blue-400 hover:underline text-xs">Editar</button>
          <button onclick="excluirProd(${p.id})" class="text-rose-400 hover:underline text-xs">Excluir</button>
        ` : '<span class="text-xs text-slate-500">Somente leitura</span>'}
      </td>
    </tr>
  `).join('');
}
document.getElementById('tbody-prod').addEventListener('click', event => {
  const button = event.target.closest('[data-edit-id]');
  if (!button) return;
  const produto = prods.find(item => item.id === Number(button.dataset.editId));
  if (produto) abrirModalProd(produto);
});
document.getElementById('busca-prod').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderProds(prods.filter(p => (p.nome || '').toLowerCase().includes(q) || (p.categoria || '').toLowerCase().includes(q)));
});
async function loadProds() {
  try { prods = await api('dados/produtos'); renderProds(prods); } catch (_) {}
}
loadProds();
</script>
@endpush
