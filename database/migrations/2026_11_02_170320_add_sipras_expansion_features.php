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
        Schema::table('saranas', function (Blueprint $table) {
            $table->date('acquisition_date')->nullable();
            $table->date('warranty_expires_at')->nullable();
            $table->unsignedBigInteger('acquisition_cost')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('pengaduans', function (Blueprint $table) {
            $table->timestamp('completion_confirmed_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->timestamp('sla_escalated_at')->nullable();
            $table->timestamp('sla_reminded_at')->nullable();
            $table->unsignedSmallInteger('reopened_count')->default(0);
            $table->foreignId('duplicate_of')->nullable()->constrained('pengaduans')->nullOnDelete();
            $table->index(['sarana_id', 'status', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_whatsapp_enabled')->default(true);
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('pengajuan_biayas', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('procurement_reference', 100)->nullable();
        });

        Schema::create('annual_budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedBigInteger('amount');
            $table->text('note')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('procurement_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('perintah_kerjas')->nullOnDelete();
            $table->foreignId('repair_cost_request_id')->nullable()->constrained('pengajuan_biayas')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 100)->nullable();
            $table->string('description', 255);
            $table->unsignedBigInteger('amount');
            $table->date('purchased_at');
            $table->timestamps();
            $table->index(['purchased_at', 'vendor_id']);
        });

        Schema::create('pengaduan_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')->constrained('pengaduans')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::create('technician_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('available_from')->nullable();
            $table->time('available_until')->nullable();
            $table->boolean('is_available')->default(true);
            $table->unsignedTinyInteger('daily_capacity')->default(5);
            $table->timestamps();
            $table->unique(['technician_id', 'weekday']);
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifikasis')->cascadeOnDelete();
            $table->string('channel', 30);
            $table->string('status', 30);
            $table->text('error')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['notification_id', 'channel']);
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('technician_availabilities');
        Schema::dropIfExists('pengaduan_attachments');
        Schema::dropIfExists('procurement_records');
        Schema::dropIfExists('annual_budgets');
        Schema::table('pengajuan_biayas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn('procurement_reference');
        });
        Schema::dropIfExists('vendors');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notify_whatsapp_enabled');
        });
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('duplicate_of');
            $table->dropIndex(['sarana_id', 'status', 'created_at']);
            $table->dropColumn(['completion_confirmed_at', 'reopened_at', 'sla_escalated_at', 'sla_reminded_at', 'reopened_count']);
        });
        Schema::table('saranas', function (Blueprint $table) {
            $table->dropColumn(['acquisition_date', 'warranty_expires_at', 'acquisition_cost', 'latitude', 'longitude']);
        });
    }
};
