<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->string('foto_setelah')->nullable();
            $table->timestamp('sla_deadline')->nullable()->index();
            $table->timestamp('sla_breached_at')->nullable();
        });

        Schema::table('saranas', function (Blueprint $table) {
            $table->string('qr_code_path')->nullable();
        });

        Schema::create('perintah_kerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')->unique()->constrained('pengaduans')->cascadeOnDelete();
            $table->foreignId('teknisi_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ditugaskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tgl_penanganan')->nullable();
            $table->text('rincian_tindakan')->nullable();
            $table->text('kebutuhan_sparepart')->nullable();
            $table->string('status_kerja')->default('ditugaskan')->index();
            $table->timestamps();
        });

        Schema::create('pengajuan_biayas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perintah_kerja_id')->constrained('perintah_kerjas')->cascadeOnDelete();
            $table->foreignId('pengaduan_id')->constrained('pengaduans')->cascadeOnDelete();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dicairkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('estimasi_biaya');
            $table->text('rincian_sparepart');
            $table->string('status_pengajuan')->default('menunggu')->index();
            $table->string('foto_nota')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamp('dicairkan_pada')->nullable();
            $table->timestamps();
            $table->index(['pengaduan_id', 'created_at']);
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')->unique()->constrained('pengaduans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->text('feedback')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('pengajuan_biayas');
        Schema::dropIfExists('perintah_kerjas');

        Schema::table('saranas', function (Blueprint $table) {
            $table->dropColumn('qr_code_path');
        });

        Schema::table('pengaduans', function (Blueprint $table) {
            $table->dropColumn(['foto_setelah', 'sla_deadline', 'sla_breached_at']);
        });
    }
};
