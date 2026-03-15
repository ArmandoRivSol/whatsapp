@extends('layouts.app')
@section('content')
<div class="max-w-md mx-auto">
  <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
    <h1 class="text-2xl font-semibold">Iniciar sesión</h1>
    <p class="text-slate-600 mt-1">Accede para usar el chat.</p>

    <form class="mt-6 space-y-4" method="POST" action="{{ route('login.post') }}">
      @csrf
      <div>
        <label class="text-sm font-medium">Correo</label>
        <input name="email" value="{{ old('email') }}" type="email" class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200" required>
      </div>
      <div>
        <label class="text-sm font-medium">Contraseña</label>
        <input name="password" type="password" class="mt-1 w-full rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200" required>
      </div>
      <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="remember" class="rounded border-slate-300">
          Recordarme
        </label>
        <a class="text-sm hover:underline" href="{{ route('password.request') }}">Olvidé mi contraseña</a>
      </div>
      <button class="w-full rounded-xl bg-slate-900 text-white py-2.5 font-medium hover:opacity-90">Entrar</button>
    </form>

    <div class="mt-5 text-sm text-slate-600">
      ¿No tienes cuenta? <a class="text-slate-900 font-medium hover:underline" href="{{ route('register') }}">Crear cuenta</a>
    </div>
  </div>
</div>
@endsection
