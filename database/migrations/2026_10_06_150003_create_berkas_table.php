<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('pin');
            $table->foreignId('klien_id')->constrained('users');
            $table->foreignId('layanan_id')->constrained('layanans');
            $table->foreignId('staf_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('diterima');
            $table->date('target_selesai')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->text('catatan_internal')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berkas');
    }
};
