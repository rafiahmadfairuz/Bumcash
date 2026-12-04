<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permintaan_tagihan_variabel')) {
            return;
        }

        Schema::create('permintaan_tagihan_variabel', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_permintaan', 30)->unique();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('layanan_id')->constrained('layanan');
            $table->string('nomor_objek', 100);
            $table->string('status', 30)->default('MENUNGGU_PENGECEKAN');
            $table->decimal('nominal', 12, 2)->nullable();
            $table->string('referensi_provider', 100)->nullable();
            $table->foreignId('tagihan_id')->nullable()->constrained('tagihan');
            $table->foreignId('diproses_oleh')->nullable()->constrained('users');
            $table->text('catatan')->nullable();
            $table->timestamp('disetujui_warga_pada');
            $table->timestamps();

            $table->index(['user_id', 'status'], 'permintaan_var_user_status_idx');
            $table->index(['status', 'created_at'], 'permintaan_var_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_tagihan_variabel');
    }
};
