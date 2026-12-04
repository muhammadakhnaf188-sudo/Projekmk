<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PassGoDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $adminId = $this->user(
                'admin',
                'Admin PassGo',
                'admin',
                'admin@passgo.id',
                null
            );
            $rakaId = $this->user(
                'raka',
                'Raka Pratama',
                'pengguna',
                'raka@passgo.id',
                '081234567890'
            );

            $nanikId = $this->user('mitra-nanik', 'Toko Bu Nanik Sawangan', 'vendor', 'bunanik@passgo.id', '081234567801');
            $tohirinId = $this->user('mitra-tohirin', 'Getuk Goreng H. Tohirin', 'vendor', 'tohirin@passgo.id', '081234567802');
            $narwanId = $this->user('mitra-narwan', 'Nopia Pak Narwan Kalisube', 'vendor', 'narwan@passgo.id', '081234567803');
            $sawanganId = $this->user('mitra-sawangan', 'Sentra Sawangan No. 24', 'vendor', null, '081234567804');

            $pinusId = $this->location('Hutan Pinus Limpakuwus', 'WISATA', 'Desa Limpakuwus, Sumbang, Banyumas', 'assets/hutan-slide.jpg');
            $telagaId = $this->location('Telaga Sunyi', 'WISATA', 'Baturraden, Banyumas', 'assets/telaga-sunyi.jpg');
            $lokawisataId = $this->location('Lokawisata Baturraden', 'WISATA', 'Baturraden, Banyumas', 'assets/lokawisata.jpg');
            $pickupId = $this->location('Loker Pintu Barat Stasiun Purwokerto', 'PICKUP', 'Stasiun Purwokerto');

            $umkmLocations = [
                'mendoan' => $this->location('Toko Bu Nanik Sawangan', 'UMKM', 'Sawangan, Sokaraja'),
                'getuk' => $this->location('Getuk Goreng H. Tohirin', 'UMKM', 'Sokaraja, Banyumas'),
                'keripik' => $this->location('Sentra Sawangan No. 24', 'UMKM', 'Sawangan, Sokaraja'),
                'nopia' => $this->location('Nopia Pak Narwan Kalisube', 'UMKM', 'Kalisube, Banyumas'),
            ];

            $this->ticket($pinusId, $adminId, 'Tiket Masuk Reguler', 15000, 100, 1);
            $this->ticket($pinusId, $adminId, 'Mountain Slide', 20000, 100, 1);
            $this->ticket($pinusId, $adminId, 'Paket Keluarga', 100000, 25, 4);
            $this->ticket($telagaId, $adminId, 'Tiket Masuk', 15000, 100, 1);
            $this->ticket($lokawisataId, $adminId, 'Tiket Terusan', 25000, 100, 1);

            $this->product($nanikId, $umkmLocations['mendoan'], 'Tempe Mendoan Mentah Isi 20 + Bumbu Sambal', 35000, 45);
            $this->product($tohirinId, $umkmLocations['getuk'], 'Getuk Goreng Asli Sokaraja Gula Kelapa (Box 500gr)', 40000, 32);
            $this->product($sawanganId, $umkmLocations['keripik'], 'Keripik Tempe Gurih Khas Banyumas Renyah 250gr', 25000, 56);
            $this->product($narwanId, $umkmLocations['nopia'], 'Nopia & Mino Mini Coklat Pandan Tradisional', 20000, 26);

            $packageId = DB::table('paket_anggaran')
                ->where('nama_paket', 'Paket Keluarga')
                ->value('id_paket');
            if (!$packageId) {
                $packageId = DB::table('paket_anggaran')->insertGetId([
                    'nama_paket' => 'Paket Keluarga',
                    'anggaran_min' => 500000,
                    'anggaran_maks' => 1500000,
                    'durasi_hari' => 2,
                    'deskripsi' => 'Rencana keluarga untuk wisata dan oleh-oleh di Banyumas.',
                ], 'id_paket');
            }

            foreach ([1 => $pinusId, 2 => $telagaId] as $day => $locationId) {
                $exists = DB::table('lokasi_paket')
                    ->where('id_paket', $packageId)
                    ->where('id_lokasi', $locationId)
                    ->where('hari_ke', $day)
                    ->exists();
                if (!$exists) {
                    DB::table('lokasi_paket')->insert([
                        'id_paket' => $packageId,
                        'id_lokasi' => $locationId,
                        'hari_ke' => $day,
                    ]);
                }
            }

            if (DB::table('grup_perjalanan')->where('nama_perjalanan', 'Trip Baturraden Raka')->doesntExist()) {
                DB::table('grup_perjalanan')->insert([
                    'id_pembuat' => $rakaId,
                    'id_paket' => $packageId,
                    'nama_perjalanan' => 'Trip Baturraden Raka',
                    'total_anggaran' => 1500000,
                    'tanggal_mulai' => '2026-11-24',
                    'tanggal_selesai' => '2026-11-29',
                ]);
            }
        });
    }

    private function user(string $username, string $name, string $role, ?string $email, ?string $phone): int
    {
        $existing = DB::table('pengguna')->where('username', $username)->first();
        if ($existing) {
            return (int) $existing->id_pengguna;
        }

        return (int) DB::table('pengguna')->insertGetId([
            'username' => $username,
            'nama_pengguna' => $name,
            'kata_sandi' => Hash::make($role === 'admin' ? 'yoooi' : Str::random(32)),
            'peran' => $role,
            'email' => $email,
            'no_telepon' => $phone,
        ], 'id_pengguna');
    }

    private function location(string $name, string $category, string $address, ?string $image = null): int
    {
        $existing = DB::table('lokasi')
            ->where('nama_lokasi', $name)
            ->where('kategori', $category)
            ->first();
        if ($existing) {
            if ($image && !$existing->gambar) {
                DB::table('lokasi')->where('id_lokasi', $existing->id_lokasi)->update(['gambar' => $image]);
            }
            return (int) $existing->id_lokasi;
        }

        return (int) DB::table('lokasi')->insertGetId([
            'nama_lokasi' => $name,
            'kategori' => $category,
            'alamat' => $address,
            'gambar' => $image,
        ], 'id_lokasi');
    }

    private function ticket(int $locationId, int $vendorId, string $name, int $price, int $stock, int $capacity): void
    {
        $existing = DB::table('produk')
            ->where('id_lokasi', $locationId)
            ->where('nama_produk', $name)
            ->first();
        if ($existing) {
            return;
        }

        DB::table('produk')->insert([
            'id_vendor' => $vendorId,
            'id_lokasi' => $locationId,
            'nama_produk' => $name,
            'harga' => $price,
            'stok' => $stock,
            'kapasitas_orang' => $capacity,
        ]);
    }

    private function product(int $vendorId, int $locationId, string $name, int $price, int $stock): void
    {
        $existing = DB::table('produk')
            ->where('id_lokasi', $locationId)
            ->where('nama_produk', $name)
            ->first();
        if ($existing) {
            return;
        }

        DB::table('produk')->insert([
            'id_vendor' => $vendorId,
            'id_lokasi' => $locationId,
            'nama_produk' => $name,
            'harga' => $price,
            'stok' => $stock,
            'kapasitas_orang' => 1,
        ]);
    }
}
