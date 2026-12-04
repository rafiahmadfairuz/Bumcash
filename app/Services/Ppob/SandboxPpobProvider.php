<?php

namespace App\Services\Ppob;

use Illuminate\Support\Str;
use RuntimeException;

class SandboxPpobProvider implements PpobProvider
{
    public function inquiry(string $kodeProduk, string $nomorPelanggan, string $refId, ?string $namaPemohon = null): array
    {
        $produk = strtolower(trim($kodeProduk));
        $nomor = trim($nomorPelanggan);

        if ($nomor === '000000' || $nomor === '999999') {
            throw new RuntimeException('ID pelanggan tidak ditemukan pada simulasi provider (sandbox).');
        }

        $seed = abs(crc32($produk.':'.$nomor));
        $nama = filled($namaPemohon)
            ? Str::upper(trim($namaPemohon))
            : 'PELANGGAN '.Str::upper($produk).' #'.substr($nomor, -4);

        [$minPokok, $rentang, $adminProvider, $label] = match (true) {
            str_contains($produk, 'pln') => [85000, 240000, 1500.0, 'PLN Pascabayar'],
            str_contains($produk, 'pdam') => [45000, 120000, 1500.0, 'PDAM'],
            str_contains($produk, 'bpjs') => [70000, 180000, 1500.0, 'BPJS Kesehatan'],
            str_contains($produk, 'pbb') => [60000, 190000, 2000.0, 'PBB'],
            default => [50000, 150000, 1500.0, Str::upper($produk)],
        };

        $pokok = (float) ($minPokok + (($seed % 50) * (int) floor($rentang / 50)));
        $periode = now()->locale('id')->translatedFormat('F Y');

        return [
            'ref_id' => $refId,
            'nama_pelanggan' => $nama,
            'periode' => $periode,
            'nominal_pokok' => $pokok,
            'biaya_admin_provider' => $adminProvider,
            'keterangan' => sprintf('Tagihan %s · %s (Sandbox)', $label, $periode),
        ];
    }

    public function pay(string $kodeProduk, string $nomorPelanggan, string $refId, float $biayaProvider): array
    {
        if (trim($nomorPelanggan) === '888888') {
            throw new RuntimeException('Pelunasan ditolak oleh simulasi provider (saldo atau gangguan sandbox).');
        }

        $sn = 'SN-SBX-'.now()->format('YmdHis').'-'.Str::upper(substr(sha1($refId.'|'.$nomorPelanggan), 0, 8));

        return [
            'ref_id' => $refId,
            'sn' => $sn,
            'status' => 'BERHASIL',
            'pesan' => 'Pelunasan tagihan berhasil pada mode sandbox.',
        ];
    }
}
