<?php

namespace App\Services;

use App\Models\LanggananLayanan;
use App\Models\Layanan;
use App\Models\PermintaanTagihanVariabel;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\Ppob\PpobManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LayananTransaksiService
{
    public function __construct(
        private readonly PpobManager $ppob,
    ) {}
    public function pesanSekaliBeli(User $warga, int $layananId): Tagihan
    {
        return DB::transaction(function () use ($warga, $layananId): Tagihan {
            $layanan = Layanan::with('unitUsaha')
                ->where('status_aktif', true)
                ->where('tampil_di_katalog', true)
                ->whereHas('unitUsaha', fn ($query) => $query->where('status_aktif', true))
                ->lockForUpdate()
                ->findOrFail($layananId);

            if (! $layanan->isSekaliBeli()) {
                throw ValidationException::withMessages([
                    'layanan' => 'Layanan ini bukan produk atau jasa sekali beli.',
                ]);
            }

            if ((float) $layanan->tarif_dasar <= 0) {
                throw ValidationException::withMessages([
                    'layanan' => 'Tarif layanan sekali beli belum ditetapkan dengan benar.',
                ]);
            }

            return Tagihan::create([
                'kode_tagihan' => $this->kodeTagihanUnik('ORD'),
                'user_id' => $warga->id,
                'layanan_id' => $layanan->id,
                'langganan_layanan_id' => null,
                'jenis_tagihan' => Layanan::JENIS_SEKALI_BELI,
                'nama_layanan_snapshot' => $layanan->nama_layanan,
                'periode_bulan' => null,
                'periode_tahun' => null,
                'periode_kunci' => null,
                'rincian_pemakaian' => 'Pesanan sekali beli · '.$layanan->nama_layanan,
                'nominal' => $layanan->tarif_dasar,
                'jatuh_tempo' => now()->addDays(3)->toDateString(),
                'status' => 'BELUM_DIBAYAR',
                'disetujui_warga_pada' => now(),
            ]);
        });
    }

    /**
     * @return array{tagihan: Tagihan, baru_dibuat: bool, langganan_baru: bool}
     */
    public function setujuiAtauTerbitkanBulanan(User $warga, int $layananId, bool $setujuLangganan): array
    {
        $bulan = now()->month;
        $tahun = now()->year;

        try {
            return DB::transaction(function () use ($warga, $layananId, $setujuLangganan, $bulan, $tahun): array {
                $layanan = Layanan::with('unitUsaha')
                    ->where('status_aktif', true)
                    ->where('tampil_di_katalog', true)
                    ->whereHas('unitUsaha', fn ($query) => $query->where('status_aktif', true))
                    ->lockForUpdate()
                    ->findOrFail($layananId);

                if (! $layanan->isBulanan()) {
                    throw ValidationException::withMessages([
                        'layanan' => 'Layanan ini bukan layanan berkala atau bulanan.',
                    ]);
                }

                if ((float) $layanan->tarif_dasar <= 0) {
                    throw ValidationException::withMessages([
                        'layanan' => 'Tarif layanan bulanan belum ditetapkan dengan benar.',
                    ]);
                }

                $langganan = LanggananLayanan::where('user_id', $warga->id)
                    ->where('layanan_id', $layanan->id)
                    ->where('status', LanggananLayanan::STATUS_AKTIF)
                    ->lockForUpdate()
                    ->first();

                $langgananBaru = false;
                if (! $langganan) {
                    if (! $setujuLangganan) {
                        throw ValidationException::withMessages([
                            'setuju_langganan' => 'Anda harus menyetujui ketentuan langganan berkala dan tarif sebelum tagihan diterbitkan.',
                        ]);
                    }

                    $langganan = LanggananLayanan::create([
                        'user_id' => $warga->id,
                        'layanan_id' => $layanan->id,
                        'status' => LanggananLayanan::STATUS_AKTIF,
                        'tarif_disetujui' => $layanan->tarif_dasar,
                        'satuan_disetujui' => $layanan->satuan ?: 'Bulan',
                        'disetujui_pada' => now(),
                        'catatan_persetujuan' => 'Disetujui warga melalui katalog layanan BUMDes.',
                    ]);
                    $langgananBaru = true;
                }

                $periodeKunci = $this->kunciPeriode($warga->id, $layanan->id, $tahun, $bulan);
                $tagihanAda = Tagihan::where('periode_kunci', $periodeKunci)
                    ->lockForUpdate()
                    ->first();

                if ($tagihanAda) {
                    return [
                        'tagihan' => $tagihanAda,
                        'baru_dibuat' => false,
                        'langganan_baru' => $langgananBaru,
                    ];
                }

                $tagihan = Tagihan::create([
                    'kode_tagihan' => $this->kodeTagihanUnik('TGH'),
                    'user_id' => $warga->id,
                    'layanan_id' => $layanan->id,
                    'langganan_layanan_id' => $langganan->id,
                    'jenis_tagihan' => Layanan::JENIS_BULANAN,
                    'nama_layanan_snapshot' => $layanan->nama_layanan,
                    'periode_bulan' => $bulan,
                    'periode_tahun' => $tahun,
                    'periode_kunci' => $periodeKunci,
                    'rincian_pemakaian' => sprintf('Langganan %s · periode %02d/%04d', $layanan->nama_layanan, $bulan, $tahun),
                    'nominal' => $langganan->tarif_disetujui,
                    'jatuh_tempo' => now()->day(min(20, now()->daysInMonth))->toDateString(),
                    'status' => 'BELUM_DIBAYAR',
                    'disetujui_warga_pada' => $langganan->disetujui_pada,
                ]);

                return [
                    'tagihan' => $tagihan,
                    'baru_dibuat' => true,
                    'langganan_baru' => $langgananBaru,
                ];
            });
        } catch (QueryException $exception) {
            $periodeKunci = $this->kunciPeriode($warga->id, $layananId, $tahun, $bulan);
            $tagihanAda = Tagihan::where('periode_kunci', $periodeKunci)->first();
            if ($tagihanAda) {
                return [
                    'tagihan' => $tagihanAda,
                    'baru_dibuat' => false,
                    'langganan_baru' => false,
                ];
            }

            throw $exception;
        }
    }

    public function hentikanLangganan(User $warga, int $langgananId): LanggananLayanan
    {
        return DB::transaction(function () use ($warga, $langgananId): LanggananLayanan {
            $langganan = LanggananLayanan::where('user_id', $warga->id)
                ->lockForUpdate()
                ->findOrFail($langgananId);

            if ($langganan->status !== LanggananLayanan::STATUS_AKTIF) {
                throw ValidationException::withMessages([
                    'langganan' => 'Langganan ini sudah berstatus berhenti.',
                ]);
            }

            $langganan->update([
                'status' => LanggananLayanan::STATUS_BERHENTI,
                'dihentikan_pada' => now(),
            ]);

            return $langganan->fresh();
        });
    }

    public function ajukanTagihanVariabel(User $warga, int $layananId, string $nomorObjek): PermintaanTagihanVariabel
    {
        $nomorBersih = trim($nomorObjek);

        $layanan = Layanan::with('unitUsaha')
            ->where('status_aktif', true)
            ->where('tampil_di_katalog', true)
            ->whereHas('unitUsaha', fn ($query) => $query->where('status_aktif', true))
            ->findOrFail($layananId);

        if (! $layanan->isTagihanVariabel()) {
            throw ValidationException::withMessages([
                'layanan' => 'Layanan ini bukan tagihan variabel pihak lain.',
            ]);
        }

        if ($layanan->mendukungPpobOtomatis()) {
            return $this->ajukanTagihanVariabelOtomatis($warga, $layanan, $nomorBersih);
        }

        return DB::transaction(function () use ($warga, $layananId, $nomorBersih): PermintaanTagihanVariabel {
            $layanan = Layanan::with('unitUsaha')
                ->where('status_aktif', true)
                ->where('tampil_di_katalog', true)
                ->whereHas('unitUsaha', fn ($query) => $query->where('status_aktif', true))
                ->lockForUpdate()
                ->findOrFail($layananId);

            $duplikat = PermintaanTagihanVariabel::where('user_id', $warga->id)
                ->where('layanan_id', $layanan->id)
                ->where('nomor_objek', $nomorBersih)
                ->where('status', PermintaanTagihanVariabel::STATUS_MENUNGGU)
                ->lockForUpdate()
                ->exists();

            if ($duplikat) {
                throw ValidationException::withMessages([
                    'nomor_objek' => 'Permintaan pengecekan untuk ID pelanggan ini masih dalam antrean pengelola.',
                ]);
            }

            return PermintaanTagihanVariabel::create([
                'kode_permintaan' => $this->kodePermintaanUnik(),
                'user_id' => $warga->id,
                'layanan_id' => $layanan->id,
                'nomor_objek' => $nomorBersih,
                'status' => PermintaanTagihanVariabel::STATUS_MENUNGGU,
                'mode_proses' => PermintaanTagihanVariabel::MODE_MANUAL,
                'disetujui_warga_pada' => now(),
            ]);
        });
    }

    private function ajukanTagihanVariabelOtomatis(User $warga, Layanan $layanan, string $nomorBersih): PermintaanTagihanVariabel
    {
        $tagihanAktifAda = PermintaanTagihanVariabel::where('user_id', $warga->id)
            ->where('layanan_id', $layanan->id)
            ->where('nomor_objek', $nomorBersih)
            ->where('status', PermintaanTagihanVariabel::STATUS_DITERBITKAN)
            ->whereHas('tagihan', fn ($query) => $query->whereIn('status', ['BELUM_DIBAYAR', 'MENUNGGU_KONFIRMASI']))
            ->exists();

        if ($tagihanAktifAda) {
            throw ValidationException::withMessages([
                'nomor_objek' => 'Tagihan untuk ID pelanggan ini sudah diterbitkan dan masih menunggu pembayaran atau verifikasi.',
            ]);
        }

        $kodePermintaan = $this->kodePermintaanUnik();

        // Jalankan panggilan provider di luar transaksi DB agar tidak menahan lock.
        try {
            $quote = $this->ppob->driver()->inquiry(
                $layanan->kode_produk_ppob,
                $nomorBersih,
                $kodePermintaan,
                $warga->nama_lengkap
            );
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'nomor_objek' => $exception->getMessage(),
            ]);
        }

        $nominalPokok = round((float) $quote['nominal_pokok'], 2);
        $adminProvider = round(max(0.0, (float) $quote['biaya_admin_provider']), 2);
        $marginBumdes = round($layanan->marginBumdesEfektif(), 2);
        $totalTagihan = round($nominalPokok + $adminProvider + $marginBumdes, 2);

        if ($nominalPokok <= 0 || $totalTagihan <= 0) {
            throw ValidationException::withMessages([
                'nomor_objek' => 'Nominal tagihan dari provider tidak valid.',
            ]);
        }

        return DB::transaction(function () use (
            $warga,
            $layanan,
            $nomorBersih,
            $kodePermintaan,
            $quote,
            $nominalPokok,
            $adminProvider,
            $marginBumdes,
            $totalTagihan
        ): PermintaanTagihanVariabel {
            $rincian = sprintf('ID %s · %s', $nomorBersih, $quote['periode']);

            $tagihan = Tagihan::create([
                'kode_tagihan' => $this->kodeTagihanUnik('VAR'),
                'user_id' => $warga->id,
                'layanan_id' => $layanan->id,
                'langganan_layanan_id' => null,
                'jenis_tagihan' => Layanan::JENIS_TAGIHAN_VARIABEL,
                'nama_layanan_snapshot' => $layanan->nama_layanan,
                'periode_bulan' => null,
                'periode_tahun' => null,
                'periode_kunci' => null,
                'rincian_pemakaian' => Str::limit($rincian, 150, ''),
                'nominal' => $totalTagihan,
                'jatuh_tempo' => now()->addDays(3)->toDateString(),
                'status' => 'BELUM_DIBAYAR',
                'disetujui_warga_pada' => now(),
            ]);

            $permintaan = PermintaanTagihanVariabel::create([
                'kode_permintaan' => $kodePermintaan,
                'user_id' => $warga->id,
                'layanan_id' => $layanan->id,
                'nomor_objek' => $nomorBersih,
                'nama_pelanggan_provider' => Str::limit($quote['nama_pelanggan'], 120, ''),
                'periode_provider' => Str::limit($quote['periode'], 50, ''),
                'status' => PermintaanTagihanVariabel::STATUS_DITERBITKAN,
                'mode_proses' => PermintaanTagihanVariabel::MODE_OTOMATIS,
                'nominal' => $totalTagihan,
                'nominal_pokok' => $nominalPokok,
                'biaya_admin_provider' => $adminProvider,
                'margin_bumdes' => $marginBumdes,
                'referensi_provider' => Str::limit($quote['ref_id'], 100, ''),
                'status_pelunasan_provider' => PermintaanTagihanVariabel::PELUNASAN_BELUM,
                'tagihan_id' => $tagihan->id,
                'catatan' => $quote['keterangan'],
                'disetujui_warga_pada' => now(),
            ]);

            return $permintaan->load('tagihan');
        });
    }

    public function batalkanPermintaanVariabel(User $warga, int $permintaanId): PermintaanTagihanVariabel
    {
        return DB::transaction(function () use ($warga, $permintaanId): PermintaanTagihanVariabel {
            $permintaan = PermintaanTagihanVariabel::where('user_id', $warga->id)
                ->lockForUpdate()
                ->findOrFail($permintaanId);

            if ($permintaan->status !== PermintaanTagihanVariabel::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'permintaan' => 'Permintaan ini sudah diproses dan tidak dapat dibatalkan.',
                ]);
            }

            $permintaan->update([
                'status' => PermintaanTagihanVariabel::STATUS_DIBATALKAN,
                'catatan' => 'Dibatalkan oleh warga sebelum tagihan diterbitkan.',
            ]);

            return $permintaan->fresh();
        });
    }

    public function terbitkanTagihanVariabel(
        int $permintaanId,
        int $pengelolaId,
        float $nominal,
        ?string $referensiProvider,
        ?string $catatan
    ): Tagihan {
        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal tagihan variabel harus lebih besar dari nol.',
            ]);
        }

        return DB::transaction(function () use ($permintaanId, $pengelolaId, $nominal, $referensiProvider, $catatan): Tagihan {
            $permintaan = PermintaanTagihanVariabel::with('layanan.unitUsaha')
                ->lockForUpdate()
                ->findOrFail($permintaanId);

            if ($permintaan->status !== PermintaanTagihanVariabel::STATUS_MENUNGGU || $permintaan->tagihan_id !== null) {
                throw ValidationException::withMessages([
                    'permintaan' => 'Permintaan pengecekan ini sudah diproses sebelumnya.',
                ]);
            }

            $rincian = 'Tagihan terverifikasi · ID '.$permintaan->nomor_objek;
            if (filled($referensiProvider)) {
                $rincian .= ' · Ref '.trim($referensiProvider);
            }

            $tagihan = Tagihan::create([
                'kode_tagihan' => $this->kodeTagihanUnik('VAR'),
                'user_id' => $permintaan->user_id,
                'layanan_id' => $permintaan->layanan_id,
                'langganan_layanan_id' => null,
                'jenis_tagihan' => Layanan::JENIS_TAGIHAN_VARIABEL,
                'nama_layanan_snapshot' => $permintaan->layanan->nama_layanan,
                'periode_bulan' => null,
                'periode_tahun' => null,
                'periode_kunci' => null,
                'rincian_pemakaian' => Str::limit($rincian, 150, ''),
                'nominal' => $nominal,
                'jatuh_tempo' => now()->addDays(7)->toDateString(),
                'status' => 'BELUM_DIBAYAR',
                'disetujui_warga_pada' => $permintaan->disetujui_warga_pada,
            ]);

            $permintaan->update([
                'status' => PermintaanTagihanVariabel::STATUS_DITERBITKAN,
                'nominal' => $nominal,
                'referensi_provider' => filled($referensiProvider) ? trim($referensiProvider) : null,
                'tagihan_id' => $tagihan->id,
                'diproses_oleh' => $pengelolaId,
                'catatan' => filled($catatan) ? trim($catatan) : null,
            ]);

            return $tagihan;
        });
    }

    public function tolakPermintaanVariabel(int $permintaanId, int $pengelolaId, string $catatan): PermintaanTagihanVariabel
    {
        return DB::transaction(function () use ($permintaanId, $pengelolaId, $catatan): PermintaanTagihanVariabel {
            $permintaan = PermintaanTagihanVariabel::lockForUpdate()->findOrFail($permintaanId);

            if ($permintaan->status !== PermintaanTagihanVariabel::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'permintaan' => 'Permintaan pengecekan ini sudah diproses sebelumnya.',
                ]);
            }

            $permintaan->update([
                'status' => PermintaanTagihanVariabel::STATUS_DITOLAK,
                'diproses_oleh' => $pengelolaId,
                'catatan' => trim($catatan),
            ]);

            return $permintaan->fresh();
        });
    }

    public function kunciPeriode(int $userId, int $layananId, int $tahun, int $bulan): string
    {
        return sprintf('%d:%d:%04d-%02d', $userId, $layananId, $tahun, $bulan);
    }

    private function kodeTagihanUnik(string $prefix): string
    {
        do {
            $kode = $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));
        } while (Tagihan::where('kode_tagihan', $kode)->exists());

        return $kode;
    }

    private function kodePermintaanUnik(): string
    {
        do {
            $kode = 'REQ-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));
        } while (PermintaanTagihanVariabel::where('kode_permintaan', $kode)->exists());

        return $kode;
    }
}
