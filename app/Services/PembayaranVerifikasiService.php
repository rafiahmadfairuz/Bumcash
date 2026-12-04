<?php

namespace App\Services;

use App\Models\ArusKas;
use App\Models\PermintaanTagihanVariabel;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Services\Ppob\PpobManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PembayaranVerifikasiService
{
    public function __construct(
        private readonly PpobManager $ppob,
    ) {}

    public function konfirmasiLunas(int $transaksiId, int $pengelolaId): TransaksiPembayaran
    {
        $konteksPpob = $this->siapkanKonteksPpob($transaksiId);
        $hasilPay = null;

        if ($konteksPpob !== null) {
            // Eksekusi pelunasan provider di luar transaksi DB; ref_id tetap sama untuk idempotensi.
            try {
                $hasilPay = $this->ppob->driver()->pay(
                    $konteksPpob['kode_produk'],
                    $konteksPpob['nomor_objek'],
                    $konteksPpob['ref_id'],
                    $konteksPpob['biaya_setor']
                );
            } catch (Throwable $exception) {
                PermintaanTagihanVariabel::where('id', $konteksPpob['permintaan_id'])->update([
                    'status_pelunasan_provider' => PermintaanTagihanVariabel::PELUNASAN_GAGAL,
                    'catatan' => Str::limit('Pelunasan provider gagal: '.$exception->getMessage(), 1000, ''),
                ]);

                throw ValidationException::withMessages([
                    'transaksi' => 'Pelunasan otomatis ke provider gagal: '.$exception->getMessage(),
                ]);
            }
        }

        return DB::transaction(function () use ($transaksiId, $pengelolaId, $konteksPpob, $hasilPay) {
            $transaksi = TransaksiPembayaran::lockForUpdate()->findOrFail($transaksiId);
            $tagihan = Tagihan::with(['layanan', 'permintaanVariabel'])->lockForUpdate()->findOrFail($transaksi->tagihan_id);

            $this->pastikanLayakKonfirmasi($transaksi, $tagihan);

            $waktuKonfirmasi = now();
            $catatanKonfirmasi = $hasilPay !== null
                ? 'Dikonfirmasi lunas dan dilunasi otomatis ke provider (SN: '.$hasilPay['sn'].').'
                : 'Dikonfirmasi lunas oleh Pengelola BUMDes.';

            $transaksi->update([
                'status' => 'SELESAI',
                'waktu_konfirmasi' => $waktuKonfirmasi,
                'catatan_pengelola' => Str::limit($catatanKonfirmasi, 255, ''),
            ]);
            $tagihan->update(['status' => 'SELESAI']);

            if ($konteksPpob !== null && $hasilPay !== null && $tagihan->permintaanVariabel) {
                $tagihan->permintaanVariabel->update([
                    'status_pelunasan_provider' => PermintaanTagihanVariabel::PELUNASAN_BERHASIL,
                    'sn_provider' => Str::limit($hasilPay['sn'], 120, ''),
                    'dibayar_provider_pada' => $waktuKonfirmasi,
                    'diproses_oleh' => $pengelolaId,
                    'catatan' => $hasilPay['pesan'],
                ]);
            }

            $keteranganMasuk = 'Pembayaran tagihan '.$tagihan->kode_tagihan.' ('.$tagihan->labelJenis().') telah dikonfirmasi.';
            if ($hasilPay !== null) {
                $keteranganMasuk .= ' SN Provider: '.$hasilPay['sn'];
            }

            ArusKas::create([
                'kode_kas' => $this->kodeKasOtomatis(),
                'unit_usaha_id' => $tagihan->layanan->unit_usaha_id,
                'tanggal_transaksi' => $waktuKonfirmasi->toDateString(),
                'jenis' => 'PEMASUKAN',
                'sumber' => 'OTOMATIS_LAYANAN_WARGA',
                'kategori_akun' => 'Pendapatan Jasa Layanan',
                'keterangan' => $keteranganMasuk,
                'nominal' => $transaksi->nominal_dibayar,
                'transaksi_pembayaran_id' => $transaksi->id,
                'dicatat_oleh' => $pengelolaId,
            ]);

            // Pencatatan bruto: catat pengeluaran setor pokok + admin provider sehingga laba bersih = margin BUMDes.
            if ($konteksPpob !== null && $hasilPay !== null) {
                ArusKas::create([
                    'kode_kas' => $this->kodeKasOtomatis(),
                    'unit_usaha_id' => $tagihan->layanan->unit_usaha_id,
                    'tanggal_transaksi' => $waktuKonfirmasi->toDateString(),
                    'jenis' => 'PENGELUARAN',
                    'sumber' => 'OTOMATIS_LAYANAN_WARGA',
                    'kategori_akun' => 'Beban Setor Tagihan Provider',
                    'keterangan' => sprintf(
                        'Setor pelunasan provider %s (%s · ID %s · TRX %s · SN %s).',
                        $tagihan->namaLayananTampil(),
                        $tagihan->kode_tagihan,
                        $konteksPpob['nomor_objek'],
                        $transaksi->kode_transaksi,
                        $hasilPay['sn']
                    ),
                    'nominal' => $konteksPpob['biaya_setor'],
                    'transaksi_pembayaran_id' => null,
                    'dicatat_oleh' => $pengelolaId,
                ]);
            }

            return $transaksi->fresh(['tagihan']);
        });
    }

    public function tolak(int $transaksiId, string $catatan): TransaksiPembayaran
    {
        return DB::transaction(function () use ($transaksiId, $catatan) {
            $transaksi = TransaksiPembayaran::lockForUpdate()->findOrFail($transaksiId);
            $tagihan = Tagihan::lockForUpdate()->findOrFail($transaksi->tagihan_id);

            if ($transaksi->status !== 'MENUNGGU_KONFIRMASI' || $tagihan->status !== 'MENUNGGU_KONFIRMASI') {
                throw ValidationException::withMessages(['transaksi' => 'Transaksi ini sudah diproses atau status tagihannya berubah.']);
            }

            $transaksi->update([
                'status' => 'DITOLAK',
                'waktu_konfirmasi' => now(),
                'catatan_pengelola' => trim($catatan),
            ]);
            $tagihan->update(['status' => 'BELUM_DIBAYAR']);

            return $transaksi->fresh(['tagihan']);
        });
    }

    /**
     * @return array{permintaan_id: int, kode_produk: string, nomor_objek: string, ref_id: string, biaya_setor: float}|null
     */
    private function siapkanKonteksPpob(int $transaksiId): ?array
    {
        $transaksi = TransaksiPembayaran::findOrFail($transaksiId);
        $tagihan = Tagihan::with(['layanan', 'permintaanVariabel'])->findOrFail($transaksi->tagihan_id);

        $this->pastikanLayakKonfirmasi($transaksi, $tagihan);

        $permintaan = $tagihan->permintaanVariabel;
        if (! $permintaan || ! $permintaan->isOtomatis()) {
            return null;
        }

        if ($permintaan->status_pelunasan_provider === PermintaanTagihanVariabel::PELUNASAN_BERHASIL) {
            return null;
        }

        $kodeProduk = (string) ($tagihan->layanan?->kode_produk_ppob ?? '');
        $biayaSetor = $permintaan->biayaSetorProvider();

        if ($kodeProduk === '' || $biayaSetor <= 0 || $biayaSetor > (float) $transaksi->nominal_dibayar) {
            throw ValidationException::withMessages([
                'transaksi' => 'Rincian tagihan provider tidak lengkap atau biaya setor melebihi nominal bayar.',
            ]);
        }

        return [
            'permintaan_id' => $permintaan->id,
            'kode_produk' => $kodeProduk,
            'nomor_objek' => $permintaan->nomor_objek,
            'ref_id' => $permintaan->kode_permintaan,
            'biaya_setor' => $biayaSetor,
        ];
    }

    private function pastikanLayakKonfirmasi(TransaksiPembayaran $transaksi, Tagihan $tagihan): void
    {
        if ($transaksi->status !== 'MENUNGGU_KONFIRMASI' || $tagihan->status !== 'MENUNGGU_KONFIRMASI') {
            throw ValidationException::withMessages(['transaksi' => 'Transaksi ini sudah diproses atau status tagihannya berubah.']);
        }

        if ((float) $transaksi->nominal_dibayar <= 0 || abs((float) $transaksi->nominal_dibayar - (float) $tagihan->nominal) >= 0.01) {
            throw ValidationException::withMessages(['transaksi' => 'Nominal transaksi tidak sesuai dengan nominal tagihan.']);
        }

        if (ArusKas::where('transaksi_pembayaran_id', $transaksi->id)->exists()) {
            throw ValidationException::withMessages(['transaksi' => 'Pemasukan kas untuk transaksi ini sudah tercatat.']);
        }
    }

    private function kodeKasOtomatis(): string
    {
        do {
            $kode = 'KAS-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));
        } while (ArusKas::where('kode_kas', $kode)->exists());

        return $kode;
    }
}
