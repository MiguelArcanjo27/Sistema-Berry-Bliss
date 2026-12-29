<!doctype html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="{{ config('branding.theme_color') }}">
  <link rel="manifest" href="{{ route('pwa.manifest') }}">
  <link rel="apple-touch-icon" href="{{ asset(config('branding.logo')) }}">
  <title>Configurar administrador | {{ config('branding.name') }}</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center bg-[#060b14] p-4">
  <main class="w-full max-w-md rounded-2xl border border-purple-100 bg-white p-7 text-slate-900 shadow-2xl">
    <div class="mb-6 flex items-center gap-3">
      <img src="{{ asset(config('branding.logo')) }}" alt="{{ config('branding.name') }}" class="h-12 w-12 object-contain">
      <div>
        <p class="text-xl font-bold text-purple-900">{{ config('branding.name') }}</p>
        <p class="text-xs text-slate-500">Configuração inicial protegida</p>
      </div>
    </div>

    <h1 class="mb-2 text-lg font-semibold">Criar primeiro administrador</h1>
    <p class="mb-5 text-sm text-slate-600">
      Informe o código secreto configurado no servidor. Este formulário será desativado após a criação do administrador.
    </p>

    <form method="POST" action="{{ route('administrator.setup.store') }}" class="space-y-4">
      @csrf

      <div>
        <label for="setup_secret" class="mb-1 block text-sm font-medium">Código secreto do servidor</label>
        <input id="setup_secret" name="setup_secret" type="password" required autocomplete="off"
          class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('setup_secret')
          <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label for="name" class="mb-1 block text-sm font-medium">Nome</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" maxlength="255" required autocomplete="name"
          class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('name')
          <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label for="email" class="mb-1 block text-sm font-medium">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email"
          class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('email')
          <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label for="password" class="mb-1 block text-sm font-medium">Senha (mínimo 8 caracteres)</label>
        <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"
          class="w-full rounded-lg border border-slate-300 px-3 py-2">
        @error('password')
          <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
        @enderror
      </div>

      <div>
        <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirme a senha</label>
        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"
          class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>

      <button type="submit" class="w-full rounded-lg bg-purple-800 px-4 py-2.5 font-semibold text-white hover:bg-purple-900">
        Criar administrador
      </button>
    </form>

    <p class="mt-5 text-center text-sm">
      <a href="{{ route('login') }}" class="font-medium text-purple-800 underline">Voltar ao login</a>
    </p>
  </main>
</body>
</html>
