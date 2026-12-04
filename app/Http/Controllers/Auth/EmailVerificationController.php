<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): RedirectResponse|\Illuminate\View\View
    {
        $user = $request->user();

        return $user->hasVerifiedEmail()
            ? redirect()->route($this->dashboardRouteFor($user))
            : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();
        $request->session()->regenerate();

        return redirect()
            ->route($this->dashboardRouteFor($request->user()))
            ->with('status', 'Alamat email berhasil diverifikasi.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($this->dashboardRouteFor($user));
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi telah dikirim.');
    }

    private function dashboardRouteFor(User $user): string
    {
        return $user->role === 'WARGA' ? 'warga.dashboard' : 'pengelola.dashboard';
    }
}
