<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Tagihan extends Model
{
    protected $table = 'tagihan';

    protected $fillable = [
        'kode_tagihan',
        'user_id',
        'layanan_id',
        'langganan_layanan_id',
        'jenis_tagihan',
        'nama_layanan_snapshot',
        'periode_bulan',
        'periode_tahun',
        'periode_kunci',
        'rincian_pemakaian',
        'nominal',
        'jatuh_tempo',
        'status',
        'disetujui_warga_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'jatuh_tempo' => 'date',
            'disetujui_warga_pada' => 'datetime',
        ];
    }

    public function isBulanan(): bool
    {
        return ($this->jenis_tagihan ?? Layanan::JENIS_BULANAN) === Layanan::JENIS_BULANAN;
    }

    public function namaLayananTampil(): string
    {
        return $this->nama_layanan_snapshot ?: ($this->layanan?->nama_layanan ?? 'Layanan BUMDes');
    }

    public function labelJenis(): string
    {
        return match ($this->jenis_tagihan) {
            Layanan::JENIS_SEKALI_BELI => 'Sekali Beli',
            Layanan::JENIS_TAGIHAN_VARIABEL => 'Tagihan Variabel',
            default => 'Bulanan',
        };
    }

    public function labelPeriode(): string
    {
        if ($this->isBulanan() && $this->periode_bulan && $this->periode_tahun) {
            return 'Periode '.Carbon::create($this->periode_tahun, $this->periode_bulan, 1)->locale('id')->translatedFormat('F Y');
        }

        $tanggal = ($this->created_at ?? $this->jatuh_tempo)?->locale('id')->translatedFormat('d M Y');

        return $this->labelJenis().($tanggal ? ' · '.$tanggal : '');
    }

    public function periodeRingkas(): string
    {
        if ($this->isBulanan() && $this->periode_bulan && $this->periode_tahun) {
            return Carbon::create($this->periode_tahun, $this->periode_bulan, 1)->locale('id')->translatedFormat('F Y');
        }

        $tanggal = ($this->created_at ?? $this->jatuh_tempo)?->locale('id')->translatedFormat('d M Y');

        return $this->labelJenis().($tanggal ? ' · '.$tanggal : '');
    }

    public function warga()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class);
    }

    public function langganan()
    {
        return $this->belongsTo(LanggananLayanan::class, 'langganan_layanan_id');
    }

    public function transaksiPembayaran()
    {
        return $this->hasMany(TransaksiPembayaran::class);
    }

    public function permintaanVariabel()
    {
        return $this->hasOne(PermintaanTagihanVariabel::class);
    }
}
