@extends('layouts.app')
@section('content')
<div class="grid lg:grid-cols-3 gap-6">

  <div class="lg:col-span-2">
    <div class="glass rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      @php
        $isGroup = (($conversation->type ?? 'direct') === 'group');
        $title = $isGroup ? ($conversation->name ?: 'Grupo') : ($other?->name ?? 'Chat');
        $avatar = $isGroup
          ? 'https://ui-avatars.com/api/?name='.urlencode($title)
          : ($other && $other->avatar_path ? url('/storage/'.$other->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($title));
      @endphp

      <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <img class="w-10 h-10 rounded-full object-cover border" src="{{ $avatar }}" alt="">
          <div>
            <div class="font-semibold">{{ $title }}</div>
            <div class="text-xs text-slate-500">
              @if($isGroup)
                Grupo • {{ isset($participants) ? $participants->count() : '' }} participantes
              @else
                Chat cifrado (servidor)
              @endif
            </div>
          </div>
        </div>

        @if($isGroup && isset($participants))
          <div class="hidden md:block text-xs text-slate-500 text-right">
            {{ $participants->pluck('name')->take(4)->join(', ') }}@if($participants->count() > 4)…@endif
          </div>
        @endif
      </div>

      <div id="chatBox" class="h-[62vh] overflow-y-auto scrollbar p-4 bg-white">
        @php $initialLastId = 0; @endphp

        @if(isset($messages) && count($messages))
          @foreach($messages as $m)
            @php
              $initialLastId = max($initialLastId, (int)$m->id);
              $mine = ((int)$m->sender_id === (int)auth()->id());
              $avatar = $m->sender?->avatar_path ? url('/storage/'.$m->sender->avatar_path) : 'https://ui-avatars.com/api/?name='.urlencode($m->sender?->name ?? 'User');
              $plain = $m->body ?? $m->bodyPlain();
            @endphp

            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }} gap-2 mb-3">
              @if(!$mine)
                <img class="w-8 h-8 rounded-full border object-cover" src="{{ $avatar }}" alt="">
              @endif

              <div class="max-w-[75%]">
                <div class="rounded-2xl px-4 py-2 {{ $mine ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-900' }}">
                  @if($plain)
                    <div class="whitespace-pre-wrap">{{ $plain }}</div>
                  @endif

                  @if($m->attachments && $m->attachments->count())
                    @foreach($m->attachments as $a)
                      @php $url = route('attachment.download', $a); @endphp

                      @if(str_starts_with($a->mime, 'image/'))
                        <a href="{{ $url }}" target="_blank">
                          <img class="mt-2 max-w-xs rounded-xl border" src="{{ $url }}" alt="{{ $a->original_name }}">
                        </a>
                      @elseif(str_starts_with($a->mime, 'video/'))
                        <video class="mt-2 max-w-xs rounded-xl border" controls src="{{ $url }}"></video>
                      @elseif(str_starts_with($a->mime, 'audio/'))
                        <audio class="mt-2 w-full" controls src="{{ $url }}"></audio>
                      @else
                        <a class="mt-2 inline-block text-sm underline" href="{{ $url }}" target="_blank">
                          Descargar: {{ $a->original_name }}
                        </a>
                      @endif
                    @endforeach
                  @endif
                </div>

                <div class="text-[11px] text-slate-500 mt-1 {{ $mine ? 'text-right' : '' }}">
                  {{ optional($m->created_at)->toDateTimeString() }}
                </div>
              </div>

              @if($mine)
                <img class="w-8 h-8 rounded-full border object-cover" src="{{ $avatar }}" alt="">
              @endif
            </div>
          @endforeach
        @endif
      </div>

      <div class="p-4 border-t border-slate-200 bg-slate-50">
        <form id="sendForm" class="flex items-end gap-2" enctype="multipart/form-data">
          <textarea id="text" name="text" rows="1" placeholder="Escribe un mensaje..."
            class="flex-1 resize-none rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"></textarea>

          <label class="cursor-pointer px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm">
            📎
            <input id="files" name="files[]" type="file" multiple class="hidden" accept="image/*,video/*,audio/*">
          </label>

          <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-medium">Enviar</button>
        </form>

        <div id="fileHint" class="text-xs text-slate-500 mt-2"></div>
      </div>
    </div>
  </div>

  <div class="space-y-6">
    <!-- Panel IA tipo chat -->
    <div class="glass rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-slate-900 text-white">✨</span>
          <div>
            <div class="font-semibold">Asistente IA</div>
            <div class="text-xs text-slate-500">Pregúntale sobre esta conversación</div>
          </div>
        </div>
        <button id="aiClear" type="button" class="text-xs px-2 py-1 rounded-lg border border-slate-200 bg-white">Limpiar</button>
      </div>

      <div id="aiBox" class="h-[42vh] overflow-y-auto scrollbar p-4 bg-white space-y-3"></div>

      <div class="p-4 border-t border-slate-200 bg-slate-50">
        <form id="aiForm" class="flex items-end gap-2">
          <textarea id="aiPrompt" rows="1" placeholder="Escribe una pregunta..."
            class="flex-1 resize-none rounded-xl border-slate-200 focus:border-slate-400 focus:ring-slate-200"></textarea>
          <button id="aiSend" type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-medium">Enviar</button>
        </form>
        <div id="aiHint" class="text-xs text-slate-500 mt-2">Usa contexto del chat. (Hugging Face)</div>
      </div>
    </div>

    <div class="glass rounded-2xl border border-slate-200 p-6 shadow-sm">
      <h3 class="text-lg font-semibold">Tips</h3>
      <ul class="mt-3 text-sm text-slate-600 space-y-2 list-disc pl-5">
        <li>Se actualiza cada ~2s (polling).</li>
        <li>Archivos hasta 50MB (ajustable).</li>
        <li>Texto y archivos se guardan cifrados con APP_KEY.</li>
      </ul>
      <div class="mt-4">
        <a class="text-sm hover:underline" href="{{ route('chat.index') }}">← Volver a chats</a>
      </div>
    </div>
  </div>
