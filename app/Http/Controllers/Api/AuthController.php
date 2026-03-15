<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:60'],
                'email' => ['required', 'email', 'max:120', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'must_change_password' => false,
            ]);

            $tokenPlain = $this->issueToken($user, 'android');

            return response()->json([
                'ok' => true,
                'token' => $tokenPlain,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ], 201);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error interno en registro',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function login(Request $request)
    {
        try {
            $data = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required', 'string'],
            ]);

            $user = User::where('email', $data['email'])->first();

            if (!$user) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Usuario no encontrado',
                ], 401);
            }

            $passwordOk = false;

            // Normal: contraseña hasheada con bcrypt/argon
            if (!empty($user->password) && Hash::check($data['password'], $user->password)) {
                $passwordOk = true;
            }

            // Soporte temporal si algún usuario viejo quedó en texto plano
            if (!$passwordOk && $data['password'] === $user->password) {
                $passwordOk = true;
            }

            if (!$passwordOk) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Credenciales incorrectas',
                ], 401);
            }

            $tokenPlain = $this->issueToken($user, 'android');

            return response()->json([
                'ok' => true,
                'token' => $tokenPlain,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error interno en login',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $auth = $request->header('Authorization', '');

            if (preg_match('/^Bearer\s+(.*)$/i', $auth, $m)) {
                $hash = hash('sha256', trim($m[1]));
                ApiToken::where('token_hash', $hash)->delete();
            }

            return response()->json([
                'ok' => true,
                'message' => 'Sesión cerrada',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al cerrar sesión',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function me(Request $request)
    {
        try {
            $u = $request->user();

            if (!$u) {
                return response()->json([
                    'ok' => false,
                    'message' => 'No autenticado',
                ], 401);
            }

            return response()->json([
                'ok' => true,
                'user' => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'avatar_path' => $u->avatar_path ?? null,
                ]
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Error al obtener usuario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function issueToken(User $user, string $name): string
    {
        // Opcional: borrar tokens android viejos para no acumular
        ApiToken::where('user_id', $user->id)
            ->where('name', $name)
            ->delete();

        $plain = Str::random(48);

        ApiToken::create([
            'user_id' => $user->id,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'abilities' => json_encode(['*']),
            'last_used_at' => now(),
        ]);

        return $plain;
    }
}