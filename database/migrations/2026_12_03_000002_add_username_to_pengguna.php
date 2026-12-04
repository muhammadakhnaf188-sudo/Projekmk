<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('username', 80)->nullable()->unique();
        });

        DB::table('pengguna')
            ->orderBy('id_pengguna')
            ->get(['id_pengguna', 'nama_pengguna'])
            ->each(function ($user) {
                $base = Str::slug($user->nama_pengguna) ?: 'pengguna';
                $username = Str::limit($base, 60, '') . '-' . $user->id_pengguna;

                DB::table('pengguna')
                    ->where('id_pengguna', $user->id_pengguna)
                    ->update(['username' => $username]);
            });

        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('username', 80)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropUnique('pengguna_username_unique');
            $table->dropColumn('username');
        });
    }
};
