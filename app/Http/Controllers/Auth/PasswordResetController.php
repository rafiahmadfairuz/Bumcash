<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\StrongPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);
        $status = Password::sendResetLink(['email' => $data['email']]);

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Permintaan atur ulang kata sandi terlalu sering. Silakan tunggu beberapa saat sebelum mencoba lagi.']);
        }

        return back()->with('status', 'Jika alamat email terdaftar pada Bumcash, tautan atur ulang kata sandi telah dikirimkan.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['request' => $request, 'token' => $token]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        $status = Password::reset($data, function ($user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.')
            : back()->withErrors(['email' => 'Tautan atur ulang kata sandi tidak valid atau telah kedaluwarsa.']);
    }
}
