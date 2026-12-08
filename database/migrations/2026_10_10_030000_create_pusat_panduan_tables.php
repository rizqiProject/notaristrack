<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('panduan_layanans')) {
            Schema::create('panduan_layanans', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 180)->unique();
                $table->string('judul', 180);
                $table->string('kelompok', 30)->index();
                $table->text('ringkasan');
                $table->text('cakupan');
                $table->json('body');
                $table->boolean('published')->default(true);
                $table->unsignedInteger('revision')->default(1);
                $table->foreignId('layanan_id')->nullable()->constrained('layanans')->nullOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('persiapan_layanans')) {
            Schema::create('persiapan_layanans', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('panduan_layanan_id')->constrained('panduan_layanans')->restrictOnDelete();
                $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
                $table->string('judul', 180);
                $table->json('snapshot');
                $table->text('answers');
                $table->json('checklist');
                $table->json('stages');
                $table->string('status', 20)->default('persiapan')->index();
                $table->string('active_stage', 40)->nullable();
                $table->string('waiting_on', 20)->nullable()->index();
                $table->timestamp('waiting_since')->nullable();
                $table->text('next_action')->nullable();
                $table->date('follow_up_at')->nullable()->index();
                $table->text('internal_note')->nullable();
                $table->unsignedInteger('lock_version')->default(1);
                $table->timestamps();
                $table->index(['user_id', 'updated_at']);
            });
        }
        if (! Schema::hasTable('persiapan_layanan_logs')) {
            Schema::create('persiapan_layanan_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('persiapan_layanan_id')->constrained('persiapan_layanans')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 80);
                $table->text('detail');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('persiapan_layanan_logs');
        Schema::dropIfExists('persiapan_layanans');
        Schema::dropIfExists('panduan_layanans');
    }
};
