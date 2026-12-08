<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // DDL MySQL tidak transaksional. Kolom nullable memungkinkan up diulang
        // jika proses terputus setelah penambahan kolom, sebelum pencatatan migrasi.
        if (! Schema::hasColumn('layanans', 'bidang')) {
            Schema::table('layanans', function (Blueprint $table) {
                $table->string('bidang', 24)->nullable()->index();
            });
        }

        // Berdasarkan nama aktual, tanpa mengganti ID, slug, atau relasi berkas.
        $pemetaan = [
            'Pendirian PT' => 'notaris',
            'Pendirian CV' => 'notaris',
            'Perubahan Anggaran Dasar' => 'notaris',
            'Perjanjian Pengikatan Jual Beli' => 'notaris',
            'Perjanjian Kawin (Pranikah)' => 'notaris',
            'Akta Wasiat' => 'notaris',
            'Legalisasi dan Waarmerking' => 'notaris',
            'Akta Fidusia' => 'notaris',
            'Pendirian Yayasan' => 'notaris',
            'Pendirian Perkumpulan' => 'notaris',
            'Pendirian Koperasi' => 'notaris',
            'Perjanjian Sewa-Menyewa' => 'notaris',
            'Perjanjian Kredit' => 'notaris',
            'Akta Kuasa' => 'notaris',
            'Perjanjian Kerja Sama' => 'notaris',
            'Bantuan Administrasi Waris' => 'notaris',
            'Akta Jual Beli (AJB)' => 'ppat',
            'Akta Hibah' => 'ppat',
            'Pembagian Hak Bersama' => 'ppat',
            'Akta Pemberian Hak Tanggungan (APHT)' => 'ppat',
            'SKMHT' => 'notaris_ppat',
        ];
        DB::transaction(function () use ($pemetaan) {
            foreach ($pemetaan as $nama => $bidang) {
                DB::table('layanans')->where('nama', $nama)->whereNull('bidang')
                    ->update(['bidang' => $bidang]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('layanans', function (Blueprint $table) {
            $table->dropColumn('bidang');
        });
    }
};
