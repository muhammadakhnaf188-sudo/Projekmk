<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('produk')
            ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
            ->where('produk.nama_produk', 'Paket Keluarga')
            ->where('lokasi.kategori', 'WISATA')
            ->where('produk.kapasitas_orang', 1)
            ->update(['produk.kapasitas_orang' => 4]);
    }

    public function down(): void
    {
        DB::table('produk')
            ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
            ->where('produk.nama_produk', 'Paket Keluarga')
            ->where('lokasi.kategori', 'WISATA')
            ->where('produk.kapasitas_orang', 4)
            ->update(['produk.kapasitas_orang' => 1]);
    }
};
