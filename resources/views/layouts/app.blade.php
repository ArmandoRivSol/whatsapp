<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ config('app.name', 'Chat app') }}</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body class="bg-slate-50 text-slate-900">
  <div class="min-h-screen">
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-20">
      <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between">
        <a class="font-semibold text-lg" href="{{ route('chat.index') }}">Chat app</a>
        <div class="flex items-center gap-3">
          @auth
            <a class="text-sm hover:underline" href="{{ route('friends.index') }}">Amigos</a>
            <a class="text-sm hover:underline" href="{{ route('profile') }}">Perfil</a>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button class="text-sm px-3 py-1.5 rounded-lg bg-slate-900 text-white hover:opacity-90">Salir</button>
            </form>
          @endauth
          @guest
            <a class="text-sm px-3 py-1.5 rounded-lg bg-slate-900 text-white" href="{{ route('login') }}">Entrar</a>
          @endguest
        </div>
      </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 py-6">
      @if (session('ok'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-900">{{ session('ok') }}</div>
      @endif
      @if ($errors->any())
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-rose-900">
          <ul class="list-disc pl-5">
            @foreach ($errors->all() as $e)
              <li>{{ $e }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</body>
</html>
