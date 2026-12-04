<?php

namespace App\Services\Ppob;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class DigiflazzPpobProvider implements PpobProvider
{
    public function __construct(
        private readonly string $username,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly bool $testing,
        private readonly int $timeout,
    ) {}

    public function inquiry(string $kodeProduk, string $nomorPelanggan, string $refId, ?string $namaPemohon = null): array
    {
        $data = $this->kirim('inq-pasca', $kodeProduk, $nomorPelanggan, $refId);

        $sellingPrice = (float) ($data['selling_price'] ?? $data['price'] ?? 0);
        $adminProvider = (float) ($data['admin'] ?? 0);
        $pokok = max(0.0, $sellingPrice - $adminProvider);

        if ($sellingPrice <= 0) {
            throw new RuntimeException('Nominal tagihan dari Digiflazz tidak valid.');
        }

        $periode = (string) ($data['desc']['detail'][0]['periode'] ?? now()->format('Ym'));

        return [
            'ref_id' => (string) ($data['ref_id'] ?? $refId),
            'nama_pelanggan' => (string) ($data['customer_name'] ?? 'Pelanggan'),
            'periode' => $periode,
            'nominal_pokok' => $pokok > 0 ? $pokok : $sellingPrice,
            'biaya_admin_provider' => $pokok > 0 ? $adminProvider : 0.0,
            'keterangan' => (string) ($data['message'] ?? 'Tagihan pascabayar Digiflazz'),
        ];
    }

    public function pay(string $kodeProduk, string $nomorPelanggan, string $refId, float $biayaProvider): array
    {
        $data = $this->kirim('pay-pasca', $kodeProduk, $nomorPelanggan, $refId);

        return [
            'ref_id' => (string) ($data['ref_id'] ?? $refId),
            'sn' => (string) ($data['sn'] ?? $data['ref_id'] ?? $refId),
            'status' => 'BERHASIL',
            'pesan' => (string) ($data['message'] ?? 'Pelunasan berhasil melalui Digiflazz.'),
        ];
    }

    private function kirim(string $command, string $kodeProduk, string $nomorPelanggan, string $refId): array
    {
        if ($this->username === '' || $this->apiKey === '') {
            throw new RuntimeException('Kredensial Digiflazz belum dikonfigurasi pada environment.');
        }

        $payload = [
            'commands' => $command,
            'username' => $this->username,
            'buyer_sku_code' => trim($kodeProduk),
            'customer_no' => trim($nomorPelanggan),
            'ref_id' => $refId,
            'sign' => md5($this->username.$this->apiKey.$refId),
            'testing' => $this->testing,
        ];

        $response = Http::timeout($this->timeout)
            ->acceptJson()
            ->post(rtrim($this->baseUrl, '/').'/transaction', $payload);

        $data = $response->json('data');
        if (! $response->successful() || ! is_array($data)) {
            throw new RuntimeException('Gagal terhubung ke layanan Digiflazz.');
        }

        $status = strtolower((string) ($data['status'] ?? ''));
        if ($status !== 'sukses') {
            $pesan = (string) ($data['message'] ?? 'Permintaan ditolak oleh provider.');
            throw new RuntimeException('Provider mengembalikan status gagal: '.$pesan);
        }

        return $data;
    }
}
