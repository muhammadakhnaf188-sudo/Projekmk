<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lokasi', function (Blueprint $table) {
            $table->string('gambar', 500)->nullable()->after('alamat');
        });

        Schema::table('produk', function (Blueprint $table) {
            $table->string('gambar', 500)->nullable()->after('kapasitas_orang');
        });
    }

    public function down(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });

        Schema::table('lokasi', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });
    }
};
