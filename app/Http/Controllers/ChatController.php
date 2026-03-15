<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        $conversations = Conversation::query()
            ->whereHas('participants', fn($q) => $q->where('user_id', $me->id))
            ->with([
                'participants' => fn($q) => $q->select('users.id', 'name', 'email', 'avatar_path'),
                'messages' => fn($q) => $q->latest()->limit(1),
            ])
            ->latest('updated_at')
            ->get();

        return view('chat.index', compact('conversations'));
    }

    public function start(Request $request, User $user)
    {
        $me = $request->user();
        if ($user->id === $me->id) abort(400);

        $existing = Conversation::where('type', 'direct')
            ->whereHas('participants', fn($q) => $q->where('user_id', $me->id))
            ->whereHas('participants', fn($q) => $q->where('user_id', $user->id))
            ->first();

        if (!$existing) {
            $existing = Conversation::create(['type' => 'direct']);
            $existing->participants()->attach([$me->id, $user->id]);
        }

        return redirect()->route('chat.show', $existing);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id', $me->id)->exists(), 403);

        $participants = $conversation->participants()
            ->select('users.id', 'name', 'email', 'avatar_path')
            ->orderBy('name')
            ->get();

        // Para chat directo mostramos "other"; para grupo usamos $conversation->name
        $other = null;
        if (($conversation->type ?? 'direct') === 'direct') {
            $other = $participants->firstWhere('id', '!=', $me->id);
        }

        $messages = Message::where('conversation_id', $conversation->id)
            ->with(['sender:id,name,avatar_path', 'attachments'])
            ->orderBy('id')
            ->limit(200)
            ->get();

        return view('chat.show', [
            'conversation' => $conversation,
            'other' => $other,
            'participants' => $participants,
            'messages' => $messages,
        ]);
    }

    public function fetchMessages(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id', $me->id)->exists(), 403);

        $afterId = (int) $request->query('after_id', 0);

        $messages = Message::where('conversation_id', $conversation->id)
            ->when($afterId > 0, fn($q) => $q->where('id', '>', $afterId))
            ->with(['sender:id,name,avatar_path', 'attachments'])
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(function ($m) {
                $plain = $m->body;
                if ($plain === null || $plain === '') {
                    $plain = $m->bodyPlain();
                }

                $kind = $m->type ?? 'text';

                return [
                    'id' => $m->id,
                    'sender' => [
                        'id' => $m->sender->id,
                        'name' => $m->sender->name,
                        'avatar' => $m->sender->avatar_path ? url('/storage/'.$m->sender->avatar_path) : null,
                    ],
                    'type' => $kind,
                    'kind' => $kind,
                    'text' => $plain,
                    'message' => $plain,
                    'created_at' => optional($m->created_at)->toDateTimeString(),
                    'attachments' => $m->attachments->map(fn($a) => [
                        'id' => $a->id,
                        'name' => $a->original_name,
                        'mime' => $a->mime,
                        'size' => $a->size,
                        'url' => route('attachment.download', $a),
                    ]),
                ];
            });

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id', $me->id)->exists(), 403);

        $request->validate([
            'text' => ['nullable', 'string', 'max:5000'],
            'files.*' => ['nullable', 'file', 'max:51200'],
        ]);

        $text = trim((string) $request->input('text', ''));
        $hasText = $text !== '';
        $hasFiles = $request->hasFile('files');

        if (!$hasText && !$hasFiles) {
            return response()->json(['error' => 'Vacío'], 422);
        }

        $type = $hasFiles ? 'file' : 'text';

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $me->id,
            'type' => $type,
            'body' => $hasText ? $text : null,
            'body_encrypted' => $hasText ? Crypt::encryptString($text) : null,
        ]);

        if ($hasFiles) {
            foreach ($request->file('files') as $file) {
                if (!$file) continue;

                $originalName = $file->getClientOriginalName();
                $mime = $file->getClientMimeType() ?: 'application/octet-stream';
                $bytes = file_get_contents($file->getRealPath());

                $payload = Crypt::encryptString(base64_encode($bytes));

                $path = 'chat_encrypted/' . date('Y/m/d') . '/' . Str::uuid() . '.bin';
                Storage::disk('local')->put($path, $payload);

                MessageAttachment::create([
                    'message_id' => $message->id,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => $originalName,
                    'mime' => $mime,
                    'size' => $file->getSize(),
                ]);

                if (str_starts_with($mime, 'image/')) $message->type = 'image';
                elseif (str_starts_with($mime, 'video/')) $message->type = 'video';
                elseif (str_starts_with($mime, 'audio/')) $message->type = 'audio';
                else $message->type = 'file';
            }
            $message->save();
        }

        $conversation->touch();

        return response()->json([
            'ok' => true,
            'message_id' => $message->id,
            'message' => [
                'id' => $message->id,
                'kind' => $message->type ?? 'text',
                'type' => $message->type ?? 'text',
                'text' => $message->body ?? $message->bodyPlain(),
                'created_at' => optional($message->created_at)->toDateTimeString(),
            ],
        ]);
    }

    public function downloadAttachment(Request $request, MessageAttachment $attachment)
    {
        $me = $request->user();
        $conversation = $attachment->message->conversation;
        abort_unless($conversation->participants()->where('user_id', $me->id)->exists(), 403);

        $payload = Storage::disk($attachment->disk)->get($attachment->path);
        $decoded = Crypt::decryptString($payload);
        $bytes = base64_decode($decoded);

        return response($bytes, 200, [
            'Content-Type' => $attachment->mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($attachment->original_name) . '"',
        ]);
    }
}
