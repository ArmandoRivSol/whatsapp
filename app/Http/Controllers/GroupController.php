<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function create(Request $request)
    {
        $me = $request->user();

        $friendIds = Friendship::where('user_id', $me->id)->pluck('friend_id');
        $friends = User::whereIn('id', $friendIds)->orderBy('name')->get();

        return view('groups.create', compact('friends'));
    }

    public function store(Request $request)
    {
        $me = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'members' => ['required', 'array', 'min:1'],
            'members.*' => ['integer'],
        ]);

        // Solo permitir amigos
        $friendIds = Friendship::where('user_id', $me->id)->pluck('friend_id')->map(fn($x)=>(int)$x)->all();
        $selected = collect($data['members'])->map(fn($x)=>(int)$x)->filter(fn($id)=>in_array($id, $friendIds, true))->unique()->values();

        if ($selected->isEmpty()) {
            return back()->withErrors(['members' => 'Selecciona al menos 1 amigo.'])->withInput();
        }

        // Crear conversación tipo group
        $conversation = Conversation::create([
            'type' => 'group',
            'name' => $data['name'],
        ]);

        $conversation->participants()->attach($selected->push($me->id)->unique()->all());

        return redirect()->route('chat.show', $conversation)->with('ok', 'Grupo creado');
    }
}
