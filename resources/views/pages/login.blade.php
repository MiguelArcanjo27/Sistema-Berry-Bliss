<!doctype html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="{{ config('branding.theme_color') }}">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="{{ config('branding.short_name') }}">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="apple-touch-icon" href="{{ asset(config('branding.logo')) }}">
  <title>Entrar | {{ config('branding.name') }}</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <style>
    :root {
  --bg-app: #f6f4ec;
  --bg-surface: #ffffff;
  --bg-berry-dark: #2c0936;
  --bg-berry-panel: #3b0d47;
  --border-berry: #6b217a;
  --border-soft: #e6dfd1;
  --ink-dark: #26122b;
  --ink-muted: #6c5b70;
  --ink-light: #f8f5fb;
  --ink-light-muted: #d8c6e0;
  --accent-berry: #7e22ce;
  --accent-berry-hover: #6317a8;
  --accent-pistachio: #3f6f2a;
  --accent-pistachio-soft: #e7f2e3;
}

body,
body.bg-slate-950,
body.bg-slate-900,
.min-h-screen {
  font-family: 'Instrument Sans', sans-serif;
  background:
    radial-gradient(circle at top, rgba(126, 34, 206, 0.12), transparent 45%),
    var(--bg-app) !important;
  color: var(--ink-dark);
}

/* Card central do login */
.panel {
  background: var(--bg-surface);
  border: 1px solid var(--border-soft);
  border-radius: 18px;
  box-shadow: 0 14px 36px rgba(44, 9, 54, 0.10);
  color: var(--ink-dark);
}

/* Seletor de perfil (Funcionário / Administrador Total) */
.role-card {
  border: 1px solid var(--border-soft);
  background: #fbfaf5;
  border-radius: 14px;
  transition: all 0.15s ease;
  cursor: pointer;
}

.role-card:hover {
  border-color: #c8b6d4;
  background: #f8f3fc;
}

.role-card.active-admin {
  border-color: var(--accent-berry);
  background: #f3e8ff;
  box-shadow: 0 0 0 3px rgba(126, 34, 206, 0.10);
}

.role-card.active-op {
  border-color: var(--accent-pistachio);
  background: var(--accent-pistachio-soft);
  box-shadow: 0 0 0 3px rgba(63, 111, 42, 0.12);
}

/* Caixa informativa ("Modo Funcionário...") */
.panel [class*="bg-slate-"],
.panel .info-box,
.panel .role-hint {
  background: var(--accent-pistachio-soft) !important;
  color: var(--accent-pistachio) !important;
  border: 1px solid #c5dfb9 !important;
  border-radius: 12px;
}

/* Inputs de e-mail e senha */
.input-dark {
  background: #fffdf8;
  border: 1px solid #d8cbb8;
  color: var(--ink-dark);
  border-radius: 10px;
  padding: 0.65rem 0.85rem;
  width: 100%;
}

.input-dark:focus {
  outline: none;
  border-color: var(--accent-berry);
  box-shadow: 0 0 0 3px rgba(126, 34, 206, 0.15);
}

/* Botão principal */
#btn-submit {
  background: var(--accent-berry) !important;
  color: #ffffff !important;
  border-radius: 12px;
}

