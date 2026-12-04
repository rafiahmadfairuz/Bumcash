<?php

namespace App\Http\Controllers;

use App\Models\LanggananLayanan;
use App\Models\Layanan;
use App\Models\PermintaanTagihanVariabel;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Services\LayananTransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembayaranWargaController extends Controller
{
    public function index(): View
    {
        $warga = $this->wargaAktif();
        $tagihanAktif = Tagihan::with(['layanan.unitUsaha'])
            ->where('user_id', $warga->id)
            ->whereIn('status', ['BELUM_DIBAYAR', 'MENUNGGU_KONFIRMASI'])
            ->orderBy('jatuh_tempo')
            ->get();

        $langgananAktif = LanggananLayanan::with(['layanan.unitUsaha'])
            ->where('user_id', $warga->id)
            ->where('status', LanggananLayanan::STATUS_AKTIF)
            ->get()
            ->keyBy('layanan_id');

        $layanan = Layanan::with('unitUsaha')
            ->where('status_aktif', true)
            ->where('tampil_di_katalog', true)
            ->whereHas('unitUsaha', fn ($query) => $query->where('status_aktif', true))
            ->orderBy('nama_layanan')
            ->get();

        $permintaanVariabel = PermintaanTagihanVariabel::with(['layanan.unitUsaha', 'tagihan'])
            ->where('user_id', $warga->id)
            ->latest()
            ->take(10)
            ->get();

        $transaksiTerbaru = TransaksiPembayaran::with(['tagihan.layanan.unitUsaha'])
            ->where('user_id', $warga->id)
            ->latest('waktu_bayar')
            ->take(5)
            ->get();

        $totalLunas = TransaksiPembayaran::where('user_id', $warga->id)
            ->where('status', 'SELESAI')
            ->sum('nominal_dibayar');

        return view('warga.tagihan', [
            'warga' => $warga,
            'tagihanAktif' => $tagihanAktif,
            'totalPiutang' => $tagihanAktif->sum(fn (Tagihan $tagihan) => (float) $tagihan->nominal),
            'totalLunas' => (float) $totalLunas,
            'layananAktif' => $langgananAktif->count(),
            'langgananAktif' => $langgananAktif,
            'layanan' => $layanan,
            'permintaanVariabel' => $permintaanVariabel,
            'transaksiTerbaru' => $transaksiTerbaru,
        ]);
    }

    public function pesanKatalog(Request $request, int $layanan, LayananTransaksiService $service): RedirectResponse
    {
        $warga = $this->wargaAktif();

        $item = Layanan::where('status_aktif', true)
            ->where('tampil_di_katalog', true)
            ->whereHas('unitUsaha', fn ($query) => $query->where('status_aktif', true))
            ->findOrFail($layanan);

        if ($item->isSekaliBeli()) {
            $request->validate([
                'setuju_layanan' => ['accepted'],
            ], [
                'setuju_layanan.accepted' => 'Silakan centang persetujuan harga sekali beli sebelum memesan layanan.',
            ]);

            $tagihan = $service->pesanSekaliBeli($warga, $item->id);

            return redirect()
                ->route('warga.tagihan.detail', $tagihan)
                ->with('success', 'Pesanan sekali beli berhasil dibuat. Setelah pembayaran diverifikasi Pengelola, transaksi selesai dan tidak dibebankan ulang tiap bulan.');
        }

        if ($item->isTagihanVariabel()) {
            $data = $request->validate([
                'nomor_objek' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[A-Za-z0-9\s\-\.\/]+$/'],
                'setuju_layanan' => ['accepted'],
            ], [
                'nomor_objek.required' => 'Masukkan ID Pelanggan / Nomor Meter / NOP terlebih dahulu.',
                'nomor_objek.regex' => 'ID Pelanggan hanya boleh memuat huruf, angka, spasi, tanda hubung, titik, atau garis miring.',
                'setuju_layanan.accepted' => 'Silakan centang persetujuan pengajuan pengecekan tagihan terlebih dahulu.',
            ]);

            $permintaan = $service->ajukanTagihanVariabel($warga, $item->id, $data['nomor_objek']);

            if ($permintaan->isOtomatis() && $permintaan->tagihan) {
                return redirect()
                    ->route('warga.tagihan.detail', $permintaan->tagihan)
                    ->with('success', 'Tagihan berhasil dimuat.');
            }

            return redirect()
                ->route('warga.dashboard')
                ->with('success', 'Pengajuan pengecekan tagihan terkirim ('.$permintaan->kode_permintaan.'). Pengelola akan memeriksa nominal aktual melalui kanal provider resmi sebelum tagihan diterbitkan.');
        }

        $sudahBerlangganan = LanggananLayanan::where('user_id', $warga->id)
            ->where('layanan_id', $item->id)
            ->where('status', LanggananLayanan::STATUS_AKTIF)
            ->exists();

        if (! $sudahBerlangganan) {
            $request->validate([
                'setuju_langganan' => ['accepted'],
            ], [
                'setuju_langganan.accepted' => 'Anda harus menyetujui langganan bulanan dan tarif yang tertera terlebih dahulu.',
            ]);
        }

        $hasil = $service->setujuiAtauTerbitkanBulanan($warga, $item->id, ! $sudahBerlangganan);
        $pesan = $hasil['langganan_baru']
            ? 'Persetujuan langganan bulanan tercatat dan tagihan periode ini siap dibayar.'
            : ($hasil['baru_dibuat']
                ? 'Tagihan langganan untuk periode bulan ini berhasil diterbitkan.'
                : 'Tagihan periode bulan ini sudah tersedia. Menampilkan rincian tagihan Anda.');

        return redirect()
            ->route('warga.tagihan.detail', $hasil['tagihan'])
            ->with('success', $pesan);
    }

    public function hentikanLangganan(int $langganan, LayananTransaksiService $service): RedirectResponse
    {
        $warga = $this->wargaAktif();
        $service->hentikanLangganan($warga, $langganan);

        return redirect()
            ->route('warga.dashboard')
            ->with('success', 'Langganan berkala telah dihentikan. Tagihan baru tidak akan diterbitkan pada periode berikutnya.');
    }

    public function batalkanPermintaanVariabel(int $permintaan, LayananTransaksiService $service): RedirectResponse
    {
        $warga = $this->wargaAktif();
        $service->batalkanPermintaanVariabel($warga, $permintaan);

        return redirect()
            ->route('warga.dashboard')
            ->with('success', 'Pengajuan pengecekan tagihan variabel telah dibatalkan.');
    }

    public function detail(int $tagihan): View
    {
        $warga = $this->wargaAktif();
        $tagihan = Tagihan::with(['layanan.unitUsaha', 'transaksiPembayaran', 'permintaanVariabel'])
            ->where('user_id', $warga->id)
            ->findOrFail($tagihan);

        return view('warga.detail-tagihan', compact('warga', 'tagihan'));
    }

    public function ajukanPembayaran(Request $request, int $tagihan): RedirectResponse
    {
        $warga = $this->wargaAktif();
        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:TUNAI_LOKET,TRANSFER_BANK_DESA'],
            'konfirmasi_tagihan' => ['accepted'],
        ], [
            'konfirmasi_tagihan.accepted' => 'Silakan centang konfirmasi bahwa rincian dan nominal tagihan sudah sesuai.',
        ]);

        $transaksi = DB::transaction(function () use ($warga, $tagihan, $data) {
            $tagihan = Tagihan::with('layanan')
                ->where('user_id', $warga->id)
                ->lockForUpdate()
                ->findOrFail($tagihan);

            if ($tagihan->status !== 'BELUM_DIBAYAR') {
                throw ValidationException::withMessages([
                    'tagihan' => 'Tagihan ini sudah memiliki pengajuan pembayaran atau telah lunas.',
                ]);
            }

            if ((float) $tagihan->nominal <= 0) {
                throw ValidationException::withMessages([
                    'tagihan' => 'Nominal tagihan tidak valid untuk dibayarkan.',
                ]);
            }

            $transaksiAktif = TransaksiPembayaran::where('tagihan_id', $tagihan->id)
                ->whereIn('status', ['MENUNGGU_KONFIRMASI', 'SELESAI'])
                ->lockForUpdate()
                ->exists();

            if ($transaksiAktif) {
                throw ValidationException::withMessages([
                    'tagihan' => 'Tagihan ini sudah memiliki transaksi aktif atau lunas.',
                ]);
            }

            do {
                $kodeTransaksi = 'TRX-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6));
            } while (TransaksiPembayaran::where('kode_transaksi', $kodeTransaksi)->exists());

            $transaksi = TransaksiPembayaran::create([
                'kode_transaksi' => $kodeTransaksi,
                'tagihan_id' => $tagihan->id,
                'user_id' => $warga->id,
                'nominal_dibayar' => $tagihan->nominal,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'status' => 'MENUNGGU_KONFIRMASI',
                'waktu_bayar' => now(),
            ]);

            $tagihan->update([
                'status' => 'MENUNGGU_KONFIRMASI',
                'disetujui_warga_pada' => $tagihan->disetujui_warga_pada ?? now(),
            ]);

            return $transaksi;
        });

        return redirect()
            ->route('warga.riwayat')
            ->with('success', 'Konfirmasi pembayaran telah dikirim. Tagihan menunggu verifikasi Pengelola BUMDes. Nomor transaksi: '.$transaksi->kode_transaksi);
    }

    public function riwayat(): View
    {
        $warga = $this->wargaAktif();
        $transaksi = TransaksiPembayaran::with(['tagihan.layanan.unitUsaha'])
            ->where('user_id', $warga->id)
            ->latest('waktu_bayar')
            ->paginate(10);

        return view('warga.riwayat', compact('warga', 'transaksi'));
    }

    public function struk(int $transaksi): View
    {
        $warga = $this->wargaAktif();
        $transaksi = TransaksiPembayaran::with(['warga', 'tagihan.layanan.unitUsaha', 'tagihan.permintaanVariabel'])
            ->where('user_id', $warga->id)
            ->findOrFail($transaksi);

        abort_unless($transaksi->status === 'SELESAI', 404);

        return view('warga.struk', compact('warga', 'transaksi'));
    }

    private function wargaAktif()
    {
        abort_unless(Auth::check() && Auth::user()->role === 'WARGA', 403, 'Halaman ini hanya tersedia untuk akun Warga.');

        return Auth::user();
    }
}
