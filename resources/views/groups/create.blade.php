@extends('layouts.app')
@section('content')
<div class="max-w-3xl mx-auto">
  <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
    <div class="flex items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-semibold">Crear grupo</h1>
        <p class="text-slate-600">Elige un nombre y selecciona amigos para iniciar un chat grupal.</p>
      </div>
      <a class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm" href="{{ route('chat.index') }}">← Volver</a>
    </div>

    @if($friends->isEmpty())
      <div class="mt-6 text-slate-600">
        Aún no tienes amigos. Ve a <a class="underline" href="{{ route('friends.index') }}">Amigos</a>.
      </div>
    @else
      <form class="mt-6 space-y-5" method="POST" action="{{ route('groups.store') }}">
        @csrf

        <div>
          <label class="text-sm font-medium">Nombre del grupo</label>
          <input name="name" value="{{ old('name') }}" class="mt-1 w-full rounded-xl border-slate-200" placeholder="Ej. Equipo de Compiladores" required>
          @error('name')
            <div class="text-sm text-rose-600 mt-1">{{ $message }}</div>
          @enderror
        </div>

        <div>
          <div class="flex items-center justify-between">
            <label class="text-sm font-medium">Selecciona amigos</label>
            <button type="button" class="text-sm underline" onclick="toggleAll(true)">Seleccionar todo</button>
          </div>

          <div class="mt-3 grid sm:grid-cols-2 gap-3">
            @foreach($friends as $f)
              <label class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 cursor-pointer">
                <input class="memberCheck" type="checkbox" name="members[]" value="{{ $f->id }}" {{ in_array($f->id, old('members', [])) ? 'checked' : '' }}>
                <img class="w-9 h-9 rounded-full object-cover border" src="{{ $f->avatar_path ? asset('storage/'.$f->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($f->name) }}" alt="">
                <div>
                  <div class="font-medium">{{ $f->name }}</div>
                  <div class="text-xs text-slate-600">{{ $f->email }}</div>
                </div>
              </label>
            @endforeach
          </div>

          @error('members')
            <div class="text-sm text-rose-600 mt-2">{{ $message }}</div>
          @enderror
        </div>

        <div class="flex items-center gap-2">
          <button class="rounded-xl bg-slate-900 text-white px-4 py-2 font-medium hover:opacity-90">Crear grupo</button>
          <button type="button" class="rounded-xl border border-slate-200 px-4 py-2 font-medium" onclick="toggleAll(false)">Limpiar</button>
        </div>
      </form>
    @endif
  </div>
</div>

<script>
function toggleAll(state){
  document.querySelectorAll('.memberCheck').forEach(ch => ch.checked = state);
}
</script>
@endsection
