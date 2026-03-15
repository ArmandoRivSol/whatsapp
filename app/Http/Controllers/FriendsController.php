<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\FriendRequest;
use App\Models\Friendship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FriendsController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();
        $q = trim((string) $request->get('q', ''));

        $users = User::query()
            ->when($q !== '', fn($qq) => $qq->where(function($w) use ($q){
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            ->where('id', '<>', $me->id)
            ->orderBy('name')
            ->limit(50)
            ->get();

        // Incoming requests (someone -> me)
        $incoming = FriendRequest::query()
            ->with('sender')
            ->where('receiver_id', $me->id)
            ->where('status', 'pending')
            ->latest()
            ->get();

        // Outgoing requests (me -> someone)
        $outgoing = FriendRequest::query()
            ->with('receiver')
            ->where('sender_id', $me->id)
            ->where('status', 'pending')
            ->latest()
            ->get();

        $friendIds = Friendship::query()
            ->where('user_id', $me->id)
            ->pluck('friend_id')
            ->all();

        $friends = User::query()
            ->whereIn('id', $friendIds)
            ->orderBy('name')
            ->get();

        return view('friends.index', compact('users', 'incoming', 'outgoing', 'friends', 'q'));
    }

    public function send(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($user->id === $me->id, 400);

        // Already friends?
        $alreadyFriends = Friendship::query()
            ->where('user_id', $me->id)
            ->where('friend_id', $user->id)
            ->exists();

        if ($alreadyFriends) {
            return back()->with('status', 'Ya son amigos.');
        }

        // Existing pending request either direction?
        $exists = FriendRequest::query()
            ->where(function($q) use ($me, $user) {
                $q->where('sender_id', $me->id)->where('receiver_id', $user->id);
            })
            ->orWhere(function($q) use ($me, $user) {
                $q->where('sender_id', $user->id)->where('receiver_id', $me->id);
            })
            ->where('status', 'pending')
            ->exists();

        if ($exists) {
            return back()->with('status', 'Ya existe una solicitud pendiente.');
        }

        FriendRequest::create([
            'sender_id' => $me->id,
            'receiver_id' => $user->id,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Solicitud enviada.');
    }

    public function cancel(Request $request, User $user)
    {
        $me = $request->user();

        FriendRequest::query()
            ->where('sender_id', $me->id)
            ->where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->delete();

        return back()->with('status', 'Solicitud cancelada.');
    }

    /**
     * Accept a friend request.
     * NOTE: Parameter is FriendRequest ID (route-model-binding).
     */
    public function accept(Request $request, FriendRequest $friendRequest)
    {
        $me = $request->user();

        // Only the receiver can accept.
        abort_if($friendRequest->receiver_id !== $me->id, 403);
        abort_if($friendRequest->status !== 'pending', 400);

        DB::transaction(function () use ($friendRequest) {
            $friendRequest->update(['status' => 'accepted']);

            // Create symmetric friendships
            Friendship::firstOrCreate([
                'user_id' => $friendRequest->sender_id,
                'friend_id' => $friendRequest->receiver_id,
            ]);

            Friendship::firstOrCreate([
                'user_id' => $friendRequest->receiver_id,
                'friend_id' => $friendRequest->sender_id,
            ]);

            // Remove any opposite pending request if exists
            FriendRequest::query()
                ->where('sender_id', $friendRequest->receiver_id)
                ->where('receiver_id', $friendRequest->sender_id)
                ->where('status', 'pending')
                ->delete();
        });

        return redirect()->route('friends.index')->with('status', 'Solicitud aceptada.');
    }

    public function reject(Request $request, FriendRequest $friendRequest)
    {
        $me = $request->user();
        abort_if($friendRequest->receiver_id !== $me->id, 403);
        abort_if($friendRequest->status !== 'pending', 400);

        $friendRequest->delete();

        return redirect()->route('friends.index')->with('status', 'Solicitud rechazada.');
    }

    public function remove(Request $request, User $user)
    {
        $me = $request->user();
        abort_if($user->id === $me->id, 400);

        Friendship::query()
            ->where('user_id', $me->id)
            ->where('friend_id', $user->id)
            ->delete();

        Friendship::query()
            ->where('user_id', $user->id)
            ->where('friend_id', $me->id)
            ->delete();

        // Clean pending requests either way
        FriendRequest::query()
            ->where(function($q) use ($me, $user){
                $q->where('sender_id', $me->id)->where('receiver_id', $user->id);
            })
            ->orWhere(function($q) use ($me, $user){
                $q->where('sender_id', $user->id)->where('receiver_id', $me->id);
            })
            ->delete();

        return back()->with('status', 'Amigo eliminado.');
    }
}
