<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\GroupController;

Route::get('/', function () {
    return redirect()->route('chat.index');
});

// =======================
// AUTH
// =======================
Route::view('/login', 'auth.login')->name('login');
Route::post('/login', [RegisterController::class, 'login'])->name('login.post');

Route::view('/register', 'auth.register')->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.post');

Route::post('/logout', [RegisterController::class, 'logout'])->name('logout');

// =======================
// PASSWORD RESET
// =======================
Route::get('/password/forgot', [RegisterController::class, 'forgotForm'])->name('password.request');
Route::post('/password/email', [RegisterController::class, 'sendResetLink'])->name('password.email');
Route::get('/password/reset/{token}', [RegisterController::class, 'resetForm'])->name('password.reset');
Route::post('/password/reset', [RegisterController::class, 'resetPassword'])->name('password.update');

// =======================
// APP (PROTEGIDA)
// =======================
Route::middleware('auth')->group(function () {

    // Perfil
    Route::get('/profile', [RegisterController::class, 'profile'])->name('profile');
    Route::post('/profile/avatar', [RegisterController::class, 'updateAvatar'])->name('profile.avatar');
    Route::post('/profile/password', [RegisterController::class, 'changePassword'])->name('profile.password');

    // Amigos
    Route::get('/friends', [FriendController::class, 'index'])->name('friends.index');

    Route::post('/friends/request/{user}', [FriendController::class, 'sendRequest'])
        ->whereNumber('user')
        ->name('friends.request');

    // Aceptar / rechazar (ID de friend_requests)
    Route::post('/friends/accept/{request}', [FriendController::class, 'accept'])
        ->whereNumber('request')
        ->name('friends.accept');

    Route::post('/friends/reject/{request}', [FriendController::class, 'reject'])
        ->whereNumber('request')
        ->name('friends.reject');

    Route::delete('/friends/remove/{user}', [FriendController::class, 'remove'])
        ->whereNumber('user')
        ->name('friends.remove');

    // Chat
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');

    // Grupos
    Route::get('/groups/create', [GroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [GroupController::class, 'store'])->name('groups.store');

    Route::post('/chat/start/{user}', [ChatController::class, 'start'])
        ->whereNumber('user')
        ->name('chat.start');

    Route::get('/chat/{conversation}', [ChatController::class, 'show'])
        ->whereNumber('conversation')
        ->name('chat.show');

    Route::get('/chat/{conversation}/messages', [ChatController::class, 'fetchMessages'])
        ->whereNumber('conversation')
        ->name('chat.messages');

    Route::post('/chat/{conversation}/send', [ChatController::class, 'send'])
        ->whereNumber('conversation')
        ->name('chat.send');

    // IA (OpenAI)
    Route::post('/chat/{conversation}/ai', [AiController::class, 'ask'])
        ->whereNumber('conversation')
        ->name('chat.ai');

    // Adjuntos cifrados
    Route::get('/attachment/{attachment}', [ChatController::class, 'downloadAttachment'])
        ->whereNumber('attachment')
        ->name('attachment.download');
});
