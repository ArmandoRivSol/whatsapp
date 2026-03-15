<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;

class FriendApiController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        $friendsIds = Friendship::where('user_id',$me->id)->pluck('friend_id');
        $friends = User::whereIn('id', $friendsIds)->select('id','name','email','avatar_path')->orderBy('name')->get();

        $incoming = FriendRequest::where('receiver_id',$me->id)->where('status','pending')->with('sender:id,name,email,avatar_path')->latest()->get();
        $outgoing = FriendRequest::where('sender_id',$me->id)->where('status','pending')->with('receiver:id,name,email,avatar_path')->latest()->get();

        return response()->json(['ok'=>true,'friends'=>$friends,'incoming'=>$incoming,'outgoing'=>$outgoing]);
    }

    public function request(Request $request, User $user)
    {
        $me = $request->user();
        if ($user->id === $me->id) return response()->json(['ok'=>false,'error'=>'Invalid user'], 400);

        $alreadyFriends = Friendship::where('user_id',$me->id)->where('friend_id',$user->id)->exists();
        if ($alreadyFriends) return response()->json(['ok'=>true,'message'=>'Ya son amigos']);

        $exists = FriendRequest::where(function($q) use($me,$user){
                $q->where('sender_id',$me->id)->where('receiver_id',$user->id);
            })->orWhere(function($q) use($me,$user){
                $q->where('sender_id',$user->id)->where('receiver_id',$me->id);
            })->where('status','pending')->exists();

        if ($exists) return response()->json(['ok'=>true,'message'=>'Ya hay una solicitud pendiente']);

        FriendRequest::create([
            'sender_id'=>$me->id,
            'receiver_id'=>$user->id,
            'status'=>'pending',
        ]);

        return response()->json(['ok'=>true]);
    }

    public function accept(Request $request, FriendRequest $friendRequest)
    {
        $me = $request->user();
        if ($friendRequest->receiver_id !== $me->id) return response()->json(['ok'=>false,'error'=>'Forbidden'], 403);

        $friendRequest->update(['status'=>'accepted']);
        Friendship::firstOrCreate(['user_id'=>$me->id,'friend_id'=>$friendRequest->sender_id]);
        Friendship::firstOrCreate(['user_id'=>$friendRequest->sender_id,'friend_id'=>$me->id]);

        return response()->json(['ok'=>true]);
    }

    public function reject(Request $request, FriendRequest $friendRequest)
    {
        $me = $request->user();
        if ($friendRequest->receiver_id !== $me->id) return response()->json(['ok'=>false,'error'=>'Forbidden'], 403);
        $friendRequest->update(['status'=>'rejected']);
        return response()->json(['ok'=>true]);
    }

    public function remove(Request $request, User $user)
    {
        $me = $request->user();
        Friendship::where('user_id',$me->id)->where('friend_id',$user->id)->delete();
        Friendship::where('user_id',$user->id)->where('friend_id',$me->id)->delete();
        return response()->json(['ok'=>true]);
    }
}
