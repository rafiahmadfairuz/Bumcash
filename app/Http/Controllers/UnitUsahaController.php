<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\UnitUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UnitUsahaController extends Controller
{
    public function index(): View
    {
        $this->pastikanPengelola();

        $units = UnitUsaha::query()
            ->with(['layanan' => fn ($query) => $query->orderByDesc('status_aktif')->orderBy('nama_layanan')])
            ->withCount(['layanan as layanan_aktif_count' => fn ($query) => $query->where('status_aktif', true)])
            ->withSum(['arusKas as total_pemasukan' => fn ($query) => $query->where('jenis', 'PEMASUKAN')], 'nominal')
            ->withSum(['arusKas as total_pengeluaran' => fn ($query) => $query->where('jenis', 'PENGELUARAN')], 'nominal')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_unit')
            ->get();

        $units->each(function (UnitUsaha $unit): void {
            $unit->laba_bersih = (float) ($unit->total_pemasukan ?? 0) - (float) ($unit->total_pengeluaran ?? 0);
        });

        $tertinggi = $units->where('status_aktif', true)->where('laba_bersih', '>', 0)->sortByDesc('laba_bersih')->first();

        return view('pengelola.unit-usaha.index', [
            'unitUsaha' => $units,
            'totalUnit' => $units->count(),
            'totalLayananAktif' => $units->where('status_aktif', true)->sum('layanan_aktif_count'),
            'unitSurplusTertinggi' => $tertinggi,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanPengelola();

        $data = $this->validasiUnit($request);
        $data['kode_unit'] = $this->kodeUnitTersedia($data['nama_unit']);

        UnitUsaha::create($data);

        return back()->with('success', 'Unit Usaha berhasil ditambahkan.');
    }

    public function update(Request $request, UnitUsaha $unitUsaha): RedirectResponse
    {
        $this->pastikanPengelola();

        $unitUsaha->update($this->validasiUnit($request));

        return back()->with('success', 'Informasi Unit Usaha berhasil diperbarui.');
    }

    public function destroy(UnitUsaha $unitUsaha): RedirectResponse
    {
        $this->pastikanPengelola();

        if ($unitUsaha->layanan()->exists()
            || $unitUsaha->arusKas()->exists()
            || $unitUsaha->asetInventaris()->exists()
            || $unitUsaha->penyertaanModal()->exists()) {
            return back()->withErrors([
                'unitUsaha' => 'Unit ini sudah memiliki layanan atau catatan keuangan/aset. Nonaktifkan unit agar riwayat tetap utuh.',
            ]);
        }

        $unitUsaha->delete();

        return back()->with('success', 'Unit Usaha berhasil dihapus.');
    }

    public function storeLayanan(Request $request, UnitUsaha $unitUsaha): RedirectResponse
    {
        $this->pastikanPengelola();

        if (! $unitUsaha->status_aktif) {
            throw ValidationException::withMessages([
                'layanan' => 'Unit usaha nonaktif tidak dapat menerima layanan baru.',
            ]);
        }

        $unitUsaha->layanan()->create($this->validasiLayanan($request));

        return back()->with('success', 'Layanan dan tarif berhasil ditambahkan pada Unit Usaha.');
    }

    public function updateLayanan(Request $request, UnitUsaha $unitUsaha, int $layanan): RedirectResponse
    {
        $this->pastikanPengelola();

        $item = $unitUsaha->layanan()->findOrFail($layanan);
        $data = $this->validasiLayanan($request, $item);
        $item->update($data);

        return back()->with('success', 'Layanan dan tarif berhasil diperbarui.');
    }

    public function destroyLayanan(UnitUsaha $unitUsaha, int $layanan): RedirectResponse
    {
        $this->pastikanPengelola();

        $item = $unitUsaha->layanan()->findOrFail($layanan);

        if ($item->tagihan()->exists() || $item->langganan()->exists() || $item->permintaanVariabel()->exists()) {
            $item->update([
                'status_aktif' => false,
                'tampil_di_katalog' => false,
            ]);

            return back()->with('success', 'Layanan telah diarsipkan agar riwayat tagihan warga tetap utuh dan tidak lagi tampil di katalog.');
        }

        $item->delete();

        return back()->with('success', 'Layanan berhasil dihapus.');
    }

    private function validasiUnit(Request $request): array
    {
        return $request->validate([
            'nama_unit' => ['required', 'string', 'max:100'],
            'penanggung_jawab' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'status_aktif' => ['required', 'boolean'],
        ]);
    }

    private function validasiLayanan(Request $request, ?Layanan $existing = null): array
    {
        $jenis = $request->input('jenis_layanan', $existing?->jenis_layanan ?? Layanan::JENIS_BULANAN);
        $request->merge([
            'jenis_layanan' => $jenis,
            'tampil_di_katalog' => $request->has('tampil_di_katalog') ? $request->boolean('tampil_di_katalog') : ($existing ? (bool) $existing->tampil_di_katalog : true),
            'status_aktif' => $request->has('status_aktif') ? $request->boolean('status_aktif') : ($existing ? (bool) $existing->status_aktif : true),
        ]);

        $data = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:100'],
            'jenis_layanan' => ['required', Rule::in(Layanan::JENIS_VALID)],
            'kode_produk_ppob' => ['nullable', 'string', 'max:50', 'alpha_dash'],
            'satuan' => [
                Rule::requiredIf($jenis === Layanan::JENIS_BULANAN),
                'nullable',
                'string',
                'max:30',
            ],
            'tarif_dasar' => [
                Rule::requiredIf(in_array($jenis, [Layanan::JENIS_BULANAN, Layanan::JENIS_SEKALI_BELI], true)),
                'nullable',
                'numeric',
                ...(in_array($jenis, [Layanan::JENIS_BULANAN, Layanan::JENIS_SEKALI_BELI], true) ? ['gt:0'] : ['min:0']),
                'max:9999999999.99',
            ],
            'margin_bumdes' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'status_aktif' => ['required', 'boolean'],
            'tampil_di_katalog' => ['required', 'boolean'],
        ]);

        if ($data['jenis_layanan'] === Layanan::JENIS_TAGIHAN_VARIABEL) {
            $data['tarif_dasar'] = 0;
            $data['satuan'] = 'Tagihan';
            $data['kode_produk_ppob'] = filled($data['kode_produk_ppob'] ?? null)
                ? strtolower(trim($data['kode_produk_ppob']))
                : null;
            $data['margin_bumdes'] = isset($data['margin_bumdes']) && $data['margin_bumdes'] !== ''
                ? (float) $data['margin_bumdes']
                : ($existing?->margin_bumdes !== null ? (float) $existing->margin_bumdes : (float) config('ppob.default_margin', 500));
        } elseif ($data['jenis_layanan'] === Layanan::JENIS_SEKALI_BELI) {
            $data['satuan'] = filled($data['satuan'] ?? null) ? $data['satuan'] : 'Sekali';
            $data['kode_produk_ppob'] = null;
            $data['margin_bumdes'] = 0;
        } else {
            $data['kode_produk_ppob'] = null;
            $data['margin_bumdes'] = 0;
        }

        return $data;
    }

    private function kodeUnitTersedia(string $namaUnit): string
    {
        $dasar = Str::upper(Str::slug($namaUnit, '-'));
        $dasar = substr($dasar !== '' ? $dasar : 'UNIT-USAHA', 0, 13);
        $kode = $dasar;
        $akhiran = 1;

        while (UnitUsaha::where('kode_unit', $kode)->exists()) {
            $suffix = '-'.(++$akhiran);
            $kode = substr($dasar, 0, 20 - strlen($suffix)).$suffix;
        }

        return $kode;
    }

    private function pastikanPengelola(): void
    {
        abort_unless(Auth::check() && in_array(Auth::user()->role, ['PENGELOLA', 'ADMIN'], true), 403, 'Halaman ini hanya tersedia untuk Pengelola BUMDes.');
    }
}
