<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class ChatApiController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        $convs = Conversation::query()
            ->whereHas('participants', fn($q) => $q->where('user_id',$me->id))
            ->with(['participants' => fn($q) => $q->select('users.id','name','email','avatar_path'),
                    'messages' => fn($q) => $q->latest()->limit(1)])
            ->latest('updated_at')
            ->get();

        return response()->json(['ok'=>true,'conversations'=>$convs]);
    }

    public function startDirect(Request $request, User $user)
    {
        $me = $request->user();
        if ($user->id === $me->id) return response()->json(['ok'=>false,'error'=>'Invalid user'], 400);

        $existing = Conversation::where('type','direct')
            ->whereHas('participants', fn($q) => $q->where('user_id',$me->id))
            ->whereHas('participants', fn($q) => $q->where('user_id',$user->id))
            ->first();

        if (!$existing) {
            $existing = Conversation::create(['type'=>'direct']);
            $existing->participants()->attach([$me->id, $user->id]);
        }

        return response()->json(['ok'=>true,'conversation_id'=>$existing->id]);
    }

    public function createGroup(Request $request)
    {
        $me = $request->user();

        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'member_ids' => ['required','array','min:1'],
            'member_ids.*' => ['integer'],
        ]);

        $conv = Conversation::create(['type'=>'group','name'=>$data['name']]);
        $ids = array_values(array_unique(array_merge([$me->id], $data['member_ids'])));
        $conv->participants()->attach($ids);

        return response()->json(['ok'=>true,'conversation_id'=>$conv->id]);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id',$me->id)->exists(), 403);

        $conversation->load(['participants' => fn($q) => $q->select('users.id','name','email','avatar_path')]);
        return response()->json(['ok'=>true,'conversation'=>$conversation]);
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id',$me->id)->exists(), 403);

        $afterId = (int) $request->query('after_id', 0);

        $msgs = Message::where('conversation_id',$conversation->id)
            ->when($afterId>0, fn($q)=>$q->where('id','>',$afterId))
            ->with(['sender:id,name,avatar_path'])
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(function($m){
                $text = $m->body ?? (method_exists($m,'bodyPlain') ? $m->bodyPlain() : null);
                return [
                    'id'=>$m->id,
                    'sender_id'=>$m->sender_id,
                    'sender_name'=>$m->sender?->name,
                    'type'=>$m->type ?? 'text',
                    'text'=>$text,
                    'created_at'=>optional($m->created_at)->toDateTimeString(),
                ];
            });

        return response()->json(['ok'=>true,'messages'=>$msgs]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $me = $request->user();
        abort_unless($conversation->participants()->where('user_id',$me->id)->exists(), 403);

        $data = $request->validate([
            'text' => ['required','string','max:5000'],
        ]);

        $text = trim($data['text']);
        if ($text === '') return response()->json(['ok'=>false,'error'=>'Vacío'], 422);

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $me->id,
            'type' => 'text',
            'body' => $text,
            'body_encrypted' => Crypt::encryptString($text),
        ]);

        $conversation->touch();

        return response()->json(['ok'=>true,'message_id'=>$msg->id]);
    }
}