</div>

<script>
const fetchUrl = "{{ route('chat.messages', $conversation) }}";
const sendUrl  = "{{ route('chat.send', $conversation) }}";
const aiUrl    = "{{ route('chat.ai', $conversation) }}";
const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

const chatBox = document.getElementById('chatBox');
const form = document.getElementById('sendForm');
const text = document.getElementById('text');
const files = document.getElementById('files');
const fileHint = document.getElementById('fileHint');

let lastId = {{ (int)($initialLastId ?? 0) }};

function esc(s){ return (s||'').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function attachmentPreview(a){
  const url = a.url;
  if (!a || !a.mime) return '';
  if (a.mime.startsWith('image/')) return `<a href="${url}" target="_blank"><img class="mt-2 max-w-xs rounded-xl border" src="${url}" alt="${esc(a.name)}"></a>`;
  if (a.mime.startsWith('video/')) return `<video class="mt-2 max-w-xs rounded-xl border" controls src="${url}"></video>`;
  if (a.mime.startsWith('audio/')) return `<audio class="mt-2 w-full" controls src="${url}"></audio>`;
  return `<a class="mt-2 inline-block text-sm underline" href="${url}" target="_blank">Descargar: ${esc(a.name)}</a>`;
}

function bubble(m){
  const mine = (m.sender.id === {{ auth()->id() }});
  const align = mine ? 'justify-end' : 'justify-start';
  const bg = mine ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-900';
  const avatar = m.sender.avatar ? m.sender.avatar : `https://ui-avatars.com/api/?name=${encodeURIComponent(m.sender.name)}`;

  const att = (m.attachments||[]).map(attachmentPreview).join('');
  const content = (m.text ?? m.message ?? '');
  const textHtml = content ? `<div class="whitespace-pre-wrap">${esc(content)}</div>` : '';

  return `
  <div class="flex ${align} gap-2 mb-3">
    ${mine ? '' : `<img class="w-8 h-8 rounded-full border object-cover" src="${avatar}" alt="">`}
    <div class="max-w-[75%]">
      <div class="rounded-2xl px-4 py-2 ${bg}">
        ${textHtml}
        ${att}
      </div>
      <div class="text-[11px] text-slate-500 mt-1 ${mine?'text-right':''}">${esc(m.created_at || '')}</div>
    </div>
    ${mine ? `<img class="w-8 h-8 rounded-full border object-cover" src="${avatar}" alt="">` : ''}
  </div>`;
}

async function loadMessages(){
  const res = await fetch(fetchUrl + `?after_id=${lastId}`, { headers: { 'Accept': 'application/json' } });
  if (!res.ok) return;

  const data = await res.json().catch(()=>({}));
  if (!data.messages) return;

  for (const m of data.messages){
    chatBox.insertAdjacentHTML('beforeend', bubble(m));
    lastId = Math.max(lastId, m.id);
  }
  if (data.messages.length) chatBox.scrollTop = chatBox.scrollHeight;
}

// enviar mensaje normal
form.addEventListener('submit', async (e) => {
  e.preventDefault();

  const fd = new FormData();
  fd.append('text', text.value);
  for (const f of files.files) fd.append('files[]', f);

  const res = await fetch(sendUrl, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    body: fd
  });

  if (res.ok){
    text.value='';
    files.value='';
    fileHint.textContent='';
    await loadMessages();
  } else {
    const err = await res.json().catch(()=>({}));
    alert(err.error || 'Error al enviar');
  }
});

