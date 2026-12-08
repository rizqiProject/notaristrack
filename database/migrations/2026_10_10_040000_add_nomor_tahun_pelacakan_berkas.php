<?php

use App\Support\PenomoranBerkas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penomoran_berkas')) {
            Schema::create('penomoran_berkas', function (Blueprint $table) {
                $table->unsignedSmallInteger('tahun')->primary();
                $table->unsignedBigInteger('terakhir')->default(0);
            });
        }
        foreach (['nomor_berkas', 'tahun_berkas', 'posisi_berkas'] as $column) {
            if (Schema::hasColumn('berkas', $column)) {
                continue;
            }
            Schema::table('berkas', function (Blueprint $table) use ($column) {
                if ($column === 'tahun_berkas') {
                    $table->unsignedSmallInteger($column)->nullable();
                } else {
                    $table->string($column, $column === 'nomor_berkas' ? 24 : 60)->nullable();
                }
            });
        }
        PenomoranBerkas::lengkapi();
        if (! Schema::hasIndex('berkas', 'berkas_nomor_tahun_unique')) {
            Schema::table('berkas', fn (Blueprint $table) => $table->unique(['tahun_berkas', 'nomor_berkas'], 'berkas_nomor_tahun_unique'));
        }
    }

    public function down(): void
    {
        Schema::table('berkas', function (Blueprint $table) {
            $table->dropUnique('berkas_nomor_tahun_unique');
            $table->dropColumn(['nomor_berkas', 'tahun_berkas', 'posisi_berkas']);
        });
        Schema::dropIfExists('penomoran_berkas');
    }
};
