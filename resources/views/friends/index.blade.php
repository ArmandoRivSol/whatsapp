@extends('layouts.app')
@section('content')
<div class="grid lg:grid-cols-3 gap-6">

  <div class="lg:col-span-2 space-y-6">
    <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
      <div class="flex items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold">Usuarios</h1>
          <p class="text-slate-600">Busca y manda solicitud.</p>
        </div>
        <form method="GET" class="w-72">
          <input name="q" value="{{ $q }}" placeholder="Buscar..." class="w-full rounded-xl border-slate-200">
        </form>
      </div>

      <div class="mt-4 divide-y">
        @foreach($suggestions as $u)
          <div class="py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
              <img class="w-10 h-10 rounded-full object-cover border"
                   src="{{ $u->avatar_path ? url('/storage/'.$u->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($u->name) }}" alt="">
              <div>
                <div class="font-medium">{{ $u->name }}</div>
                <div class="text-sm text-slate-600">{{ $u->email }}</div>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <form method="POST" action="{{ route('friends.request', $u->id) }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-sm">Solicitar</button>
              </form>
              <form method="POST" action="{{ route('chat.start', $u->id) }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm">Chat</button>
              </form>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
      <h2 class="text-xl font-semibold">Mis amigos</h2>
      <div class="mt-4 divide-y">
        @forelse($friends as $f)
          <div class="py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
              <img class="w-10 h-10 rounded-full object-cover border"
                   src="{{ $f->avatar_path ? url('/storage/'.$f->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($f->name) }}" alt="">
              <div>
                <div class="font-medium">{{ $f->name }}</div>
                <div class="text-sm text-slate-600">{{ $f->email }}</div>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <form method="POST" action="{{ route('chat.start', $f->id) }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-sm">Abrir chat</button>
              </form>
              <form method="POST" action="{{ route('friends.remove', $f->id) }}" onsubmit="return confirm('¿Eliminar amigo?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 text-sm">Eliminar</button>
              </form>
            </div>
          </div>
        @empty
          <div class="py-6 text-slate-600">Aún no tienes amigos.</div>
        @endforelse
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
      <h2 class="text-xl font-semibold">Solicitudes recibidas</h2>
      <div class="mt-4 space-y-3">
        @forelse($incoming as $r)
          <div class="rounded-xl border border-slate-200 p-3">
            <div class="font-medium">{{ $r->sender->name }}</div>
            <div class="text-sm text-slate-600">{{ $r->sender->email }}</div>
            <div class="mt-3 flex gap-2">
              <form method="POST" action="{{ route('friends.accept', $r->id) }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-sm">Aceptar</button>
              </form>
              <form method="POST" action="{{ route('friends.reject', $r->id) }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm">Rechazar</button>
              </form>
            </div>
          </div>
        @empty
          <div class="text-slate-600">No hay solicitudes.</div>
        @endforelse
      </div>
    </div>

    <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
      <h2 class="text-xl font-semibold">Solicitudes enviadas</h2>
      <div class="mt-4 space-y-3">
        @forelse($outgoing as $r)
          <div class="rounded-xl border border-slate-200 p-3">
            <div class="font-medium">{{ $r->receiver->name }}</div>
            <div class="text-sm text-slate-600">{{ $r->receiver->email }}</div>
            <div class="mt-2 text-xs text-slate-500">Pendiente</div>
          </div>
        @empty
          <div class="text-slate-600">No has enviado solicitudes.</div>
        @endforelse
      </div>
    </div>
  </div>
</div>
@endsection