files.addEventListener('change', () => {
  if (!files.files.length) return fileHint.textContent='';
  const names = Array.from(files.files).map(f => `${f.name} (${Math.round(f.size/1024/1024)}MB)`).join(', ');
  fileHint.textContent = `Adjuntos: ${names}`;
});

text.addEventListener('input', () => {
  text.style.height = 'auto';
  text.style.height = (text.scrollHeight) + 'px';
});

// ==== IA PANEL ====
const aiBox = document.getElementById('aiBox');
const aiForm = document.getElementById('aiForm');
const aiPrompt = document.getElementById('aiPrompt');
const aiClear = document.getElementById('aiClear');

function aiBubble(text, who='ai'){
  const mine = who === 'me';
  const align = mine ? 'justify-end' : 'justify-start';
  const bg = mine ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-900';
  return `
    <div class="flex ${align}">
      <div class="max-w-[90%] rounded-2xl px-4 py-2 ${bg} whitespace-pre-wrap">
        ${esc(text)}
      </div>
    </div>`;
}

function aiAppend(text, who='ai'){
  aiBox.insertAdjacentHTML('beforeend', aiBubble(text, who));
  aiBox.scrollTop = aiBox.scrollHeight;
}

function aiSetLoading(on){
  document.getElementById('aiSend').disabled = on;
  aiPrompt.disabled = on;
}

aiClear.addEventListener('click', () => {
  aiBox.innerHTML = '';
  localStorage.removeItem('ai_history_' + {{ (int)$conversation->id }});
});

function aiSave(){
  localStorage.setItem('ai_history_' + {{ (int)$conversation->id }}, aiBox.innerHTML);
}
function aiLoad(){
  const html = localStorage.getItem('ai_history_' + {{ (int)$conversation->id }});
  if (html) aiBox.innerHTML = html;
}
aiLoad();

aiForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const prompt = (aiPrompt.value || '').trim();
  if (!prompt) return;

  aiAppend(prompt, 'me');
  aiPrompt.value = '';
  aiPrompt.style.height = 'auto';
  aiSetLoading(true);
  aiSave();

  const res = await fetch(aiUrl, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type':'application/json' },
    body: JSON.stringify({ prompt })
  });

  const data = await res.json().catch(()=>({}));
  if (!data.ok) {
    aiAppend(data.error || 'Falló IA', 'ai');
    aiSetLoading(false);
    aiSave();
    return;
  }

  aiAppend(data.text || '(sin respuesta)', 'ai');
  aiSetLoading(false);
  aiSave();

  // opcional: refrescar chat principal (si guardas la respuesta como mensaje)
  await loadMessages();
});

aiPrompt.addEventListener('input', () => {
  aiPrompt.style.height = 'auto';
  aiPrompt.style.height = (aiPrompt.scrollHeight) + 'px';
});

chatBox.scrollTop = chatBox.scrollHeight;
loadMessages();
setInterval(loadMessages, 2000);
</script>
@endsection
