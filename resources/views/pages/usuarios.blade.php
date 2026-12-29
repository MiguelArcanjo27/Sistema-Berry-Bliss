@extends('layouts.app')
@section('title', 'Funcionários & Administradores')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <input id="busca-usr" type="text" placeholder="Buscar por nome ou e-mail..." class="input-dark max-w-sm">
  <button onclick="abrirModalUsr()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm">+ Novo Usuário</button>
</div>

<div class="panel overflow-x-auto">
  <table class="w-full text-sm text-left">
    <thead class="text-xs uppercase text-slate-400 border-b border-slate-800">
      <tr><th class="p-3">Nome</th><th class="p-3">E-mail</th><th class="p-3">Perfil de Acesso</th><th class="p-3 text-right">Ações</th></tr>
    </thead>
    <tbody id="tbody-usr" class="divide-y divide-slate-800/60">
      <tr><td colspan="4" class="p-8 text-center text-slate-400">Nenhum usuário encontrado</td></tr>
    </tbody>
  </table>
</div>

<div id="modal-usr" class="fixed inset-0 bg-black/75 hidden items-center justify-center z-50 p-4">
  <form id="form-usr" class="panel w-full max-w-md p-6 space-y-3">
    <h3 class="text-lg font-semibold text-white">Usuário do Sistema</h3>
    <input type="hidden" name="id">
    <input name="name" required placeholder="Nome completo" class="input-dark">
    <input name="email" type="email" required placeholder="E-mail de acesso" class="input-dark">
    <select name="perfil" required class="input-dark">
      <option value="operador">Funcionário (PDV, Caixa, Clientes)</option>
      <option value="admin">Administrador Total (Acesso irrestrito)</option>
    </select>
    <input name="password" type="password" minlength="8" placeholder="Senha (mín. 8 caracteres; deixe vazio ao editar)" class="input-dark">
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" onclick="fecharModalUsr()" class="px-4 py-2 rounded-lg bg-slate-800 text-slate-300 text-sm">Cancelar</button>
      <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold text-sm">Salvar</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
let usuarios = [];
function abrirModalUsr(u = null) {
  const f = document.getElementById('form-usr'); f.reset();
  if (u) {
    f.id.value = u.id;
    f.name.value = u.name || '';
    f.email.value = u.email || '';
    f.perfil.value = u.perfil || 'operador';
    f.password.required = false;
  } else {
    f.perfil.value = 'operador';
    f.password.required = true;
  }
  const m = document.getElementById('modal-usr'); m.classList.remove('hidden'); m.classList.add('flex');
}
function fecharModalUsr() {
  const m = document.getElementById('modal-usr'); m.classList.add('hidden'); m.classList.remove('flex');
}
document.getElementById('form-usr').addEventListener('submit', async (e) => {
  e.preventDefault();
  await api('dados/users', Object.fromEntries(new FormData(e.target)), 'POST');
  fecharModalUsr(); loadUsr();
});
async function excluirUsr(id) {
  if (!confirm('Excluir este usuário?')) return;
  await api('dados/users/' + id, null, 'DELETE'); loadUsr();
}
function renderUsr(list) {
  const tb = document.getElementById('tbody-usr');
  if (!list.length) { tb.innerHTML = '<tr><td colspan="4" class="p-8 text-center text-slate-400">Nenhum usuário encontrado</td></tr>'; return; }
  tb.innerHTML = list.map(u => `
    <tr>
      <td class="p-3 font-medium text-white">${ESC(u.name)}</td>
      <td class="p-3 text-slate-400">${ESC(u.email)}</td>
      <td class="p-3">
        ${u.perfil === 'admin'
          ? '<span class="text-xs px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800/60">Administrador Total</span>'
          : '<span class="text-xs px-2 py-0.5 rounded bg-emerald-950 text-emerald-300 border border-emerald-800/60">Funcionário</span>'}
      </td>
      <td class="p-3 text-right space-x-2">
        <button data-edit-id="${u.id}" class="text-blue-400 hover:underline text-xs">Editar</button>
        <button onclick="excluirUsr(${u.id})" class="text-rose-400 hover:underline text-xs">Excluir</button>
      </td>
    </tr>
  `).join('');
}
document.getElementById('tbody-usr').addEventListener('click', event => {
  const button = event.target.closest('[data-edit-id]');
  if (!button) return;
  const usuario = usuarios.find(item => item.id === Number(button.dataset.editId));
  if (usuario) abrirModalUsr(usuario);
});
document.getElementById('busca-usr').addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  renderUsr(usuarios.filter(u => (u.name || '').toLowerCase().includes(q) || (u.email || '').toLowerCase().includes(q)));
});
async function loadUsr() { try { usuarios = await api('dados/users'); renderUsr(usuarios); } catch (_) {} }
loadUsr();
</script>
@endpush
