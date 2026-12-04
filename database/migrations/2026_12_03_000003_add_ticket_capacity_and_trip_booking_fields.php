<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk', function (Blueprint $table) {
            $table->unsignedInteger('kapasitas_orang')->default(1)->after('stok');
        });

        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->unsignedInteger('jumlah_orang')->default(1)->after('jumlah');
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->unsignedInteger('id_titik_pickup')->nullable()->change();
            $table->unsignedInteger('id_perjalanan')->nullable()->after('id_pengguna');
            $table->date('tanggal_kunjungan')->nullable()->after('tanggal_ambil');
            $table->foreign('id_perjalanan')
                ->references('id_perjalanan')
                ->on('grup_perjalanan')
                ->nullOnDelete();
        });

        $getukLocationId = DB::table('lokasi')
            ->where('nama_lokasi', 'Getuk Goreng H. Tohirin')
            ->where('kategori', 'UMKM')
            ->value('id_lokasi');
        $getukVendorId = DB::table('pengguna')
            ->where('nama_pengguna', 'Getuk Goreng H. Tohirin')
            ->where('peran', 'vendor')
            ->value('id_pengguna');

        if ($getukLocationId && $getukVendorId) {
            $misclassifiedProductIds = DB::table('produk')
                ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
                ->where('produk.nama_produk', 'Getuk Goreng Sokaraja')
                ->where('lokasi.kategori', 'WISATA')
                ->pluck('produk.id_produk');

            DB::table('produk')
                ->whereIn('id_produk', $misclassifiedProductIds)
                ->update([
                    'id_vendor' => $getukVendorId,
                    'id_lokasi' => $getukLocationId,
                ]);
        }

        $curugLocationId = DB::table('lokasi')
            ->where('nama_lokasi', 'curug minem')
            ->where('kategori', 'WISATA')
            ->value('id_lokasi');
        if ($curugLocationId) {
            $curugProductIds = DB::table('produk')
                ->where('id_lokasi', $curugLocationId)
                ->whereRaw('LOWER(TRIM(nama_produk)) = LOWER(TRIM(?))', ['curug minem'])
                ->pluck('id_produk');
            DB::table('produk')
                ->whereIn('id_produk', $curugProductIds)
                ->update(['nama_produk' => 'Tiket Masuk Curug Minem']);
        }
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropForeign(['id_perjalanan']);
            $table->dropColumn(['id_perjalanan', 'tanggal_kunjungan']);
            $table->unsignedInteger('id_titik_pickup')->nullable(false)->change();
        });

        Schema::table('detail_pesanan', function (Blueprint $table) {
            $table->dropColumn('jumlah_orang');
        });

        Schema::table('produk', function (Blueprint $table) {
            $table->dropColumn('kapasitas_orang');
        });
    }
};
