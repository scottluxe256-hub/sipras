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
        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 150);
            $table->string('unit', 40)->default('unit');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('spare_part_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('perintah_kerjas')->nullOnDelete();
            $table->enum('type', ['incoming', 'outgoing']);
            $table->unsignedInteger('quantity');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['spare_part_id', 'created_at']);
        });

        Schema::create('work_order_spare_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('perintah_kerjas')->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['work_order_id', 'spare_part_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_order_spare_parts');
        Schema::dropIfExists('spare_part_movements');
        Schema::dropIfExists('spare_parts');
    }
};
