<?php

namespace Tests\Feature;

use App\Models\ArusKas;
use App\Models\Layanan;
use App\Models\PermintaanTagihanVariabel;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Ppob\DigiflazzPpobProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PpobOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_auto_inquiry_auto_pay_jurnal_bruto_dan_margin_dapat_diubah(): void
    {
        $warga = User::where('username', 'budi')->firstOrFail();
        $pengelola = User::where('role', 'PENGELOLA')->firstOrFail();
        $pln = Layanan::where('kode_produk_ppob', 'pln')->firstOrFail();

        $this->assertSame(500.0, (float) $pln->margin_bumdes);

        // Pengelola mengubah margin BUMDes menjadi Rp 750
        $this->actingAs($pengelola)
            ->put(route('pengelola.unit-usaha.layanan.update', [$pln->unit_usaha_id, $pln->id]), [
                'nama_layanan' => $pln->nama_layanan,
                'jenis_layanan' => Layanan::JENIS_TAGIHAN_VARIABEL,
                'kode_produk_ppob' => 'pln',
                'margin_bumdes' => 750,
                'deskripsi' => $pln->deskripsi,
                'tampil_di_katalog' => '1',
                'status_aktif' => '1',
            ])
            ->assertSessionHas('success');

        $this->assertSame(750.0, (float) $pln->fresh()->margin_bumdes);

        // ID pelanggan tidak valid pada sandbox ditolak tanpa membuat tagihan
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $pln), [
                'nomor_objek' => '000000',
                'setuju_layanan' => '1',
            ])
            ->assertSessionHasErrors('nomor_objek');
        $this->assertSame(0, PermintaanTagihanVariabel::count());

        // Auto-inquiry berhasil & langsung terbit tagihan sekali bayar
        $response = $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $pln), [
                'nomor_objek' => '530123456789',
                'setuju_layanan' => '1',
            ]);

        $permintaan = PermintaanTagihanVariabel::with('tagihan')->firstOrFail();
        $tagihan = $permintaan->tagihan;
        $response->assertRedirect(route('warga.tagihan.detail', $tagihan));

        $this->assertSame(PermintaanTagihanVariabel::MODE_OTOMATIS, $permintaan->mode_proses);
        $this->assertSame(PermintaanTagihanVariabel::STATUS_DITERBITKAN, $permintaan->status);
        $this->assertSame(750.0, (float) $permintaan->margin_bumdes);
        $expectedTotal = (float) $permintaan->nominal_pokok + (float) $permintaan->biaya_admin_provider + 750.0;
        $this->assertEqualsWithDelta($expectedTotal, (float) $tagihan->nominal, 0.01);
        $this->assertNull($tagihan->periode_bulan);

        // Detail tagihan menampilkan rincian provider
        $this->actingAs($warga)
            ->get(route('warga.tagihan.detail', $tagihan))
            ->assertOk()
            ->assertSee($permintaan->nama_pelanggan_provider);

        // Warga membayar tagihan
        $this->actingAs($warga)
            ->post(route('warga.tagihan.pembayaran', $tagihan), [
                'metode_pembayaran' => 'TRANSFER_BANK_DESA',
                'konfirmasi_tagihan' => '1',
            ])
            ->assertRedirect(route('warga.riwayat'));

        $transaksi = TransaksiPembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();

        $pemasukanSebelum = (float) ArusKas::where('unit_usaha_id', $pln->unit_usaha_id)->where('jenis', 'PEMASUKAN')->sum('nominal');
        $pengeluaranSebelum = (float) ArusKas::where('unit_usaha_id', $pln->unit_usaha_id)->where('jenis', 'PENGELUARAN')->sum('nominal');

        // Pengelola konfirmasi -> auto-pay sukses & catat jurnal bruto
        $this->actingAs($pengelola)
            ->post(route('pengelola.verifikasi.konfirmasi', $transaksi))
            ->assertSessionHas('success');

        $permintaan->refresh();
        $this->assertSame(PermintaanTagihanVariabel::PELUNASAN_BERHASIL, $permintaan->status_pelunasan_provider);
        $this->assertNotEmpty($permintaan->sn_provider);
        $this->assertSame('SELESAI', $tagihan->fresh()->status);
        $this->assertSame('SELESAI', $transaksi->fresh()->status);

        $pemasukanSesudah = (float) ArusKas::where('unit_usaha_id', $pln->unit_usaha_id)->where('jenis', 'PEMASUKAN')->sum('nominal');
        $pengeluaranSesudah = (float) ArusKas::where('unit_usaha_id', $pln->unit_usaha_id)->where('jenis', 'PENGELUARAN')->sum('nominal');

        $tambahanMasuk = $pemasukanSesudah - $pemasukanSebelum;
        $tambahanKeluar = $pengeluaranSesudah - $pengeluaranSebelum;

        $this->assertEqualsWithDelta((float) $tagihan->nominal, $tambahanMasuk, 0.01);
        $this->assertEqualsWithDelta($permintaan->biayaSetorProvider(), $tambahanKeluar, 0.01);
        $this->assertEqualsWithDelta(750.0, $tambahanMasuk - $tambahanKeluar, 0.01);

        // Kuitansi menampilkan SN provider & tidak membentuk langganan bulanan
        $this->actingAs($warga)
            ->get(route('warga.bukti-pembayaran', $transaksi))
            ->assertOk()
            ->assertSee($permintaan->sn_provider);
        $this->assertDatabaseMissing('langganan_layanan', [
            'user_id' => $warga->id,
            'layanan_id' => $pln->id,
        ]);
    }

    public function test_auto_pay_gagal_tidak_mencatat_arus_kas_dan_menjaga_status_menunggu(): void
    {
        $warga = User::where('username', 'siti')->firstOrFail();
        $pengelola = User::where('role', 'PENGELOLA')->firstOrFail();
        $pln = Layanan::where('kode_produk_ppob', 'pln')->firstOrFail();

        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $pln), [
                'nomor_objek' => '888888',
                'setuju_layanan' => '1',
            ])
            ->assertRedirect();

        $permintaan = PermintaanTagihanVariabel::with('tagihan')->firstOrFail();
        $tagihan = $permintaan->tagihan;

        $this->actingAs($warga)
            ->post(route('warga.tagihan.pembayaran', $tagihan), [
                'metode_pembayaran' => 'TUNAI_LOKET',
                'konfirmasi_tagihan' => '1',
            ])
            ->assertRedirect(route('warga.riwayat'));

        $transaksi = TransaksiPembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();
        $jumlahKasSebelum = ArusKas::count();

        $this->actingAs($pengelola)
            ->post(route('pengelola.verifikasi.konfirmasi', $transaksi))
            ->assertSessionHasErrors('transaksi');

        $this->assertSame(PermintaanTagihanVariabel::PELUNASAN_GAGAL, $permintaan->fresh()->status_pelunasan_provider);
        $this->assertSame('MENUNGGU_KONFIRMASI', $tagihan->fresh()->status);
        $this->assertSame('MENUNGGU_KONFIRMASI', $transaksi->fresh()->status);
        $this->assertSame($jumlahKasSebelum, ArusKas::count());
    }

    public function test_digiflazz_provider_mengirim_signature_dan_memetakan_respons(): void
    {
        Http::fake([
            'https://api.digiflazz.com/v1/transaction' => Http::sequence()
                ->push([
                    'data' => [
                        'ref_id' => 'REQ-TEST-01',
                        'customer_name' => 'BUDI SANTOSO',
                        'selling_price' => 122500,
                        'admin' => 2500,
                        'status' => 'Sukses',
                        'message' => 'Transaksi Sukses',
                        'desc' => ['detail' => [['periode' => '202612']]],
                    ],
                ])
                ->push([
                    'data' => [
                        'ref_id' => 'REQ-TEST-01',
                        'sn' => 'DIGI-SN-998877',
                        'status' => 'Sukses',
                        'message' => 'Transaksi Sukses',
                    ],
                ]),
        ]);

        $provider = new DigiflazzPpobProvider(
            username: 'bumdes_user',
            apiKey: 'secret_key',
            baseUrl: 'https://api.digiflazz.com/v1',
            testing: true,
            timeout: 10,
        );

        $quote = $provider->inquiry('pln', '530123456789', 'REQ-TEST-01');
        $this->assertSame('BUDI SANTOSO', $quote['nama_pelanggan']);
        $this->assertSame(120000.0, $quote['nominal_pokok']);
        $this->assertSame(2500.0, $quote['biaya_admin_provider']);
        $this->assertSame('202612', $quote['periode']);

        $bayar = $provider->pay('pln', '530123456789', 'REQ-TEST-01', 122500.0);
        $this->assertSame('DIGI-SN-998877', $bayar['sn']);
        $this->assertSame('BERHASIL', $bayar['status']);

        Http::assertSent(fn ($request) => $request['commands'] === 'inq-pasca'
            && $request['sign'] === md5('bumdes_usersecret_keyREQ-TEST-01')
            && $request['testing'] === true);
        Http::assertSent(fn ($request) => $request['commands'] === 'pay-pasca'
            && $request['sign'] === md5('bumdes_usersecret_keyREQ-TEST-01'));
    }
}
