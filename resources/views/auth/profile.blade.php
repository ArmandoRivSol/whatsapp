@extends('layouts.app')
@section('content')
<div class="grid md:grid-cols-2 gap-6">
  <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
    <h2 class="text-xl font-semibold">Mi perfil</h2>
    <p class="text-slate-600 mt-1">Actualiza tu foto.</p>

    <div class="mt-4 flex items-center gap-4">
      <img class="w-16 h-16 rounded-full object-cover border"
           src="{{ $user->avatar_path ? url('/storage/'.$user->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($user->name) }}" alt="avatar">
      <div>
        <div class="font-medium">{{ $user->name }}</div>
        <div class="text-sm text-slate-600">{{ $user->email }}</div>
      </div>
    </div>

    <form class="mt-5 space-y-3" method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data">
      @csrf
      <input type="file" name="avatar" accept="image/*" class="block w-full text-sm">
      <button type="submit" class="rounded-xl bg-slate-900 text-white px-4 py-2 font-medium hover:opacity-90">Guardar foto</button>
    </form>
  </div>

  <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
    <h2 class="text-xl font-semibold">Cambiar contraseña</h2>
    @if($user->must_change_password)
      <div class="mt-3 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-amber-900">
        Por seguridad, cambia tu contraseña temporal.
      </div>
    @endif

    <form class="mt-5 space-y-3" method="POST" action="{{ route('profile.password') }}">
      @csrf
      <div>
        <label class="text-sm font-medium">Contraseña actual</label>
        <input type="password" name="current_password" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>
      <div>
        <label class="text-sm font-medium">Nueva contraseña</label>
        <input type="password" name="password" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>
      <div>
        <label class="text-sm font-medium">Confirmar</label>
        <input type="password" name="password_confirmation" class="mt-1 w-full rounded-xl border-slate-200" required>
      </div>
      <button type="submit" class="rounded-xl bg-slate-900 text-white px-4 py-2 font-medium hover:opacity-90">Actualizar</button>
    </form>
  </div>
</div>
@endsection
