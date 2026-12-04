<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    public const JENIS_BULANAN = 'BULANAN';
    public const JENIS_SEKALI_BELI = 'SEKALI_BELI';
    public const JENIS_TAGIHAN_VARIABEL = 'TAGIHAN_VARIABEL';

    public const JENIS_VALID = [
        self::JENIS_BULANAN,
        self::JENIS_SEKALI_BELI,
        self::JENIS_TAGIHAN_VARIABEL,
    ];

    protected $table = 'layanan';

    protected $fillable = [
        'unit_usaha_id',
        'nama_layanan',
        'jenis_layanan',
        'kode_produk_ppob',
        'satuan',
        'tarif_dasar',
        'margin_bumdes',
        'deskripsi',
        'status_aktif',
        'tampil_di_katalog',
    ];

    protected function casts(): array
    {
        return [
            'tarif_dasar' => 'decimal:2',
            'margin_bumdes' => 'decimal:2',
            'status_aktif' => 'boolean',
            'tampil_di_katalog' => 'boolean',
        ];
    }

    public function mendukungPpobOtomatis(): bool
    {
        return $this->isTagihanVariabel() && filled($this->kode_produk_ppob);
    }

    public function marginBumdesEfektif(): float
    {
        return max(0.0, (float) ($this->margin_bumdes ?? config('ppob.default_margin', 500)));
    }

    public function isBulanan(): bool
    {
        return ($this->jenis_layanan ?? self::JENIS_BULANAN) === self::JENIS_BULANAN;
    }

    public function isSekaliBeli(): bool
    {
        return $this->jenis_layanan === self::JENIS_SEKALI_BELI;
    }

    public function isTagihanVariabel(): bool
    {
        return $this->jenis_layanan === self::JENIS_TAGIHAN_VARIABEL;
    }

    public function labelJenis(): string
    {
        return match ($this->jenis_layanan) {
            self::JENIS_SEKALI_BELI => 'Sekali Beli',
            self::JENIS_TAGIHAN_VARIABEL => 'Tagihan Variabel',
            default => 'Berkala / Bulanan',
        };
    }

    public function unitUsaha()
    {
        return $this->belongsTo(UnitUsaha::class);
    }

    public function tagihan()
    {
        return $this->hasMany(Tagihan::class);
    }

    public function langganan()
    {
        return $this->hasMany(LanggananLayanan::class);
    }

    public function permintaanVariabel()
    {
        return $this->hasMany(PermintaanTagihanVariabel::class);
    }
}
