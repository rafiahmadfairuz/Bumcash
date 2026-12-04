<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('layanan', function (Blueprint $table): void {
            if (! Schema::hasColumn('layanan', 'kode_produk_ppob')) {
                $table->string('kode_produk_ppob', 50)->nullable()->after('jenis_layanan');
            }
            if (! Schema::hasColumn('layanan', 'margin_bumdes')) {
                $table->decimal('margin_bumdes', 12, 2)->default(500)->after('tarif_dasar');
            }
        });

        Schema::table('permintaan_tagihan_variabel', function (Blueprint $table): void {
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'mode_proses')) {
                $table->string('mode_proses', 20)->default('MANUAL')->after('status');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'nama_pelanggan_provider')) {
                $table->string('nama_pelanggan_provider', 120)->nullable()->after('nomor_objek');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'periode_provider')) {
                $table->string('periode_provider', 50)->nullable()->after('nama_pelanggan_provider');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'nominal_pokok')) {
                $table->decimal('nominal_pokok', 12, 2)->nullable()->after('nominal');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'biaya_admin_provider')) {
                $table->decimal('biaya_admin_provider', 12, 2)->nullable()->after('nominal_pokok');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'margin_bumdes')) {
                $table->decimal('margin_bumdes', 12, 2)->nullable()->after('biaya_admin_provider');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'status_pelunasan_provider')) {
                $table->string('status_pelunasan_provider', 30)->nullable()->after('referensi_provider');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'sn_provider')) {
                $table->string('sn_provider', 120)->nullable()->after('status_pelunasan_provider');
            }
            if (! Schema::hasColumn('permintaan_tagihan_variabel', 'dibayar_provider_pada')) {
                $table->timestamp('dibayar_provider_pada')->nullable()->after('sn_provider');
            }
        });
    }

    public function down(): void
    {
        Schema::table('permintaan_tagihan_variabel', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                'mode_proses',
                'nama_pelanggan_provider',
                'periode_provider',
                'nominal_pokok',
                'biaya_admin_provider',
                'margin_bumdes',
                'status_pelunasan_provider',
                'sn_provider',
                'dibayar_provider_pada',
            ], fn (string $column): bool => Schema::hasColumn('permintaan_tagihan_variabel', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('layanan', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                'kode_produk_ppob',
                'margin_bumdes',
            ], fn (string $column): bool => Schema::hasColumn('layanan', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
