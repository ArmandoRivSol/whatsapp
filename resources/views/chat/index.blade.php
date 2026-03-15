@extends('layouts.app')
@section('content')
<div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
  <div class="flex items-center justify-between gap-3 flex-wrap">
    <div>
      <h1 class="text-2xl font-semibold">Chats</h1>
      <p class="text-slate-600">Tus conversaciones recientes.</p>
    </div>
    <div class="flex items-center gap-2">
      <a class="px-3 py-1.5 rounded-lg border border-slate-200 text-sm" href="{{ route('friends.index') }}">Buscar amigos</a>
      <a class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-sm" href="{{ route('groups.create') }}">Crear grupo</a>
    </div>
  </div>

  <div class="mt-4 divide-y">
    @forelse($conversations as $c)
      @php
        $me = auth()->user();
        $isGroup = ($c->type === 'group');
        $other = $c->participants->firstWhere('id','!=',$me->id);
        $last = $c->messages->first();

        $title = $isGroup ? ($c->name ?: 'Grupo') : ($other?->name ?? 'Chat');
        $avatar = $isGroup
          ? 'https://ui-avatars.com/api/?name='.urlencode($title)
          : ($other && $other->avatar_path ? asset('storage/'.$other->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($title));

        $preview = 'Sin mensajes';
        if ($last) {
          $plain = $last->body ?? $last->bodyPlain();
          $kind = $last->type ?? 'text';
          $preview = ($kind !== 'text') ? '📎 Archivo' : Str::limit($plain ?? '', 55);
        }
      @endphp
      <a class="py-3 flex items-center justify-between hover:bg-slate-50 rounded-xl px-2" href="{{ route('chat.show', $c) }}">
        <div class="flex items-center gap-3">
          <img class="w-10 h-10 rounded-full object-cover border" src="{{ $avatar }}" alt="">
          <div>
            <div class="font-medium">{{ $title }}</div>
            <div class="text-sm text-slate-600">
              {{ $preview }}
            </div>
          </div>
        </div>
        <div class="text-xs text-slate-500">{{ $c->updated_at->diffForHumans() }}</div>
      </a>
    @empty
      <div class="py-6 text-slate-600">No tienes chats todavía. Ve a <a class="underline" href="{{ route('friends.index') }}">Amigos</a>.</div>
    @endforelse
  </div>
</div>
@endsection
