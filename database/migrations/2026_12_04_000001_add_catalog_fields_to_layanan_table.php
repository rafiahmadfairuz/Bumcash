<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('layanan', function (Blueprint $table): void {
            if (! Schema::hasColumn('layanan', 'jenis_layanan')) {
                $table->string('jenis_layanan', 24)->default('BULANAN')->after('nama_layanan');
            }
            if (! Schema::hasColumn('layanan', 'status_aktif')) {
                $table->boolean('status_aktif')->default(true)->after('deskripsi');
            }
            if (! Schema::hasColumn('layanan', 'tampil_di_katalog')) {
                $table->boolean('tampil_di_katalog')->default(true)->after('status_aktif');
            }
            $table->string('satuan', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('layanan', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['jenis_layanan', 'status_aktif', 'tampil_di_katalog'],
                fn (string $column): bool => Schema::hasColumn('layanan', $column)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
