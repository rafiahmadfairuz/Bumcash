<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermintaanTagihanVariabel extends Model
{
    public const STATUS_MENUNGGU = 'MENUNGGU_PENGECEKAN';
    public const STATUS_DITERBITKAN = 'TAGIHAN_DITERBITKAN';
    public const STATUS_DITOLAK = 'DITOLAK';
    public const STATUS_DIBATALKAN = 'DIBATALKAN';

    public const MODE_MANUAL = 'MANUAL';
    public const MODE_OTOMATIS = 'OTOMATIS';

    public const PELUNASAN_BELUM = 'BELUM_LUNAS';
    public const PELUNASAN_BERHASIL = 'BERHASIL';
    public const PELUNASAN_GAGAL = 'GAGAL';

    protected $table = 'permintaan_tagihan_variabel';

    protected $fillable = [
        'kode_permintaan',
        'user_id',
        'layanan_id',
        'nomor_objek',
        'nama_pelanggan_provider',
        'periode_provider',
        'status',
        'mode_proses',
        'nominal',
        'nominal_pokok',
        'biaya_admin_provider',
        'margin_bumdes',
        'referensi_provider',
        'status_pelunasan_provider',
        'sn_provider',
        'dibayar_provider_pada',
        'tagihan_id',
        'diproses_oleh',
        'catatan',
        'disetujui_warga_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'nominal_pokok' => 'decimal:2',
            'biaya_admin_provider' => 'decimal:2',
            'margin_bumdes' => 'decimal:2',
            'dibayar_provider_pada' => 'datetime',
            'disetujui_warga_pada' => 'datetime',
        ];
    }

    public function isOtomatis(): bool
    {
        return $this->mode_proses === self::MODE_OTOMATIS;
    }

    public function biayaSetorProvider(): float
    {
        return round((float) ($this->nominal_pokok ?? 0) + (float) ($this->biaya_admin_provider ?? 0), 2);
    }

    public function warga()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class);
    }

    public function tagihan()
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
