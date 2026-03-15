<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\FriendRequest;
use App\Models\Friendship;
use Illuminate\Http\Request;

class FriendController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $q = $request->query('q');

        $friendsIds = Friendship::where('user_id', $me->id)->pluck('friend_id');

        $suggestions = User::query()
            ->where('id', '!=', $me->id)
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($x) use ($q) {
                    $x->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get();

        $incoming = FriendRequest::where('receiver_id', $me->id)
            ->where('status', 'pending')
            ->with('sender')
            ->latest()
            ->get();

        $outgoing = FriendRequest::where('sender_id', $me->id)
            ->where('status', 'pending')
            ->with('receiver')
            ->latest()
            ->get();

        $friends = User::whereIn('id', $friendsIds)->orderBy('name')->get();

        return view('friends.index', compact('q', 'suggestions', 'incoming', 'outgoing', 'friends'));
    }

    public function sendRequest(Request $request, User $user)
    {
        $me = $request->user();

        if ($user->id === $me->id) {
            abort(400, 'No puedes enviarte solicitud a ti mismo.');
        }

        $alreadyFriends = Friendship::where('user_id', $me->id)
            ->where('friend_id', $user->id)
            ->exists();

        if ($alreadyFriends) {
            return back()->with('ok', 'Ya son amigos');
        }

        $exists = FriendRequest::where('status', 'pending')
            ->where(function ($q) use ($me, $user) {
                $q->where(function ($q2) use ($me, $user) {
                    $q2->where('sender_id', $me->id)->where('receiver_id', $user->id);
                })->orWhere(function ($q2) use ($me, $user) {
                    $q2->where('sender_id', $user->id)->where('receiver_id', $me->id);
                });
            })
            ->exists();

        if ($exists) {
            return back()->with('ok', 'Ya hay una solicitud pendiente');
        }

        FriendRequest::create([
            'sender_id'   => $me->id,
            'receiver_id' => $user->id,
            'status'      => 'pending',
        ]);

        return back()->with('ok', 'Solicitud enviada');
    }

    public function accept(Request $request, $requestId)
    {
        $me = $request->user();

        $fr = FriendRequest::where('id', $requestId)->firstOrFail();

        if ((int)$fr->receiver_id !== (int)$me->id) {
            abort(403);
        }

        if ($fr->status !== 'pending') {
            return back()->with('ok', 'Esa solicitud ya fue procesada');
        }

        $fr->update(['status' => 'accepted']);

        Friendship::firstOrCreate(['user_id' => $me->id, 'friend_id' => $fr->sender_id]);
        Friendship::firstOrCreate(['user_id' => $fr->sender_id, 'friend_id' => $me->id]);

        return back()->with('ok', 'Ahora son amigos');
    }

    public function reject(Request $request, $requestId)
    {
        $me = $request->user();

        $fr = FriendRequest::where('id', $requestId)->firstOrFail();

        if ((int)$fr->receiver_id !== (int)$me->id) {
            abort(403);
        }

        if ($fr->status !== 'pending') {
            return back()->with('ok', 'Esa solicitud ya fue procesada');
        }

        $fr->update(['status' => 'rejected']);

        return back()->with('ok', 'Solicitud rechazada');
    }

    public function remove(Request $request, User $user)
    {
        $me = $request->user();

        Friendship::where('user_id', $me->id)->where('friend_id', $user->id)->delete();
        Friendship::where('user_id', $user->id)->where('friend_id', $me->id)->delete();

        return back()->with('ok', 'Amigo eliminado');
    }
}
