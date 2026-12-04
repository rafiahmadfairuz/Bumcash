<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LanggananLayanan extends Model
{
    public const STATUS_AKTIF = 'AKTIF';
    public const STATUS_BERHENTI = 'BERHENTI';

    protected $table = 'langganan_layanan';

    protected $fillable = [
        'user_id',
        'layanan_id',
        'status',
        'tarif_disetujui',
        'satuan_disetujui',
        'disetujui_pada',
        'dihentikan_pada',
        'catatan_persetujuan',
    ];

    protected function casts(): array
    {
        return [
            'tarif_disetujui' => 'decimal:2',
            'disetujui_pada' => 'datetime',
            'dihentikan_pada' => 'datetime',
        ];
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
        return $this->hasMany(Tagihan::class, 'langganan_layanan_id');
    }
}
