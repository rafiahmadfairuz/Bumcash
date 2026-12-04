<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('langganan_layanan')) {
            return;
        }

        Schema::create('langganan_layanan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('layanan_id')->constrained('layanan');
            $table->string('status', 20)->default('AKTIF');
            $table->decimal('tarif_disetujui', 12, 2);
            $table->string('satuan_disetujui', 30)->default('Bulan');
            $table->timestamp('disetujui_pada');
            $table->timestamp('dihentikan_pada')->nullable();
            $table->string('catatan_persetujuan', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'layanan_id', 'status'], 'langganan_user_layanan_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langganan_layanan');
    }
};
