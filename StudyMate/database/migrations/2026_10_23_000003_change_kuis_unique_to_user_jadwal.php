<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah constraint unique pada tabel kuis dari (id_jadwal) menjadi (id_user, id_jadwal),
     * sehingga pembuat jadwal dan teman belajar masing-masing dapat mengunggah materi
     * serta mengerjakan kuisnya sendiri pada sesi yang sama.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            // Pada MySQL, foreign key id_jadwal memakai unique index tersebut sehingga harus dilepas dulu
            Schema::table('kuis', function (Blueprint $table) {
                $table->dropForeign(['id_jadwal']);
                $table->dropUnique(['id_jadwal']);
                $table->unique(['id_user', 'id_jadwal'], 'kuis_user_jadwal_unique');
                $table->foreign('id_jadwal')
                    ->references('id_jadwal')
                    ->on('jadwals')
                    ->cascadeOnDelete();
            });
        } else {
            // SQLite / driver lain
            Schema::table('kuis', function (Blueprint $table) {
                $table->dropUnique(['id_jadwal']);
                $table->unique(['id_user', 'id_jadwal'], 'kuis_user_jadwal_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            Schema::table('kuis', function (Blueprint $table) {
                $table->dropForeign(['id_jadwal']);
                $table->dropUnique('kuis_user_jadwal_unique');
                $table->unique('id_jadwal');
                $table->foreign('id_jadwal')
                    ->references('id_jadwal')
                    ->on('jadwals')
                    ->cascadeOnDelete();
            });
        } else {
            Schema::table('kuis', function (Blueprint $table) {
                $table->dropUnique('kuis_user_jadwal_unique');
                $table->unique('id_jadwal');
            });
        }
    }
};
