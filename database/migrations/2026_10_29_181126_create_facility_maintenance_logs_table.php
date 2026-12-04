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
        Schema::create('facility_maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_plan_id')->constrained('facility_maintenance_plans')->cascadeOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_for');
            $table->timestamp('performed_at');
            $table->enum('condition_after', ['baik', 'rusak_ringan', 'rusak_berat']);
            $table->text('notes');
            $table->timestamps();
            $table->index(['maintenance_plan_id', 'performed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facility_maintenance_logs');
    }
};
