<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->index('status', 'pengaduans_status_index');
            $table->index(['user_id', 'status'], 'pengaduans_user_status_index');
            $table->index(['technician_id', 'status'], 'pengaduans_technician_status_index');
            $table->index('created_at', 'pengaduans_created_at_index');
        });

        Schema::table('notifikasis', function (Blueprint $table) {
            $table->index(['user_id', 'dibaca_pada'], 'notifikasis_user_read_index');
        });
    }

    public function down(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->dropIndex('pengaduans_status_index');
            $table->dropIndex('pengaduans_user_status_index');
            $table->dropIndex('pengaduans_technician_status_index');
            $table->dropIndex('pengaduans_created_at_index');
        });

        Schema::table('notifikasis', function (Blueprint $table) {
            $table->dropIndex('notifikasis_user_read_index');
        });
    }
};