#btn-submit:hover {
  background: var(--accent-berry-hover) !important;
}
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-[#060b14]">
  <div class="panel w-full max-w-md p-7 shadow-2xl">
    <div class="flex items-center gap-3">
    <img
        src="{{ asset(config('branding.logo')) }}"
        alt="{{ config('branding.name') }}"
        class="w-12 h-12 object-contain"
    >
      <div>
        <div class="text-xl font-bold text-[#681477] leading-tight">{{ config('branding.name') }}</div>
        <div class="text-xs text-[#756a72]">{{ config('branding.tagline') }} · Acesso seguro</div>
      </div>
      <button type="button" data-pwa-install class="hidden ml-auto px-3 py-2 rounded-lg bg-purple-700 text-white text-xs font-semibold">Instalar</button>
    </div>

    @if (session('status'))
      <p class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="grid grid-cols-2 gap-3 mb-5">
      <button type="button" id="btn-role-operador" onclick="selecionarPerfil('operador')" class="role-card active-op rounded-xl p-3.5 text-left">
        <div class="text-xs font-bold uppercase tracking-wider text-[#4d7d2b]">Funcionário</div>
        <div class="text-[11px] text-slate-400 mt-1">PDV, Caixa, Clientes e consulta de Produtos</div>
      </button>
      <button type="button" id="btn-role-admin" onclick="selecionarPerfil('admin')" class="role-card rounded-xl p-3.5 text-left">
        <div class="text-xs font-bold uppercase tracking-wider text-[#681477]">Administrador Total</div>
        <div class="text-[11px] text-slate-400 mt-1">Acesso irrestrito, Relatórios, Estoque e Equipe</div>
      </button>
    </div>

    <div id="role-info" class="mb-5 px-3.5 py-2.5 rounded-lg bg-emerald-950/40 border border-emerald-800/50 text-xs text-emerald-200">
      <strong>Modo Funcionário:</strong> permite registrar vendas no PDV, abrir/fechar caixa, cadastrar clientes e consultar produtos.
    </div>

    <form id="login-form" class="space-y-4">
      <input type="hidden" name="perfil_escolhido" id="perfil_escolhido" value="operador">
      <div>
        <label class="block text-xs text-slate-400 mb-1">E-mail</label>
        <input name="email" type="email" required placeholder="seu@email.com" class="input-dark">
      </div>
      <div>
        <label class="block text-xs text-slate-400 mb-1">Senha</label>
        <input name="password" type="password" minlength="8" required placeholder="Mínimo 8 caracteres" class="input-dark">
      </div>
      <div id="login-erro" class="hidden text-xs text-rose-400 bg-rose-950/50 border border-rose-800/60 rounded-lg p-2.5"></div>
      <button type="submit" id="btn-submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm">
        Entrar como Funcionário
      </button>
    </form>

    @if ($adminSetupAvailable)
      <p class="mt-5 text-center text-xs text-slate-600">
        Primeira instalação?
        <a href="{{ route('administrator.setup') }}" class="font-semibold text-purple-800 underline">Configurar o primeiro administrador</a>
      </p>
    @endif
    <p class="text-[11px] text-slate-500 mt-2 text-center">
      Instale pelo menu do navegador. No iPhone/iPad: Compartilhar &gt; Adicionar à Tela de Início.
    </p>
  </div>

  <script>
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    function selecionarPerfil(perfil) {
      document.getElementById('perfil_escolhido').value = perfil;
      const btnOp = document.getElementById('btn-role-operador');
      const btnAdm = document.getElementById('btn-role-admin');
      const info = document.getElementById('role-info');
      const submit = document.getElementById('btn-submit');

      if (perfil === 'admin') {
        btnAdm.classList.add('active-admin');
        btnOp.classList.remove('active-op');
        info.className = 'mb-5 px-3.5 py-2.5 rounded-lg bg-blue-950/40 border border-blue-800/50 text-xs text-blue-200';
        info.innerHTML = '<strong>Modo Administrador Total:</strong> acesso completo a produtos, fornecedores, relatórios, cancelamento de vendas e gestão de funcionários.';
        submit.className = 'w-full py-2.5 rounded-lg bg-[#681477] hover:bg-[#52105f] text-white font-semibold text-sm';
        submit.textContent = 'Entrar como Administrador Total';
      } else {
        btnOp.classList.add('active-op');
        btnAdm.classList.remove('active-admin');
        info.className = 'mb-5 px-3.5 py-2.5 rounded-lg bg-emerald-950/40 border border-emerald-800/50 text-xs text-emerald-200';
        info.innerHTML = '<strong>Modo Funcionário:</strong> permite registrar vendas no PDV, abrir/fechar caixa, cadastrar clientes e consultar produtos.';
        submit.className = 'w-full py-2.5 rounded-lg bg-[#681477] hover:bg-[#52105f] text-white font-semibold text-sm';
        submit.textContent = 'Entrar como Funcionário';
      }
    }

    document.getElementById('login-form').addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('login-erro');
      errBox.classList.add('hidden');
      const payload = Object.fromEntries(new FormData(e.target));
      const res = await fetch('/api/login', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify(payload)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        errBox.textContent = data.message || 'Falha ao entrar.';
        errBox.classList.remove('hidden');
        return;
      }
      sessionStorage.setItem('perfil', data.perfil);
      sessionStorage.setItem('user_name', data.name || '');
      location.href = data.perfil === 'admin' ? '{{ route("dashboard") }}' : '{{ route("pdv") }}';
    });
  </script>
</body>
</html>
