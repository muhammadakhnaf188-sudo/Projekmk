<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const ERD_TABLES = [
        'paket_anggaran',
        'lokasi_paket',
        'lokasi',
        'produk',
        'grup_perjalanan',
        'pengguna',
        'pesanan',
        'detail_pesanan',
        'anggota_grup',
        'pengeluaran',
        'rincian_patungan',
    ];

    public function up(): void
    {
        $this->archiveLegacySchema();
        $this->createErdTables();
        $this->migrateLegacyRecords();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (array_reverse(self::ERD_TABLES) as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        $tables = DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        foreach ($tables as $row) {
            $legacyName = array_values((array) $row)[0];
            if (!str_starts_with($legacyName, 'legacy_')) {
                continue;
            }
            $originalName = substr($legacyName, strlen('legacy_'));
            if (!Schema::hasTable($originalName)) {
                Schema::rename($legacyName, $originalName);
            }
        }
    }

    private function archiveLegacySchema(): void
    {
        foreach (DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW'") as $row) {
            $view = array_values((array) $row)[0];
            DB::statement('DROP VIEW `' . str_replace('`', '``', $view) . '`');
        }

        foreach (DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
            $table = array_values((array) $row)[0];
            if ($table === 'migrations') {
                continue;
            }

            $legacyName = 'legacy_' . $table;
            if (Schema::hasTable($legacyName)) {
                throw new RuntimeException("Tabel arsip {$legacyName} sudah ada; migrasi dihentikan agar data tidak tertimpa.");
            }
            Schema::rename($table, $legacyName);
        }
    }

    private function createErdTables(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->increments('id_pengguna');
            $table->string('nama_pengguna', 150);
            $table->string('kata_sandi', 255);
            $table->enum('peran', ['admin', 'pengguna', 'petugas', 'vendor']);
            $table->string('email', 190)->nullable()->unique();
            $table->string('no_telepon', 30)->nullable();
        });

        Schema::create('paket_anggaran', function (Blueprint $table) {
            $table->increments('id_paket');
            $table->string('nama_paket', 100);
            $table->decimal('anggaran_min', 12, 2);
            $table->decimal('anggaran_maks', 12, 2);
            $table->unsignedInteger('durasi_hari');
            $table->text('deskripsi')->nullable();
        });

        Schema::create('lokasi', function (Blueprint $table) {
            $table->increments('id_lokasi');
            $table->string('nama_lokasi', 100);
            $table->enum('kategori', ['WISATA', 'PICKUP', 'UMKM', 'KULINER']);
            $table->text('alamat')->nullable();
        });

        Schema::create('lokasi_paket', function (Blueprint $table) {
            $table->increments('id_lokasi_paket');
            $table->unsignedInteger('id_paket');
            $table->unsignedInteger('id_lokasi');
            $table->unsignedInteger('hari_ke');
            $table->foreign('id_paket')->references('id_paket')->on('paket_anggaran')->cascadeOnDelete();
            $table->foreign('id_lokasi')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });

        Schema::create('produk', function (Blueprint $table) {
            $table->increments('id_produk');
            $table->unsignedInteger('id_vendor');
            $table->unsignedInteger('id_lokasi');
            $table->string('nama_produk', 100);
            $table->decimal('harga', 12, 2);
            $table->unsignedInteger('stok');
            $table->foreign('id_vendor')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
            $table->foreign('id_lokasi')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
        });

        Schema::create('grup_perjalanan', function (Blueprint $table) {
            $table->increments('id_perjalanan');
            $table->unsignedInteger('id_pembuat');
            $table->unsignedInteger('id_paket')->nullable();
            $table->string('nama_perjalanan', 100);
            $table->decimal('total_anggaran', 12, 2);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->foreign('id_pembuat')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
            $table->foreign('id_paket')->references('id_paket')->on('paket_anggaran')->nullOnDelete();
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->increments('id_pesanan');
            $table->unsignedInteger('id_pengguna');
            $table->unsignedInteger('id_titik_pickup');
            $table->unsignedInteger('id_petugas_verif')->nullable();
            $table->dateTime('tanggal_pesan');
            $table->dateTime('tanggal_ambil')->nullable();
            $table->enum('status_pesanan', [
                'Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dibayar', 'Diproses',
                'Siap Diambil', 'Selesai', 'Dibatalkan', 'Kedaluwarsa',
            ]);
            $table->decimal('total_bayar', 12, 2);
            $table->string('kode_qr_ambil', 64)->unique();
            $table->dateTime('waktu_verifikasi')->nullable();
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
            $table->foreign('id_titik_pickup')->references('id_lokasi')->on('lokasi')->restrictOnDelete();
            $table->foreign('id_petugas_verif')->references('id_pengguna')->on('pengguna')->nullOnDelete();
        });

        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_produk');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->foreign('id_pesanan')->references('id_pesanan')->on('pesanan')->cascadeOnDelete();
            $table->foreign('id_produk')->references('id_produk')->on('produk')->restrictOnDelete();
        });

        Schema::create('anggota_grup', function (Blueprint $table) {
            $table->increments('id_anggota');
            $table->unsignedInteger('id_perjalanan');
            $table->unsignedInteger('id_pengguna');
            $table->enum('status', ['Menunggu', 'Aktif', 'Keluar']);
            $table->foreign('id_perjalanan')->references('id_perjalanan')->on('grup_perjalanan')->cascadeOnDelete();
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });

        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->increments('id_pengeluaran');
            $table->unsignedInteger('id_perjalanan');
            $table->unsignedInteger('id_pembayar');
            $table->string('keterangan', 150);
            $table->decimal('nominal', 12, 2);
            $table->dateTime('tgl_pengeluaran');
            $table->foreign('id_perjalanan')->references('id_perjalanan')->on('grup_perjalanan')->cascadeOnDelete();
            $table->foreign('id_pembayar')->references('id_pengguna')->on('pengguna')->restrictOnDelete();
        });

        Schema::create('rincian_patungan', function (Blueprint $table) {
            $table->increments('id_patungan');
            $table->unsignedInteger('id_pengeluaran');
            $table->unsignedInteger('id_anggota');
            $table->decimal('nominal_bagian', 12, 2);
            $table->boolean('status_lunas')->default(false);
            $table->foreign('id_pengeluaran')->references('id_pengeluaran')->on('pengeluaran')->cascadeOnDelete();
            $table->foreign('id_anggota')->references('id_anggota')->on('anggota_grup')->cascadeOnDelete();
        });
    }

    private function migrateLegacyRecords(): void
    {
        if (!Schema::hasTable('legacy_passgo_records')) {
            return;
        }

        $modules = [];
        foreach (DB::table('legacy_passgo_records')->orderBy('created_at')->get(['module', 'id', 'data']) as $record) {
            $data = is_array($record->data) ? $record->data : json_decode((string) $record->data, true);
            if (is_array($data)) {
                $data['id'] = (string) $record->id;
                $modules[$record->module][] = $data;
            }
        }

        $usersByName = [];
        $usersByEmail = [];
        $makeUser = function (string $name, string $role = 'pengguna', ?string $email = null, ?string $phone = null) use (&$usersByName, &$usersByEmail): int {
            $name = trim($name) !== '' ? trim($name) : 'Pengguna PassGo';
            $email = trim((string) $email) !== '' ? trim((string) $email) : null;
            $key = mb_strtolower($name);
            if (isset($usersByName[$role . ':' . $key])) {
                return $usersByName[$role . ':' . $key];
            }
            if ($email && isset($usersByEmail[mb_strtolower($email)])) {
                return $usersByEmail[mb_strtolower($email)];
            }

            $id = DB::table('pengguna')->insertGetId([
                'nama_pengguna' => Str::limit($name, 150, ''),
                'kata_sandi' => password_hash(Str::random(48), PASSWORD_DEFAULT),
                'peran' => $role,
                'email' => $email,
                'no_telepon' => $phone ? Str::limit($phone, 30, '') : null,
            ], 'id_pengguna');
            $usersByName[$role . ':' . $key] = $id;
            if ($email) {
                $usersByEmail[mb_strtolower($email)] = $id;
            }
            return $id;
        };

        foreach ($modules['pengguna'] ?? [] as $row) {
            $makeUser((string) ($row['nama'] ?? ''), 'pengguna', $row['email'] ?? null, $row['telepon'] ?? null);
        }
        foreach ($modules['mitra-umkm'] ?? [] as $row) {
            $makeUser((string) ($row['nama'] ?? ''), 'vendor', $row['email'] ?? null, $row['telepon'] ?? null);
        }
        foreach ($modules['petugas-hub'] ?? [] as $row) {
            $makeUser((string) ($row['nama'] ?? ''), 'petugas', $row['email'] ?? null, $row['telepon'] ?? null);
        }
        foreach ($modules['pesanan'] ?? [] as $row) {
            $makeUser((string) ($row['pelanggan'] ?? ''), 'pengguna', $row['email'] ?? null, $row['telepon'] ?? null);
        }
        foreach ($modules['group-trip'] ?? [] as $row) {
            $makeUser((string) ($row['ketua'] ?? ''), 'pengguna');
        }
        foreach ($modules['trip-anggota'] ?? [] as $row) {
            $makeUser((string) ($row['pengguna'] ?? ''), 'pengguna');
        }
        foreach ($modules['pengeluaran-trip'] ?? [] as $row) {
            $makeUser((string) ($row['dibayar_oleh'] ?? ''), 'pengguna');
        }
        foreach ($modules['kas-trip'] ?? [] as $row) {
            $makeUser((string) ($row['pengguna'] ?? ''), 'pengguna');
        }
        foreach ($modules['tagihan-anggota'] ?? [] as $row) {
            $makeUser((string) ($row['dari'] ?? ''), 'pengguna');
            $makeUser((string) ($row['kepada'] ?? ''), 'pengguna');
        }
        $systemVendorId = $makeUser('PassGo', 'vendor', 'passgo-vendor@invalid.local');

        $locationsByName = [];
        $makeLocation = function (string $name, string $category, string $address = '') use (&$locationsByName): int {
            $name = trim($name) !== '' ? trim($name) : 'Lokasi PassGo';
            $category = strtoupper($category);
            $key = $category . ':' . mb_strtolower($name);
            if (isset($locationsByName[$key])) {
                return $locationsByName[$key];
            }
            $id = DB::table('lokasi')->insertGetId([
                'nama_lokasi' => Str::limit($name, 100, ''),
                'kategori' => in_array($category, ['WISATA', 'PICKUP', 'UMKM', 'KULINER'], true) ? $category : 'UMKM',
                'alamat' => trim($address) !== '' ? $address : null,
            ], 'id_lokasi');
            $locationsByName[$key] = $id;
            return $id;
        };

        foreach ($modules['wisata'] ?? [] as $row) {
            $makeLocation((string) ($row['nama'] ?? ''), 'WISATA', (string) ($row['lokasi'] ?? ''));
        }
        foreach ($modules['pickup-hub'] ?? [] as $row) {
            $makeLocation((string) ($row['nama'] ?? ''), 'PICKUP', (string) ($row['lokasi'] ?? ''));
        }
        foreach ($modules['mitra-umkm'] ?? [] as $row) {
            $makeLocation((string) ($row['nama'] ?? ''), 'UMKM');
        }
        foreach ($modules['menu-kuliner'] ?? [] as $row) {
            $makeLocation((string) ($row['mitra'] ?? 'Kuliner PassGo'), 'KULINER');
        }
        $defaultPickupId = $makeLocation('Pickup Digital PassGo', 'PICKUP', 'Pemesanan digital / tanpa pengambilan fisik');

        $locations = function (string $name, string $category) use (&$locationsByName, $makeLocation): int {
            $key = strtoupper($category) . ':' . mb_strtolower(trim($name));
            return $locationsByName[$key] ?? $makeLocation($name, $category);
        };

        $packagesByName = [];
        $makePackage = function (string $name, float $minimum, float $maximum, int $duration, string $description = '') use (&$packagesByName): int {
            $name = trim($name) !== '' ? trim($name) : 'Paket Anggaran PassGo';
            $key = mb_strtolower($name);
            if (isset($packagesByName[$key])) {
                return $packagesByName[$key];
            }
            $id = DB::table('paket_anggaran')->insertGetId([
                'nama_paket' => Str::limit($name, 100, ''),
                'anggaran_min' => max(0, $minimum),
                'anggaran_maks' => max($minimum, $maximum),
                'durasi_hari' => max(1, $duration),
                'deskripsi' => $description !== '' ? $description : null,
            ], 'id_paket');
            $packagesByName[$key] = $id;
            return $id;
        };

        $dateValue = function ($value, $fallback = null): ?string {
            if (trim((string) $value) === '') {
                return $fallback;
            }
            try {
                return Carbon::parse((string) $value)->format('Y-m-d H:i:s');
            } catch (Throwable) {
                return $fallback;
            }
        };
        $dateOnly = function ($value, ?string $fallback = null) use ($dateValue): string {
            return substr($dateValue($value, $fallback ? $fallback . ' 00:00:00' : now()->format('Y-m-d 00:00:00')), 0, 10);
        };

        foreach ($modules['group-trip'] ?? [] as $row) {
            $budget = (float) ($row['anggaran'] ?? 0);
            $makePackage(
                'Paket Anggaran ' . (string) ($row['nama'] ?? 'Trip'),
                $budget,
                $budget,
                1,
                'Paket anggaran yang dipetakan dari data perjalanan lama.'
            );
        }
        foreach ($modules['rencana-smart-budget'] ?? [] as $row) {
            $budget = (float) ($row['anggaran'] ?? 0);
            $makePackage(
                'Paket Anggaran ' . (string) ($row['gaya'] ?? 'Rencana'),
                $budget,
                $budget,
                (int) filter_var($row['durasi'] ?? 1, FILTER_SANITIZE_NUMBER_INT),
                (string) ($row['ringkasan'] ?? '')
            );
        }

        $productsByLegacyId = [];
        $productIdsByName = [];
        $makeProduct = function (string $module, array $row, int $vendorId, int $locationId, int $defaultStock = 1000) use (&$productsByLegacyId, &$productIdsByName): int {
            $legacyId = (string) ($row['id'] ?? '');
            $key = $module . ':' . $legacyId;
            if ($legacyId !== '' && isset($productsByLegacyId[$key])) {
                return $productsByLegacyId[$key];
            }
            $name = trim((string) ($row['nama'] ?? $row['nama_produk'] ?? 'Produk PassGo'));
            if ($name === '') {
                $name = 'Produk PassGo';
            }
            $id = DB::table('produk')->insertGetId([
                'id_vendor' => $vendorId,
                'id_lokasi' => $locationId,
                'nama_produk' => Str::limit($name, 100, ''),
                'harga' => max(0, (float) ($row['harga'] ?? 0)),
                'stok' => max(0, (int) ($row['stok'] ?? $row['kapasitas'] ?? $defaultStock)),
            ], 'id_produk');
            if ($legacyId !== '') {
                $productsByLegacyId[$key] = $id;
            }
            $productIdsByName[mb_strtolower($name)][] = $id;
            return $id;
        };

        $vendorFor = function (string $name, ?string $email = null) use ($makeUser): int {
            return $makeUser($name !== '' ? $name : 'PassGo', 'vendor', $email);
        };
        foreach ($modules['oleh-oleh'] ?? [] as $row) {
            $vendorName = (string) ($row['mitra'] ?? 'PassGo');
            $vendorRows = $modules['mitra-umkm'] ?? [];
            $vendorRow = collect($vendorRows)->first(fn ($vendor) => mb_strtolower((string) ($vendor['nama'] ?? '')) === mb_strtolower($vendorName));
            $vendorId = $vendorFor($vendorName, is_array($vendorRow) ? ($vendorRow['email'] ?? null) : null);
            $locationId = $locations($vendorName, 'UMKM');
            $makeProduct('oleh-oleh', $row, $vendorId, $locationId, 20);
        }
        foreach ($modules['paket-tiket'] ?? [] as $row) {
            $destinationName = (string) ($row['wisata'] ?? '');
            $locationId = $locations($destinationName, 'WISATA');
            $makeProduct('paket-tiket', $row, $systemVendorId, $locationId, 1000);
        }
        foreach ($modules['menu-kuliner'] ?? [] as $row) {
            $vendorName = (string) ($row['mitra'] ?? 'Kuliner PassGo');
            $makeProduct('menu-kuliner', $row, $vendorFor($vendorName), $locations($vendorName, 'KULINER'), 100);
        }
        foreach ($modules['wisata'] ?? [] as $row) {
            $destinationName = (string) ($row['nama'] ?? '');
            $hasTicket = false;
            foreach ($modules['paket-tiket'] ?? [] as $ticketRow) {
                if (mb_strtolower((string) ($ticketRow['wisata'] ?? '')) === mb_strtolower($destinationName)) {
                    $hasTicket = true;
                    break;
                }
            }
            if (!$hasTicket) {
                $makeProduct('fallback-ticket', [
                    'id' => 'fallback-' . (string) ($row['id'] ?? Str::uuid()),
                    'nama' => 'Tiket Masuk ' . $destinationName,
                    'harga' => (int) ($row['harga'] ?? 0),
                    'stok' => 1000,
                ], $systemVendorId, $locations($destinationName, 'WISATA'), 1000);
            }
        }

        $defaultUserId = $makeUser('Pengguna PassGo', 'pengguna');
        $userForName = function (string $name, string $role = 'pengguna') use (&$usersByName, $makeUser): int {
            $key = $role . ':' . mb_strtolower(trim($name));
            return $usersByName[$key] ?? $makeUser($name, $role);
        };

        foreach ($modules['smart-budget'] ?? [] as $row) {
            $tripName = (string) ($row['trip'] ?? 'Rencana perjalanan');
            $budget = (float) ($row['anggaran'] ?? 0);
            $makePackage('Paket Anggaran ' . $tripName, $budget, $budget, (int) ($row['durasi'] ?? 1), 'Rencana anggaran perjalanan.');
        }

        $groupsByName = [];
        foreach ($modules['group-trip'] ?? [] as $row) {
            $name = (string) ($row['nama'] ?? 'Trip PassGo');
            $start = $dateOnly($row['tanggal'] ?? null);
            $packageId = $packagesByName[mb_strtolower('Paket Anggaran ' . $name)] ?? null;
            $id = DB::table('grup_perjalanan')->insertGetId([
                'id_pembuat' => $userForName((string) ($row['ketua'] ?? ''), 'pengguna'),
                'id_paket' => $packageId,
                'nama_perjalanan' => Str::limit($name, 100, ''),
                'total_anggaran' => max(0, (float) ($row['anggaran'] ?? 0)),
                'tanggal_mulai' => $start,
                'tanggal_selesai' => $start,
            ], 'id_perjalanan');
            $groupsByName[mb_strtolower($name)] = $id;
        }
        $groupForName = function (string $name) use (&$groupsByName, $userForName): int {
            $key = mb_strtolower(trim($name));
            if (isset($groupsByName[$key])) {
                return $groupsByName[$key];
            }
            $userId = $userForName('Pengguna PassGo');
            $today = now()->toDateString();
            $id = DB::table('grup_perjalanan')->insertGetId([
                'id_pembuat' => $userId,
                'nama_perjalanan' => Str::limit($name !== '' ? $name : 'Trip PassGo', 100, ''),
                'total_anggaran' => 0,
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ], 'id_perjalanan');
            $groupsByName[$key] = $id;
            return $id;
        };

        $membersByLegacyId = [];
        foreach ($modules['trip-anggota'] ?? [] as $row) {
            $groupName = (string) ($row['trip'] ?? '');
            $userName = (string) ($row['pengguna'] ?? '');
            $groupId = $groupForName($groupName);
            $userId = $userForName($userName);
            $memberId = DB::table('anggota_grup')->insertGetId([
                'id_perjalanan' => $groupId,
                'id_pengguna' => $userId,
                'status' => in_array(($row['status'] ?? ''), ['Aktif', 'Keluar'], true) ? $row['status'] : 'Aktif',
            ], 'id_anggota');
            $membersByLegacyId[(string) ($row['id'] ?? '')] = $memberId;
        }
        foreach ($groupsByName as $groupName => $groupId) {
            $groupRow = collect($modules['group-trip'] ?? [])->first(fn ($item) => mb_strtolower((string) ($item['nama'] ?? '')) === $groupName);
            $leaderName = (string) ($groupRow['ketua'] ?? '');
            if ($leaderName !== '') {
                $leaderId = $userForName($leaderName);
                $exists = DB::table('anggota_grup')->where('id_perjalanan', $groupId)->where('id_pengguna', $leaderId)->exists();
                if (!$exists) {
                    $membersByLegacyId['leader:' . $groupId] = DB::table('anggota_grup')->insertGetId([
                        'id_perjalanan' => $groupId,
                        'id_pengguna' => $leaderId,
                        'status' => 'Aktif',
                    ], 'id_anggota');
                }
            }
        }

        $expensesByName = [];
        foreach ($modules['pengeluaran-trip'] ?? [] as $row) {
            $groupId = $groupForName((string) ($row['trip'] ?? ''));
            $name = (string) ($row['nama'] ?? $row['catatan'] ?? 'Pengeluaran PassGo');
            $expenseId = DB::table('pengeluaran')->insertGetId([
                'id_perjalanan' => $groupId,
                'id_pembayar' => $userForName((string) ($row['dibayar_oleh'] ?? '')),
                'keterangan' => Str::limit($name, 150, ''),
                'nominal' => max(0, (float) ($row['nominal'] ?? 0)),
                'tgl_pengeluaran' => $dateValue($row['tanggal'] ?? null, now()->format('Y-m-d H:i:s')),
            ], 'id_pengeluaran');
            $expensesByName[mb_strtolower($name)] = $expenseId;
        }

        foreach ($modules['tagihan-anggota'] ?? [] as $row) {
            $groupId = $groupForName((string) ($row['trip'] ?? ''));
            $expenseName = mb_strtolower((string) ($row['pengeluaran'] ?? ''));
            $expenseId = $expensesByName[$expenseName] ?? null;
            if (!$expenseId) {
                $expenseId = DB::table('pengeluaran')->insertGetId([
                    'id_perjalanan' => $groupId,
                    'id_pembayar' => $userForName((string) ($row['kepada'] ?? '')),
                    'keterangan' => Str::limit((string) ($row['pengeluaran'] ?? 'Pengeluaran lama'), 150, ''),
                    'nominal' => max(0, (float) ($row['nominal'] ?? 0)),
                    'tgl_pengeluaran' => $dateValue($row['tanggal'] ?? null, now()->format('Y-m-d H:i:s')),
                ], 'id_pengeluaran');
                $expensesByName[$expenseName] = $expenseId;
            }
            $memberUserId = $userForName((string) ($row['dari'] ?? ''));
            $memberId = DB::table('anggota_grup')->where('id_perjalanan', $groupId)->where('id_pengguna', $memberUserId)->value('id_anggota');
            if (!$memberId) {
                $memberId = DB::table('anggota_grup')->insertGetId([
                    'id_perjalanan' => $groupId,
                    'id_pengguna' => $memberUserId,
                    'status' => 'Aktif',
                ], 'id_anggota');
            }
            DB::table('rincian_patungan')->insert([
                'id_pengeluaran' => $expenseId,
                'id_anggota' => $memberId,
                'nominal_bagian' => max(0, (float) ($row['nominal'] ?? 0)),
                'status_lunas' => in_array(mb_strtoupper((string) ($row['status'] ?? '')), ['LUNAS', 'DIBAYAR'], true),
            ]);
        }

        $userByEmail = [];
        foreach (DB::table('pengguna')->whereNotNull('email')->get(['id_pengguna', 'email']) as $user) {
            $userByEmail[mb_strtolower($user->email)] = $user->id_pengguna;
        }
        $getOrderUser = function (array $row) use ($userByEmail, $userForName): int {
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
            return $email !== '' && isset($userByEmail[$email])
                ? (int) $userByEmail[$email]
                : $userForName((string) ($row['pelanggan'] ?? ''));
        };

        $legacyOrderIds = [];
        foreach ($modules['pesanan'] ?? [] as $row) {
            $status = (string) ($row['status'] ?? 'Menunggu Pembayaran');
            if ($status === 'Terkonfirmasi' || $status === 'Berhasil' || $status === 'Lunas') {
                $status = 'Dibayar';
            }
            if (!in_array($status, [
                'Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dibayar', 'Diproses',
                'Siap Diambil', 'Selesai', 'Dibatalkan', 'Kedaluwarsa',
            ], true)) {
                $status = 'Menunggu Pembayaran';
            }
            $pickupName = trim((string) ($row['pickup_hub'] ?? ''));
            $pickupId = $pickupName !== ''
                ? $locations($pickupName, 'PICKUP')
                : $defaultPickupId;
            $requestedQr = trim((string) ($row['trx_code'] ?? $row['kode'] ?? ''));
            $qr = $requestedQr !== '' ? Str::limit($requestedQr, 64, '') : 'PG-' . strtoupper(Str::random(20));
            if (DB::table('pesanan')->where('kode_qr_ambil', $qr)->exists()) {
                $qr = 'PG-' . strtoupper(Str::random(24));
            }
            $orderId = DB::table('pesanan')->insertGetId([
                'id_pengguna' => $getOrderUser($row),
                'id_titik_pickup' => $pickupId,
                'id_petugas_verif' => null,
                'tanggal_pesan' => $dateValue($row['tanggal'] ?? null, now()->format('Y-m-d H:i:s')),
                'tanggal_ambil' => $dateValue($row['batas_pengambilan'] ?? null),
                'status_pesanan' => $status,
                'total_bayar' => max(0, (float) ($row['total'] ?? 0)),
                'kode_qr_ambil' => $qr,
                'waktu_verifikasi' => $dateValue($row['pembayaran_terverifikasi_pada'] ?? null),
            ], 'id_pesanan');
            $legacyOrderIds[(string) ($row['id'] ?? '')] = $orderId;

            $items = $row['items'] ?? [];
            if (is_array($items) && $items !== []) {
                foreach ($items as $item) {
                    $type = (string) ($item['type'] ?? '');
                    $legacyProductId = (string) ($item['id'] ?? '');
                    $productId = $productsByLegacyId[$type . ':' . $legacyProductId] ?? null;
                    if (!$productId) {
                        $productId = $this->findProductForLegacyItem(
                            (string) ($item['nama'] ?? ''),
                            $productIdsByName,
                            $makeProduct,
                            $systemVendorId,
                            $locations
                        );
                    }
                    $quantity = max(1, (int) ($item['quantity'] ?? 1));
                    $price = max(0, (float) ($item['harga'] ?? 0));
                    DB::table('detail_pesanan')->insert([
                        'id_pesanan' => $orderId,
                        'id_produk' => $productId,
                        'jumlah' => $quantity,
                        'harga_satuan' => $price,
                        'subtotal' => max(0, (float) ($item['subtotal'] ?? $price * $quantity)),
                    ]);
                }
            } else {
                $itemName = trim((string) ($row['item'] ?? ''));
                if ($itemName !== '') {
                    $productId = $this->findProductForLegacyItem($itemName, $productIdsByName, $makeProduct, $systemVendorId, $locations);
                    $total = max(0, (float) ($row['total'] ?? 0));
                    DB::table('detail_pesanan')->insert([
                        'id_pesanan' => $orderId,
                        'id_produk' => $productId,
                        'jumlah' => 1,
                        'harga_satuan' => $total,
                        'subtotal' => $total,
                    ]);
                }
            }
        }

        if (DB::table('lokasi')->where('kategori', 'PICKUP')->count() === 0) {
            $makeLocation('Pickup Digital PassGo', 'PICKUP', 'Pemesanan digital / tanpa pengambilan fisik');
        }
        if (!DB::table('pengguna')->where('peran', 'admin')->exists()) {
            $makeUser('Admin PassGo', 'admin');
        }
        if (DB::table('grup_perjalanan')->count() === 0) {
            $defaultUserId = $defaultUserId ?: $makeUser('Pengguna PassGo');
            $today = now()->toDateString();
            $groupId = DB::table('grup_perjalanan')->insertGetId([
                'id_pembuat' => $defaultUserId,
                'nama_perjalanan' => 'Trip PassGo',
                'total_anggaran' => 0,
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ], 'id_perjalanan');
            DB::table('anggota_grup')->insert([
                'id_perjalanan' => $groupId,
                'id_pengguna' => $defaultUserId,
                'status' => 'Aktif',
            ]);
        }
    }

    private function findProductForLegacyItem(
        string $name,
        array &$productIdsByName,
        Closure $makeProduct,
        int $systemVendorId,
        Closure $locations
    ): int {
        $normalized = mb_strtolower(trim($name));
        if (isset($productIdsByName[$normalized][0])) {
            return (int) $productIdsByName[$normalized][0];
        }

        $destinationName = 'Lokasi PassGo';
        foreach (DB::table('lokasi')->where('kategori', 'WISATA')->get(['nama_lokasi']) as $location) {
            if (str_contains($normalized, mb_strtolower($location->nama_lokasi))) {
                $destinationName = $location->nama_lokasi;
                break;
            }
        }

        return $makeProduct(
            'legacy-order-item',
            ['id' => (string) Str::uuid(), 'nama' => $name !== '' ? $name : 'Item pesanan lama', 'harga' => 0, 'stok' => 0],
            $systemVendorId,
            $locations($destinationName, 'WISATA'),
            0
        );
    }
};
