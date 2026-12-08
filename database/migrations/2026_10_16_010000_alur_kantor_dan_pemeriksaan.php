<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 24)->default('klien')->change();
            $table->string('email')->nullable()->change();
            $table->boolean('login_aktif')->default(true);
        });
        DB::table('users')->where('role', 'admin')->update(['role' => 'notaris']); // akun lama

        Schema::table('layanans', function (Blueprint $table) {
            $table->boolean('perlu_pemeriksaan_notaris')->default(true);
        });
        Schema::table('berkas', function (Blueprint $table) {
            // Berkas lama tetap mempertahankan alur yang telah dijalankan kantor.
            $table->boolean('perlu_pemeriksaan_notaris')->default(false);
            $table->unsignedInteger('versi_bahan')->default(1);
            $table->string('status_pemeriksaan', 24)->default('belum_diajukan')->index();
            $table->unsignedInteger('versi_diajukan')->nullable();
            $table->unsignedInteger('versi_disetujui')->nullable();
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('diperiksa_at')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_pemeriksaan')->nullable();
        });
        Schema::create('pemeriksaan_berkas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('berkas_id')->constrained('berkas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('versi_bahan');
            $table->string('tindakan', 24);
            $table->text('catatan');
            $table->timestamps();
        });
        Schema::table('dokumen_berkas', function (Blueprint $table) {
            $table->string('hasil_pemeriksaan', 16)->default('belum');
            $table->string('catatan_pemeriksaan', 500)->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_at')->nullable();
            $table->boolean('untuk_klien')->default(true);
            $table->foreignId('menggantikan_id')->nullable()->constrained('dokumen_berkas')->nullOnDelete();
        });
        Schema::table('booking_konsultasis', function (Blueprint $table) {
            $table->string('status', 24)->default('menunggu')->change();
            $table->date('usulan_tanggal')->nullable();
            $table->time('usulan_jam')->nullable();
            $table->unsignedSmallInteger('durasi_menit')->default(30);
            $table->json('riwayat_jadwal')->nullable();
        });
        Schema::create('agenda_kantor', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('nama');
        });
        DB::table('agenda_kantor')->insert(['id' => 1, 'nama' => 'Agenda konsultasi kantor']);
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_kantor');
        Schema::table('booking_konsultasis', function (Blueprint $table) {
            $table->dropColumn(['usulan_tanggal', 'usulan_jam', 'durasi_menit', 'riwayat_jadwal']);
        });
        Schema::table('dokumen_berkas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('menggantikan_id');
            $table->dropConstrainedForeignId('diperiksa_oleh');
            $table->dropColumn(['hasil_pemeriksaan', 'catatan_pemeriksaan', 'diperiksa_at', 'untuk_klien']);
        });
        Schema::dropIfExists('pemeriksaan_berkas');
        Schema::table('berkas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diperiksa_oleh');
            $table->dropIndex(['status_pemeriksaan']);
            $table->dropColumn(['perlu_pemeriksaan_notaris', 'versi_bahan', 'status_pemeriksaan', 'versi_diajukan', 'versi_disetujui', 'diajukan_at', 'diperiksa_at', 'catatan_pemeriksaan']);
        });
        Schema::table('layanans', fn (Blueprint $table) => $table->dropColumn('perlu_pemeriksaan_notaris'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('login_aktif'));
        // Email tetap nullable agar kontak klien tanpa akun tidak kehilangan data.
    }
};
