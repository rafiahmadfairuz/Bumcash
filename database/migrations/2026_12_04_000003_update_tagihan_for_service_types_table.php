<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'layanan_id', 'periode_bulan', 'periode_tahun']);
            $table->unsignedTinyInteger('periode_bulan')->nullable()->change();
            $table->unsignedSmallInteger('periode_tahun')->nullable()->change();

            if (! Schema::hasColumn('tagihan', 'jenis_tagihan')) {
                $table->string('jenis_tagihan', 24)->default('BULANAN')->after('layanan_id');
            }
            if (! Schema::hasColumn('tagihan', 'nama_layanan_snapshot')) {
                $table->string('nama_layanan_snapshot', 100)->nullable()->after('jenis_tagihan');
            }
            if (! Schema::hasColumn('tagihan', 'disetujui_warga_pada')) {
                $table->timestamp('disetujui_warga_pada')->nullable()->after('status');
            }
            if (! Schema::hasColumn('tagihan', 'langganan_layanan_id')) {
                $table->foreignId('langganan_layanan_id')->nullable()->after('layanan_id')->constrained('langganan_layanan');
            }
            if (! Schema::hasColumn('tagihan', 'periode_kunci')) {
                $table->string('periode_kunci', 64)->nullable()->unique()->after('periode_tahun');
            }
        });

        $namaLayananMap = DB::table('layanan')->pluck('nama_layanan', 'id');

        DB::table('tagihan')->orderBy('id')->chunkById(100, function ($rows) use ($namaLayananMap): void {
            foreach ($rows as $row) {
                $updates = [
                    'jenis_tagihan' => $row->jenis_tagihan ?: 'BULANAN',
                ];

                if (empty($row->nama_layanan_snapshot) && isset($namaLayananMap[$row->layanan_id])) {
                    $updates['nama_layanan_snapshot'] = $namaLayananMap[$row->layanan_id];
                }

                if ($updates['jenis_tagihan'] === 'BULANAN' && $row->periode_bulan && $row->periode_tahun && empty($row->periode_kunci)) {
                    $updates['periode_kunci'] = sprintf('%d:%d:%04d-%02d', $row->user_id, $row->layanan_id, $row->periode_tahun, $row->periode_bulan);
                }

                DB::table('tagihan')->where('id', $row->id)->update($updates);
            }
        });
    }

    public function down(): void
    {
        Schema::table('tagihan', function (Blueprint $table): void {
            if (Schema::hasColumn('tagihan', 'langganan_layanan_id')) {
                $table->dropConstrainedForeignId('langganan_layanan_id');
            }
            if (Schema::hasColumn('tagihan', 'periode_kunci')) {
                $table->dropUnique(['periode_kunci']);
                $table->dropColumn('periode_kunci');
            }
            $columns = array_values(array_filter(
                ['jenis_tagihan', 'nama_layanan_snapshot', 'disetujui_warga_pada'],
                fn (string $column): bool => Schema::hasColumn('tagihan', $column)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
