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
        Schema::table('jadwals', function (Blueprint $table) {
            $table->string('nama_jadwal', 100)->change();
            $table->boolean('pengingat_aktif')->default(true)->after('waktu');
            $table->timestamp('reminder_sent_at')->nullable()->after('status_validasi');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notifikasi_aktif')->default(true)->after('streak');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwals', function (Blueprint $table) {
            $table->dropColumn(['pengingat_aktif', 'reminder_sent_at']);
            $table->string('nama_jadwal', 20)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notifikasi_aktif');
        });
    }
};
