<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\StrongPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'nama_lengkap' => trim((string) $request->input('nama_lengkap', '')),
            'username' => mb_strtolower(trim((string) $request->input('username', ''))),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword],
        ]);

        try {
            $user = DB::transaction(function () use ($data): User {
                $user = new User([
                    'kode_pelanggan' => $this->kodePelangganUnik(),
                    'nama_lengkap' => $data['nama_lengkap'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->role = 'WARGA';
                $user->save();

                $user->sendEmailVerificationNotification();

                return $user;
            });
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'Akun belum dapat dibuat karena email verifikasi gagal dikirim. Periksa pengaturan email lalu coba lagi.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')->with('status', 'Akun dibuat. Silakan verifikasi alamat email melalui tautan yang kami kirimkan.');
    }

    private function kodePelangganUnik(): string
    {
        do {
            $kode = 'WRG-'.Str::upper(Str::random(6));
        } while (User::where('kode_pelanggan', $kode)->exists());

        return $kode;
    }
}
