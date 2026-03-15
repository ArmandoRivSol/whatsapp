<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatApiController;
use App\Http\Controllers\Api\FriendApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Rutas para aplicación móvil y consumo externo.
| Todas responden en formato JSON.
*/

/*
|--------------------------------------------------------------------------
| Rutas públicas de prueba
|--------------------------------------------------------------------------
*/

// Prueba rápida para saber si api.php está cargando correctamente
Route::get('/test', function () {
    return response()->json([
        'ok' => true,
        'message' => 'API funcionando correctamente',
        'app' => 'chatapp',
        'timestamp' => now()->toDateTimeString(),
    ], 200);
});

// Salud básica de la API
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'chatapp-api'
    ], 200);
});

/*
|--------------------------------------------------------------------------
| Autenticación pública
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| Rutas protegidas por token
|--------------------------------------------------------------------------
*/

Route::middleware('auth.apitoken')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Auth protegida
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::get('/me', [AuthController::class, 'me']);

    /*
    |--------------------------------------------------------------------------
    | Chats
    |--------------------------------------------------------------------------
    */
    Route::get('/chats', [ChatApiController::class, 'index']);
    Route::post('/chats/start/{user}', [ChatApiController::class, 'startDirect']);
    Route::post('/groups', [ChatApiController::class, 'createGroup']);

    Route::get('/chats/{conversation}', [ChatApiController::class, 'show']);
    Route::get('/chats/{conversation}/messages', [ChatApiController::class, 'messages']);
    Route::post('/chats/{conversation}/send', [ChatApiController::class, 'send']);

    /*
    |--------------------------------------------------------------------------
    | Amigos
    |--------------------------------------------------------------------------
    */
    Route::get('/friends', [FriendApiController::class, 'index']);
    Route::post('/friends/request/{user}', [FriendApiController::class, 'request']);
    Route::post('/friends/accept/{friendRequest}', [FriendApiController::class, 'accept']);
    Route::post('/friends/reject/{friendRequest}', [FriendApiController::class, 'reject']);
    Route::delete('/friends/remove/{user}', [FriendApiController::class, 'remove']);
});

/*
|--------------------------------------------------------------------------
| Fallback API
|--------------------------------------------------------------------------
| Si la ruta no existe, responder JSON en lugar de HTML.
*/
Route::fallback(function () {
    return response()->json([
        'ok' => false,
        'message' => 'Ruta API no encontrada'
    ], 404);
});