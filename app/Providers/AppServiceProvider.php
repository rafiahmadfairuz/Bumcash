<?php

namespace App\Providers;

use App\Models\PermintaanTagihanVariabel;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by('login-ip:'.$request->ip()));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by('register-ip:'.$request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)->by('password-reset-ip:'.$request->ip()));
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(6)->by('verify:'.($request->user()?->id ?? $request->ip())));

        View::composer('layouts.app', function ($view) {
            $pengelolaAktif = Auth::check() && in_array(Auth::user()->role, ['PENGELOLA', 'ADMIN'], true);

            $pendingPembayaran = $pengelolaAktif
                ? TransaksiPembayaran::where('status', 'MENUNGGU_KONFIRMASI')->count()
                : 0;
            $pendingVariabel = $pengelolaAktif
                ? PermintaanTagihanVariabel::where('status', PermintaanTagihanVariabel::STATUS_MENUNGGU)->count()
                : 0;

            $view->with('sidebarPendingCount', $pendingPembayaran + $pendingVariabel);
            $view->with('sidebarDebtorCount', $pengelolaAktif
                ? Tagihan::whereIn('status', ['BELUM_DIBAYAR', 'MENUNGGU_KONFIRMASI'])->distinct()->count('user_id')
                : 0);
        });
    }
}
