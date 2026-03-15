@extends('layouts.app')
@section('content')
<div class="max-w-md mx-auto">
  <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
    <h1 class="text-2xl font-semibold">Restablecer contraseña</h1>

    <form class="mt-6 space-y-4" method="POST" action="{{ route('password.update') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">

      <div>
        <label class="text-sm font-medium">Correo</label>
        <input name="email" value="{{ old('email') }}" type="email" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>

      <div>
        <label class="text-sm font-medium">Nueva contraseña</label>
        <input name="password" type="password" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>

      <div>
        <label class="text-sm font-medium">Confirmar</label>
        <input name="password_confirmation" type="password" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>

      <button class="w-full rounded-xl bg-slate-900 text-white py-2.5 font-medium hover:opacity-90">Guardar</button>
    </form>
  </div>
</div>
@endsection
