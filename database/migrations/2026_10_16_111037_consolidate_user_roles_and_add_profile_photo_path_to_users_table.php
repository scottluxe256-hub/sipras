<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'profile_photo_path')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('profile_photo_path')->nullable()->after('phone');
            });
        }

        DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'siswa')->update(['role' => 'user']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('user')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->where('role', 'admin')->update(['role' => 'super_admin']);

        // The merged role no longer identifies whether an account was a teacher or student.
        DB::table('users')->where('role', 'user')->update(['role' => 'siswa']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('siswa')->change();

            if (Schema::hasColumn('users', 'profile_photo_path')) {
                $table->dropColumn('profile_photo_path');
            }
        });
    }
};
