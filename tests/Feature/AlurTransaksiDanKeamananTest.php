<?php

namespace Tests\Feature;

use App\Models\ArusKas;
use App\Models\LanggananLayanan;
use App\Models\Layanan;
use App\Models\PenyertaanModal;
use App\Models\PermintaanTagihanVariabel;
use App\Models\Tagihan;
use App\Models\TransaksiPembayaran;
use App\Models\UnitUsaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AlurTransaksiDanKeamananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_alur_sekali_beli_selesai_tanpa_langganan_dan_bisa_dipesan_berulang(): void
    {
        $warga = User::where('username', 'budi')->firstOrFail();
        $pengelola = User::where('role', 'PENGELOLA')->firstOrFail();
        $layananSekali = Layanan::where('jenis_layanan', Layanan::JENIS_SEKALI_BELI)->firstOrFail();

        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $layananSekali), [])
            ->assertSessionHasErrors('setuju_layanan');

        $response1 = $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $layananSekali), ['setuju_layanan' => '1']);
        $tagihan1 = Tagihan::where('user_id', $warga->id)
            ->where('layanan_id', $layananSekali->id)
            ->latest('id')
            ->firstOrFail();
        $response1->assertRedirect(route('warga.tagihan.detail', $tagihan1));

        $this->assertSame(Layanan::JENIS_SEKALI_BELI, $tagihan1->jenis_tagihan);
        $this->assertNull($tagihan1->periode_bulan);
        $this->assertNull($tagihan1->periode_tahun);
        $this->assertNull($tagihan1->periode_kunci);
        $this->assertNotNull($tagihan1->disetujui_warga_pada);
        $this->assertDatabaseMissing('langganan_layanan', [
            'user_id' => $warga->id,
            'layanan_id' => $layananSekali->id,
        ]);

        // Wajib konfirmasi tagihan saat mengajukan pembayaran
        $this->actingAs($warga)
            ->post(route('warga.tagihan.pembayaran', $tagihan1), [
                'metode_pembayaran' => 'TRANSFER_BANK_DESA',
            ])
            ->assertSessionHasErrors('konfirmasi_tagihan');

        $this->actingAs($warga)
            ->post(route('warga.tagihan.pembayaran', $tagihan1), [
                'metode_pembayaran' => 'TRANSFER_BANK_DESA',
                'konfirmasi_tagihan' => '1',
            ])
            ->assertRedirect(route('warga.riwayat'));

        $transaksi = TransaksiPembayaran::where('tagihan_id', $tagihan1->id)->firstOrFail();
        $this->assertSame('MENUNGGU_KONFIRMASI', $transaksi->status);
        $this->assertDatabaseMissing('arus_kas', ['transaksi_pembayaran_id' => $transaksi->id]);

        // Double submit pada tagihan yang sudah menunggu konfirmasi harus ditolak
        $this->actingAs($warga)
            ->post(route('warga.tagihan.pembayaran', $tagihan1), [
                'metode_pembayaran' => 'TUNAI_LOKET',
                'konfirmasi_tagihan' => '1',
            ])
            ->assertSessionHasErrors('tagihan');

        // Pengelola mengonfirmasi lunas secara atomik
        $this->actingAs($pengelola)
            ->post(route('pengelola.verifikasi.konfirmasi', $transaksi))
            ->assertSessionHas('success');

        $this->assertSame('SELESAI', $tagihan1->fresh()->status);
        $this->assertSame('SELESAI', $transaksi->fresh()->status);
        $this->assertSame(1, ArusKas::where('transaksi_pembayaran_id', $transaksi->id)->count());
        $this->assertDatabaseMissing('langganan_layanan', [
            'user_id' => $warga->id,
            'layanan_id' => $layananSekali->id,
        ]);

        // Bukti pembayaran sah dapat dibuka tanpa error periode
        $this->actingAs($warga)->get(route('warga.bukti-pembayaran', $transaksi))->assertOk();

        // Pembelian kedua di bulan yang sama berhasil tanpa konflik unique constraint
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $layananSekali), ['setuju_layanan' => '1'])
            ->assertRedirect();

        $this->assertSame(2, Tagihan::where('user_id', $warga->id)->where('layanan_id', $layananSekali->id)->count());

        // Halaman pengelola & warga tetap merender 200 OK dengan tagihan sekali beli aktif
        $this->actingAs($warga)->get(route('warga.dashboard'))->assertOk();
        $this->actingAs($pengelola)->get(route('pengelola.piutang'))->assertOk();
        $this->actingAs($pengelola)->get(route('pengelola.dashboard'))->assertOk();
    }

    public function test_alur_tagihan_variabel_inquiry_terbit_bayar_dan_tolak(): void
    {
        $warga = User::where('username', 'siti')->firstOrFail();
        $wargaLain = User::where('username', 'joko')->firstOrFail();
        $pengelola = User::where('role', 'PENGELOLA')->firstOrFail();
        $unitPusat = UnitUsaha::where('kode_unit', 'PUSAT')->firstOrFail();

        $layananVar = Layanan::create([
            'unit_usaha_id' => $unitPusat->id,
            'nama_layanan' => 'Cek Manual PBB Desa',
            'jenis_layanan' => Layanan::JENIS_TAGIHAN_VARIABEL,
            'kode_produk_ppob' => null,
            'satuan' => 'Tagihan',
            'tarif_dasar' => 0,
            'margin_bumdes' => 500,
            'deskripsi' => 'Fallback inquiry manual pengelola.',
            'status_aktif' => true,
            'tampil_di_katalog' => true,
        ]);

        // Pengajuan inquiry variabel oleh warga
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $layananVar), [
                'nomor_objek' => '531234567890',
                'setuju_layanan' => '1',
            ])
            ->assertRedirect(route('warga.dashboard'));

        $permintaan = PermintaanTagihanVariabel::where('user_id', $warga->id)->firstOrFail();
        $this->assertSame(PermintaanTagihanVariabel::STATUS_MENUNGGU, $permintaan->status);

        // Duplikat pengajuan aktif untuk ID yang sama ditolak
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $layananVar), [
                'nomor_objek' => '531234567890',
                'setuju_layanan' => '1',
            ])
            ->assertSessionHasErrors('nomor_objek');

        // Warga lain tidak bisa membatalkan permintaan milik Siti (IDOR)
        $this->actingAs($wargaLain)
            ->post(route('warga.variabel.batal', $permintaan))
            ->assertNotFound();

        // Pengelola menerbitkan nominal aktual dari provider
        $this->actingAs($pengelola)
            ->post(route('pengelola.verifikasi.variabel.terbitkan', $permintaan), [
                'nominal' => 185500,
                'referensi_provider' => 'PLN-202612-889',
                'catatan' => 'Tagihan listrik Desember 2026',
            ])
            ->assertSessionHas('success');

        $permintaan->refresh();
        $this->assertSame(PermintaanTagihanVariabel::STATUS_DITERBITKAN, $permintaan->status);
        $tagihan = Tagihan::findOrFail($permintaan->tagihan_id);
        $this->assertSame(Layanan::JENIS_TAGIHAN_VARIABEL, $tagihan->jenis_tagihan);
        $this->assertSame(185500.0, (float) $tagihan->nominal);
        $this->assertNull($tagihan->periode_bulan);

        // Warga bayar & pengelola konfirmasi -> selesai & masuk kas, tidak jadi langganan
        $this->actingAs($warga)
            ->post(route('warga.tagihan.pembayaran', $tagihan), [
                'metode_pembayaran' => 'TUNAI_LOKET',
                'konfirmasi_tagihan' => '1',
            ])
            ->assertRedirect(route('warga.riwayat'));

        $trx = TransaksiPembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();
        $this->actingAs($pengelola)
            ->post(route('pengelola.verifikasi.konfirmasi', $trx))
            ->assertSessionHas('success');

        $this->assertSame('SELESAI', $tagihan->fresh()->status);
        $this->assertDatabaseHas('arus_kas', [
            'transaksi_pembayaran_id' => $trx->id,
            'nominal' => 185500,
        ]);
        $this->assertDatabaseMissing('langganan_layanan', [
            'user_id' => $warga->id,
            'layanan_id' => $layananVar->id,
        ]);
    }

    public function test_alur_langganan_bulanan_wajib_persetujuan_idempotent_dan_bisa_dihentikan(): void
    {
        $warga = User::where('username', 'budi')->firstOrFail();
        $wargaLain = User::where('username', 'siti')->firstOrFail();
        $sampah = Layanan::where('nama_layanan', 'Retribusi Sampah Rumah Tangga')->firstOrFail();

        // Tanpa persetujuan langganan ditolak
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $sampah), [])
            ->assertSessionHasErrors('setuju_langganan');

        // Dengan persetujuan langganan -> langganan aktif & tagihan periode ini terbit
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $sampah), ['setuju_langganan' => '1'])
            ->assertRedirect();

        $langganan = LanggananLayanan::where('user_id', $warga->id)
            ->where('layanan_id', $sampah->id)
            ->where('status', LanggananLayanan::STATUS_AKTIF)
            ->firstOrFail();

        // Memanggil lagi di bulan yang sama bersifat idempotent (tetap 1 tagihan untuk periode berjalan)
        $this->actingAs($warga)
            ->post(route('warga.katalog.pesan', $sampah), [])
            ->assertRedirect();

        $jumlahPeriodeIni = Tagihan::where('user_id', $warga->id)
            ->where('layanan_id', $sampah->id)
            ->where('periode_bulan', now()->month)
            ->where('periode_tahun', now()->year)
            ->count();
        $this->assertSame(1, $jumlahPeriodeIni);

        // Warga lain tidak dapat menghentikan langganan milik Budi
        $this->actingAs($wargaLain)
            ->post(route('warga.langganan.berhenti', $langganan))
            ->assertNotFound();

        // Budi menghentikan langganan -> status BERHENTI & riwayat tagihan tetap utuh
        $this->actingAs($warga)
            ->post(route('warga.langganan.berhenti', $langganan))
            ->assertRedirect(route('warga.dashboard'));

        $this->assertSame(LanggananLayanan::STATUS_BERHENTI, $langganan->fresh()->status);
        $this->assertNotNull($langganan->fresh()->dihentikan_pada);
        $this->assertSame(1, Tagihan::where('user_id', $warga->id)->where('layanan_id', $sampah->id)->count());
    }

    public function test_keamanan_brute_force_enumerasi_mass_assignment_headers_dan_alokasi_modal(): void
    {
        Notification::fake();

        // 1. Security headers terpasang
        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // 2. Role tidak dapat di-mass-assign
        $userBaru = new User([
            'nama_lengkap' => 'Uji Mass Assignment',
            'username' => 'uji_mass',
            'role' => 'ADMIN',
        ]);
        $this->assertNull($userBaru->role);

        // 3. Brute force login dibatasi setelah 5 percobaan gagal
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'identifier' => 'pengelola',
                'password' => 'SalahPassword123!',
            ])->assertSessionHasErrors('identifier');
        }
        $this->post(route('login.store'), [
            'identifier' => 'pengelola',
            'password' => 'SalahPassword123!',
        ])->assertSessionHasErrors('identifier');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('identifier')
        );

        // 4. Lupa kata sandi mengembalikan pesan netral (anti email enumeration)
        $respTidakAda = $this->post(route('password.email'), ['email' => 'tidak-terdaftar@example.com']);
        $respTidakAda->assertSessionHas('status', 'Jika alamat email terdaftar pada Bumcash, tautan atur ulang kata sandi telah dikirimkan.');

        // 5. Registrasi case-insensitive normalization mencegah duplikat username beda kapitalisasi
        $this->post(route('register.store'), [
            'nama_lengkap' => 'Budi Duplikat',
            'username' => 'BUDI',
            'email' => 'budi.baru@example.com',
            'password' => 'SandiKuat#2026',
            'password_confirmation' => 'SandiKuat#2026',
        ])->assertSessionHasErrors('username');

        // 6. Alokasi penyertaan modal tidak bisa ditimpa jika sudah dialokasikan
        $pengelola = User::where('role', 'PENGELOLA')->firstOrFail();
        $modalSudahAlokasi = PenyertaanModal::whereNotNull('unit_usaha_id')->firstOrFail();
        $unitLain = UnitUsaha::where('id', '!=', $modalSudahAlokasi->unit_usaha_id)->firstOrFail();

        $this->actingAs($pengelola)
            ->patch(route('pengelola.modal-aset.alokasi', $modalSudahAlokasi), [
                'unit_usaha_id' => $unitLain->id,
            ])
            ->assertSessionHasErrors('unit_usaha_id');

        // 7. Akses lintas peran ditolak dengan HTTP 403
        $warga = User::where('username', 'budi')->firstOrFail();
        $this->actingAs($warga)->get(route('pengelola.dashboard'))->assertForbidden();
        $this->actingAs($pengelola)->get(route('warga.dashboard'))->assertForbidden();

        // 8. Pengarsipan layanan yang sudah memiliki tagihan tidak menghapus riwayat
        $layananAir = Layanan::where('nama_layanan', 'Iuran Bulanan Air Bersih PAMSIMAS')->firstOrFail();
        $this->actingAs($pengelola)
            ->delete(route('pengelola.unit-usaha.layanan.destroy', [$layananAir->unit_usaha_id, $layananAir->id]))
            ->assertSessionHas('success');
        $this->assertFalse($layananAir->fresh()->status_aktif);
        $this->assertFalse($layananAir->fresh()->tampil_di_katalog);
        $this->assertGreaterThan(0, Tagihan::where('layanan_id', $layananAir->id)->count());
    }
}
