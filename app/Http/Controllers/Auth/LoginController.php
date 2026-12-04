<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'identifier' => trim((string) $request->input('identifier', '')),
        ]);

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $normalized = mb_strtolower($data['identifier']);
        $throttleKey = 'login:'.sha1($normalized.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $detik = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['identifier' => 'Terlalu banyak percobaan masuk. Coba kembali dalam '.$detik.' detik.'])
                ->onlyInput('identifier');
        }

        $user = User::whereRaw('LOWER(username) = ?', [$normalized])
            ->orWhereRaw('LOWER(email) = ?', [$normalized])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withErrors(['identifier' => 'Username atau kata sandi belum sesuai.'])
                ->onlyInput('identifier');
        }

        RateLimiter::clear($throttleKey);

        if ($user->role === 'WARGA' && blank($user->email)) {
            Auth::login($user, (bool) ($data['remember'] ?? false));
            $request->session()->regenerate();

            return redirect()->route('warga.dashboard');
        }

        if ($user->role === 'WARGA' && ! $user->hasVerifiedEmail()) {
            $verifyThrottleKey = 'verify-email-login:'.$user->id;
            $pesan = 'Akun Anda sudah terdaftar tetapi email belum diverifikasi. Periksa kotak masuk atau kirim ulang tautan verifikasi.';

            if (! RateLimiter::tooManyAttempts($verifyThrottleKey, 1)) {
                RateLimiter::hit($verifyThrottleKey, 60);
                $user->sendEmailVerificationNotification();
                $pesan = 'Akun Anda sudah terdaftar tetapi email belum diverifikasi. Tautan verifikasi baru telah dikirim.';
            }

            Auth::login($user, (bool) ($data['remember'] ?? false));
            $request->session()->regenerate();

            return redirect()->route('verification.notice')->with('status', $pesan);
        }

        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return $this->redirectByRole($user);
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return redirect()->route($user->role === 'WARGA' ? 'warga.dashboard' : 'pengelola.dashboard');
    }
}
