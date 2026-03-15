<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
        ]);

        $plainPassword = Str::random(12);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($plainPassword),
            'must_change_password' => true,
        ]);

        try {
            Mail::raw(
                "Hola {$user->name}!\n\nTu cuenta fue creada.\nContraseña temporal: {$plainPassword}\n\nInicia sesión y cámbiala en tu perfil.",
                function ($message) use ($user) {
                    $message->to($user->email)->subject('Tu acceso a Chat app');
                }
            );
        } catch (\Throwable $e) {
            Log::error('MAIL ERROR (register): ' . $e->getMessage());
        }

        Auth::login($user);

        return redirect()
            ->route('profile')
            ->with('ok', 'Cuenta creada. Revisa tu correo para la contraseña temporal (si no llega, usa "Olvidé contraseña").');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('chat.index'));
        }

        return back()->withErrors(['email' => 'Credenciales incorrectas'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function resetForm(string $token)
    {
        return view('auth.reset', ['token' => $token]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                ])->save();

                event(new PasswordReset($user));
                Auth::login($user);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('chat.index')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

    public function profile(Request $request)
    {
        return view('auth.profile', ['user' => $request->user()]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'max:5120'],
        ]);

        $user = $request->user();

        $avatarsDir = public_path('storage/avatars');
        if (!is_dir($avatarsDir)) {
            @mkdir($avatarsDir, 0755, true);
        }

        if ($user->avatar_path) {
            $old = public_path('storage/' . ltrim($user->avatar_path, '/'));
            if (is_file($old)) @unlink($old);
        }

        $file = $request->file('avatar');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'avatar_' . $user->id . '_' . time() . '.' . $ext;

        $file->move($avatarsDir, $filename);

        $user->avatar_path = 'avatars/' . $filename;
        $user->save();

        return back()->with('ok', 'Foto actualizada');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($request->current_password, $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Contraseña actual incorrecta']);
        }

        $request->user()->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        return back()->with('ok', 'Contraseña actualizada');
    }
}
