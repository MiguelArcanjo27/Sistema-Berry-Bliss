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
  <title>@yield('title', config('branding.name')) | {{ config('branding.name') }}</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <script>
    window.chartReady = new Promise(resolve => {
      const script = document.createElement('script');
      const timeout = setTimeout(() => resolve(null), 2000);
      script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
      script.async = true;
      script.onload = () => {
        clearTimeout(timeout);
        resolve(window.Chart || null);
      };
      script.onerror = () => {
        clearTimeout(timeout);
        resolve(null);
      };
      document.head.appendChild(script);
    });
  </script>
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

body {
  font-family: 'Instrument Sans', sans-serif;
  background: var(--bg-app);
  color: var(--ink-dark);
}

/* Sidebar e header: mais limpos e alinhados ao açaí + toque pistache */
#sidebar {
  background: var(--bg-berry-dark) !important;
  border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
}

header {
  background: var(--bg-berry-dark) !important;
  border-bottom: 1px solid #4a1064 !important;
}

#sidebar a {
  color: var(--ink-light-muted) !important;
  border-radius: 10px;
}

#sidebar a:hover {
  background: rgba(255, 255, 255, 0.08) !important;
  color: #ffffff !important;
}

.nav-active,
#sidebar a.nav-active {
  background: rgba(216, 180, 254, 0.18) !important;
  color: #f3e8ff !important;
  border-left: 3px solid #d8b4fe !important;
}

#sidebar button {
  background: rgba(255, 255, 255, 0.1) !important;
  color: #f8f5fb !important;
  border: 1px solid rgba(255, 255, 255, 0.14);
}

#user-badge {
  background: var(--accent-pistachio-soft) !important;
  color: var(--accent-pistachio) !important;
  border: 1px solid #c5dfb9 !important;
}

/* Cards principais: contraste alto em números, rótulos e gráficos */
.panel {
  background: linear-gradient(160deg, var(--bg-berry-panel) 0%, var(--bg-berry-dark) 100%);
  border: 1px solid var(--border-berry);
  border-radius: 16px;
  box-shadow: 0 10px 28px rgba(44, 9, 54, 0.14);
  color: var(--ink-light);
}

.panel .text-white,
.panel h1, .panel h2, .panel h3,
.panel .berry-text {
  color: #ffffff !important;
}

.panel .berry-muted,
.panel .text-slate-400,
.panel .text-slate-500 {
  color: var(--ink-light-muted) !important;
}

/* Inputs */
.input-dark {
  background: #fffdf8;
  border: 1px solid #d8cbb8;
  color: var(--ink-dark);
  border-radius: 10px;
  padding: 0.6rem 0.85rem;
  width: 100%;
}

.input-dark:focus {
  outline: none;
  border-color: var(--accent-berry);
  box-shadow: 0 0 0 3px rgba(126, 34, 206, 0.16);
}

/* Botões e utilitários */
.berry-primary {
  background: var(--accent-berry) !important;
  color: #ffffff !important;
}

.berry-primary:hover {
  background: var(--accent-berry-hover) !important;
}

.berry-green {
  background: var(--accent-pistachio) !important;
  color: #ffffff !important;
}

.berry-text {
  color: var(--accent-berry) !important;
}

.berry-muted {
  color: var(--ink-muted) !important;
}

/* Escopo seguro para utilitários fora dos cards escuros */
#page-content {
  color: var(--ink-dark);
}

#page-content .bg-slate-800,
#page-content .bg-slate-900 {
  background-color: var(--bg-surface) !important;
  color: var(--ink-dark) !important;
}

#page-content .border-slate-800,
#page-content .border-slate-800\/80,
#page-content .divide-slate-800\/60 {
  border-color: var(--border-soft) !important;
}

.text-emerald-400 {
  color: #4ade80 !important;
}

.text-rose-400 {
  color: #fb7185 !important;
}
  </style>
