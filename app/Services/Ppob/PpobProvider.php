<?php

namespace App\Services\Ppob;

interface PpobProvider
{
    /**
     * @return array{
     *   ref_id: string,
     *   nama_pelanggan: string,
     *   periode: string,
     *   nominal_pokok: float,
     *   biaya_admin_provider: float,
     *   keterangan: string
     * }
     */
    public function inquiry(string $kodeProduk, string $nomorPelanggan, string $refId, ?string $namaPemohon = null): array;

    /**
     * @return array{
     *   ref_id: string,
     *   sn: string,
     *   status: string,
     *   pesan: string
     * }
     */
    public function pay(string $kodeProduk, string $nomorPelanggan, string $refId, float $biayaProvider): array;
}
