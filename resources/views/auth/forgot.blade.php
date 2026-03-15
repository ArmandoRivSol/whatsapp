@extends('layouts.app')
@section('content')
<div class="max-w-md mx-auto">
  <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
    <h1 class="text-2xl font-semibold">Recuperar contraseña</h1>
    <p class="text-slate-600 mt-1">Te enviamos un link para restablecer.</p>

    @if (session('status'))
      <div class="mt-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-emerald-900">{{ session('status') }}</div>
    @endif

    <form class="mt-6 space-y-4" method="POST" action="{{ route('password.email') }}">
      @csrf
      <div>
        <label class="text-sm font-medium">Correo</label>
        <input name="email" value="{{ old('email') }}" type="email" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>
      <button class="w-full rounded-xl bg-slate-900 text-white py-2.5 font-medium hover:opacity-90">Enviar link</button>
    </form>

    <div class="mt-5 text-sm text-slate-600">
      <a class="text-slate-900 font-medium hover:underline" href="{{ route('login') }}">Volver</a>
    </div>
  </div>
</div>
@endsection