</head>
<body class="min-h-screen flex bg-[#060b14] text-slate-200">
  <aside id="sidebar" class="w-64 shrink-0 bg-[#09101d] border-r border-slate-800/80 flex flex-col justify-between">
    <div>
      <div class="p-4 border-b border-slate-800/80 flex items-center gap-3">
        <img src="{{ asset(config('branding.logo')) }}" alt="{{ config('branding.name') }}" class="w-12 h-12 object-contain">
        <div>
          <div class="text-sm font-bold text-[#681477] leading-tight">{{ config('branding.name') }}</div>
          <div class="text-[11px] text-[#756a72]">{{ config('branding.tagline') }}</div>
        </div>
      </div>
      <nav class="p-2 space-y-1 text-sm">
        <a href="{{ route('dashboard') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('dashboard') ? 'nav-active' : 'text-slate-300' }}">
          <span>Dashboard</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('pdv') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('pdv') ? 'nav-active' : 'text-slate-300' }}">
          <span>PDV</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('caixa') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('caixa') ? 'nav-active' : 'text-slate-300' }}">
          <span>Caixa</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('produtos') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('produtos') ? 'nav-active' : 'text-slate-300' }}">
          <span>Produtos</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('clientes') }}" class="flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('clientes') ? 'nav-active' : 'text-slate-300' }}">
          <span>Clientes</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('fornecedores') }}" data-admin-only class="hidden flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('fornecedores') ? 'nav-active' : 'text-slate-300' }}">
          <span>Fornecedores</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('relatorios') }}" data-admin-only class="hidden flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('relatorios') ? 'nav-active' : 'text-slate-300' }}">
          <span>Relatórios</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
        <a href="{{ route('usuarios') }}" data-admin-only class="hidden flex items-center justify-between px-3 py-2.5 rounded-lg hover:bg-slate-800/60 {{ request()->routeIs('usuarios') ? 'nav-active' : 'text-slate-300' }}">
          <span>Funcionários & Adm</span><span class="text-xs opacity-60">&rsaquo;</span>
        </a>
      </nav>
    </div>
    <div class="p-3 border-t border-slate-800/80 space-y-2">
      <div class="flex items-center justify-between text-xs">
        <span id="user-name" class="text-slate-300 font-medium truncate">Usuário</span>
        <span id="user-badge" class="px-2 py-0.5 rounded bg-slate-800 text-slate-300">...</span>
      </div>
      <button onclick="logoutApp()" class="w-full py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium">Sair / Trocar Perfil</button>
    </div>
  </aside>

  <div class="flex-1 flex flex-col min-w-0">
    <header class="h-14 px-6 border-b border-slate-800/80 bg-[#09101d]/70 flex items-center justify-between">
      <h1 class="text-lg font-semibold text-white">@yield('title', 'Dashboard')</h1>
      <div class="flex items-center gap-3">
        <button type="button" data-pwa-install class="hidden px-2.5 py-1 rounded-lg bg-purple-700 text-white text-xs font-semibold">Instalar aplicativo</button>
        <span id="caixa-status-pill" class="text-xs px-2.5 py-1 rounded-full bg-slate-800 text-slate-300">Verificando caixa...</span>
        <div id="user-avatar" class="w-8 h-8 rounded-full bg-teal-600 text-white text-xs font-bold flex items-center justify-center">U</div>
      </div>
    </header>
    <main class="p-6 flex-1 overflow-y-auto">
      <div id="session-error" class="hidden panel p-5 mb-5 text-rose-300" role="alert">
        Não foi possível confirmar sua sessão agora. Atualize a página para tentar novamente.
      </div>
      <div id="acesso-negado-banner" class="hidden panel p-8 text-center max-w-lg mx-auto mt-10">
        <h2 class="text-lg font-semibold text-rose-400">Acesso Restrito</h2>
        <p class="text-sm text-slate-400 mt-2">Esta área é exclusiva para o <strong>Administrador Total</strong>.</p>
        <a href="{{ route('pdv') }}" class="inline-block mt-4 px-4 py-2 rounded-lg berry-primary text-white text-sm font-semibold">Voltar para o PDV</a>
      </div>
      <div id="page-content">
        @yield('content')
      </div>
    </main>
  </div>

  <script>
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const BRL = v => Number(v || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    const ESC = v => String(v ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
    window.USER_PERFIL = sessionStorage.getItem('perfil') || 'operador';

    async function api(path, body = null, method = null) {
      let res;
      try {
        res = await fetch('/api/' + path, {
          method: method || (body ? 'POST' : 'GET'),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF
          },
          body: body ? JSON.stringify(body) : null
        });
      } catch (error) {
        console.error('Falha de conexão com a API.', error);
        alert('Não foi possível conectar ao servidor. Verifique sua conexão e tente novamente.');
        throw error;
      }
      const data = await res.json().catch(() => ({}));
      if (res.status === 401) {
        sessionStorage.clear();
        location.href = '{{ route("login") }}';
        throw new Error('Não autenticado');
      }
      if (res.status === 419) {
        location.reload();
        throw new Error('Sessão expirada');
      }
      if (!res.ok) {
        alert(data.message || 'Erro na requisição.');
        throw new Error(data.message || 'Erro');
      }
      return data;
    }

    async function logoutApp() {
      try {
        await api('sair', {});
      } catch (error) {
        console.error('Não foi possível encerrar a sessão.', error);
        return;
      }
      sessionStorage.removeItem('perfil');
      sessionStorage.removeItem('user_name');
      location.href = '{{ route("login") }}';
    }

    function aplicarPermissoesUI(perfil) {
      window.USER_PERFIL = perfil;
      const isAdmin = perfil === 'admin';
      document.querySelectorAll('[data-admin-only]').forEach(el => {
        el.classList.toggle('hidden', !isAdmin);
      });
      const badge = document.getElementById('user-badge');
      if (isAdmin) {
        badge.textContent = 'Admin Total';
        badge.className = 'px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800/60';
      } else {
        badge.textContent = 'Funcionário';
        badge.className = 'px-2 py-0.5 rounded bg-emerald-950 text-emerald-300 border border-emerald-800/60';
      }
      const adminOnlyRoutes = ['fornecedores', 'relatorios', 'usuarios'];
      const currentRoute = '{{ Route::currentRouteName() }}';
      if (!isAdmin && adminOnlyRoutes.includes(currentRoute)) {
        document.getElementById('page-content').classList.add('hidden');
        document.getElementById('acesso-negado-banner').classList.remove('hidden');
      }
    }

    function mostrarFalhaDeSessao(error) {
      console.error('Não foi possível inicializar a página autenticada.', error);
      document.getElementById('session-error').classList.remove('hidden');
      document.body.style.visibility = 'visible';
    }

    document.body.style.visibility = 'hidden';
    (async function initSession() {
      try {
        const [eu, cx] = await Promise.all([api('eu'), api('caixa')]);
        sessionStorage.setItem('perfil', eu.perfil);
        sessionStorage.setItem('user_name', eu.name || '');
        document.getElementById('user-name').textContent = eu.name || eu.email;
        document.getElementById('user-avatar').textContent = (eu.name || 'U').charAt(0).toUpperCase();
        aplicarPermissoesUI(eu.perfil);

        const aberto = (cx.caixas || []).find(c => Number(c.aberto) === 1);
        const pill = document.getElementById('caixa-status-pill');
        if (aberto) {
          pill.textContent = 'Caixa Aberto';
          pill.className = 'text-xs px-2.5 py-1 rounded-full bg-emerald-950 text-emerald-300 border border-emerald-700/60';
        } else {
          pill.textContent = 'Caixa Fechado';
          pill.className = 'text-xs px-2.5 py-1 rounded-full bg-amber-950 text-amber-300 border border-amber-700/60';
        }
        document.body.style.visibility = 'visible';
      } catch (error) {
        if (error.message !== 'Não autenticado' && error.message !== 'Sessão expirada') {
          mostrarFalhaDeSessao(error);
        }
      }
    })();

    // Revalida a sessão ao restaurar uma página pelo botão Voltar do navegador.
    window.addEventListener('pageshow', async (event) => {
      if (!event.persisted) return;
      document.body.style.visibility = 'hidden';
      try {
        const check = await fetch('/api/eu', { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (check.status === 401) {
          sessionStorage.clear();
          location.replace('{{ route("login") }}');
          return;
        }
        if (check.status === 419) {
          location.reload();
          return;
        }
        if (!check.ok) {
          mostrarFalhaDeSessao(new Error('O servidor não conseguiu validar a sessão.'));
          return;
        }
        document.getElementById('session-error').classList.add('hidden');
        document.body.style.visibility = 'visible';
      } catch (error) {
        mostrarFalhaDeSessao(error);
      }
    });
  </script>
  @stack('scripts')
</body>
</html>
