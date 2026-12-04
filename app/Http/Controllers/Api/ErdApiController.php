<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ErdApiController extends Controller
{
    public function ping(): JsonResponse
    {
        DB::connection()->getPdo();

        return response()->json([
            'connected' => true,
            'database' => DB::connection()->getDatabaseName(),
            'entities' => 11,
            'message' => 'PassGo menggunakan tabel relasional ERD.',
        ]);
    }

    public function records(string $module): JsonResponse
    {
        $allowed = ['wisata', 'paket-tiket', 'menu-kuliner', 'oleh-oleh', 'pickup-hub', 'paket-anggaran'];
        abort_unless(in_array($module, $allowed, true), 404, 'Katalog tidak ditemukan.');

        if ($module === 'paket-anggaran') {
            $packages = DB::table('paket_anggaran')->orderBy('nama_paket')->get();
            $itineraries = DB::table('lokasi_paket')
                ->join('lokasi', 'lokasi_paket.id_lokasi', '=', 'lokasi.id_lokasi')
                ->orderBy('lokasi_paket.hari_ke')
                ->orderBy('lokasi.nama_lokasi')
                ->get([
                    'lokasi_paket.id_paket',
                    'lokasi_paket.hari_ke',
                    'lokasi.id_lokasi',
                    'lokasi.nama_lokasi',
                    'lokasi.alamat',
                ])
                ->groupBy('id_paket');
            $items = $packages->map(function ($package) use ($itineraries) {
                $route = $itineraries->get($package->id_paket, collect())
                    ->map(fn ($stop) => [
                        'id_lokasi' => (string) $stop->id_lokasi,
                        'nama' => $stop->nama_lokasi,
                        'alamat' => $stop->alamat ?? '',
                        'hari_ke' => (int) $stop->hari_ke,
                    ])
                    ->values();

                return [
                    'id' => (string) $package->id_paket,
                    'nama' => $package->nama_paket,
                    'anggaran_min' => (float) $package->anggaran_min,
                    'anggaran_maks' => (float) $package->anggaran_maks,
                    'durasi_hari' => (int) $package->durasi_hari,
                    'deskripsi' => $package->deskripsi ?? '',
                    'rute' => $route,
                ];
            })->values();
        } elseif ($module === 'wisata' || $module === 'pickup-hub') {
            $category = $module === 'wisata' ? 'WISATA' : 'PICKUP';
            $items = DB::table('lokasi')
                ->where('kategori', $category)
                ->when($category === 'WISATA', fn ($query) => $query->where('nama_lokasi', '!=', 'Lokasi PassGo'))
                ->orderBy('nama_lokasi')
                ->get()
                ->map(function ($location) use ($category) {
                    $ticketPrice = $category === 'WISATA'
                        ? DB::table('produk')->where('id_lokasi', $location->id_lokasi)->where('stok', '>', 0)->min('harga')
                        : null;
                    return [
                        'id' => (string) $location->id_lokasi,
                        'nama' => $location->nama_lokasi,
                        'lokasi' => $location->alamat ?? '',
                        'harga' => $ticketPrice ?? 0,
                        'rating' => '',
                        'tag' => $category === 'WISATA' ? 'Destinasi PassGo' : 'Pickup PassGo',
                        'jam' => '',
                        'deskripsi' => '',
                        'gambar' => $this->catalogImageUrl($location->gambar ?? null),
                        'status' => 'Aktif',
                    ];
                })
                ->values();
        } else {
            $category = match ($module) {
                'paket-tiket' => 'WISATA',
                'menu-kuliner' => 'KULINER',
                default => 'UMKM',
            };
            $items = DB::table('produk')
                ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
                ->join('pengguna', 'produk.id_vendor', '=', 'pengguna.id_pengguna')
                ->where('lokasi.kategori', $category)
                ->when($module === 'paket-tiket', fn ($query) => $query->where('lokasi.nama_lokasi', '!=', 'Lokasi PassGo'))
                ->where('produk.stok', '>', 0)
                ->orderBy('produk.nama_produk')
                ->get([
                    'produk.id_produk',
                    'produk.nama_produk',
                    'produk.harga',
                    'produk.stok',
                    'produk.kapasitas_orang',
                    'produk.gambar',
                    'produk.id_lokasi',
                    'lokasi.nama_lokasi',
                    'pengguna.nama_pengguna',
                ])
                ->map(function ($product) use ($module) {
                    return [
                        'id' => (string) $product->id_produk,
                        'nama' => $product->nama_produk,
                        'wisata' => $module === 'paket-tiket' ? $product->nama_lokasi : '',
                        'destinasi_id' => (string) $product->id_lokasi,
                        'mitra' => $product->nama_pengguna,
                        'kategori' => $module === 'menu-kuliner' ? 'Kuliner' : 'Produk PassGo',
                        'harga' => (float) $product->harga,
                        'stok' => (int) $product->stok,
                        'kapasitas_orang' => (int) $product->kapasitas_orang,
                        'kapasitas' => (int) $product->kapasitas_orang,
                        'satuan' => $module === 'paket-tiket' ? 'paket' : 'item',
                        'gambar' => $this->catalogImageUrl($product->gambar ?? null),
                        'status' => 'Aktif',
                    ];
                })
                ->values();
        }

        return response()->json([
            'success' => true,
            'module' => $module,
            'items' => $items,
        ]);
    }

    private function catalogImageUrl(?string $path): string
    {
        return $path ? Storage::disk('public')->url($path) : '';
    }

    public function createTrip(Request $request): JsonResponse
    {
        $userId = (int) $request->session()->get('passgo_frontoffice_user_id');
        abort_unless($userId > 0, 401, 'Masuk ke akun PassGo sebelum membuat rencana trip.');

        $validated = $request->validate([
            'nama_perjalanan' => 'required|string|max:100',
            'id_paket' => 'nullable|integer|exists:paket_anggaran,id_paket',
            'total_anggaran' => 'required|numeric|min:0|max:9999999999.99',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ]);

        $trip = DB::transaction(function () use ($validated, $userId) {
            $creator = DB::table('pengguna')
                ->where('id_pengguna', $userId)
                ->where('peran', 'pengguna')
                ->lockForUpdate()
                ->first(['id_pengguna', 'nama_pengguna']);
            abort_unless($creator, 401, 'Akun PassGo tidak ditemukan. Silakan masuk kembali.');

            $package = null;
            if (!empty($validated['id_paket'])) {
                $package = DB::table('paket_anggaran')
                    ->where('id_paket', $validated['id_paket'])
                    ->first();
                if (!$package
                    || $validated['total_anggaran'] < $package->anggaran_min
                    || $validated['total_anggaran'] > $package->anggaran_maks) {
                    throw ValidationException::withMessages([
                        'total_anggaran' => 'Anggaran harus berada dalam rentang paket yang dipilih.',
                    ]);
                }
            }

            $tripId = (int) DB::table('grup_perjalanan')->insertGetId([
                'id_pembuat' => $creator->id_pengguna,
                'id_paket' => $package->id_paket ?? null,
                'nama_perjalanan' => trim($validated['nama_perjalanan']),
                'total_anggaran' => $validated['total_anggaran'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
            ], 'id_perjalanan');

            DB::table('anggota_grup')->insert([
                'id_perjalanan' => $tripId,
                'id_pengguna' => $creator->id_pengguna,
                'status' => 'Aktif',
            ]);

            return [
                'id' => (string) $tripId,
                'nama' => trim($validated['nama_perjalanan']),
                'pembuat' => $creator->nama_pengguna,
                'paket' => $package->nama_paket ?? null,
                'id_paket' => $package->id_paket ?? null,
                'total_anggaran' => (float) $validated['total_anggaran'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'rute' => $package
                    ? DB::table('lokasi_paket')
                        ->join('lokasi', 'lokasi_paket.id_lokasi', '=', 'lokasi.id_lokasi')
                        ->where('lokasi_paket.id_paket', $package->id_paket)
                        ->orderBy('lokasi_paket.hari_ke')
                        ->get(['lokasi.id_lokasi', 'lokasi.nama_lokasi', 'lokasi_paket.hari_ke'])
                        ->map(fn ($stop) => [
                            'id_lokasi' => (string) $stop->id_lokasi,
                            'nama' => $stop->nama_lokasi,
                            'hari_ke' => (int) $stop->hari_ke,
                        ])->all()
                    : [],
                'status_pemesanan' => 'Belum dipesan',
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Rencana perjalanan tersimpan ke database PassGo.',
            'trip' => $trip,
        ], 201);
    }

    public function trips(Request $request): JsonResponse
    {
        $userId = (int) $request->session()->get('passgo_frontoffice_user_id');
        $userExists = $userId > 0 && DB::table('pengguna')
            ->where('id_pengguna', $userId)
            ->where('peran', 'pengguna')
            ->exists();
        abort_unless($userExists, 401, 'Masuk ke akun PassGo untuk melihat rencana trip.');

        $tripRows = DB::table('grup_perjalanan as perjalanan')
            ->leftJoin('paket_anggaran as paket', 'perjalanan.id_paket', '=', 'paket.id_paket')
            ->where('perjalanan.id_pembuat', $userId)
            ->orderByDesc('perjalanan.id_perjalanan')
            ->limit(20)
            ->get([
                'perjalanan.id_perjalanan as id',
                'perjalanan.nama_perjalanan as nama',
                'perjalanan.id_paket',
                'paket.nama_paket as paket',
                'perjalanan.total_anggaran',
                'perjalanan.tanggal_mulai',
                'perjalanan.tanggal_selesai',
            ]);
        $tripIds = $tripRows->pluck('id')->all();
        $packageIds = $tripRows->pluck('id_paket')->filter()->unique()->values()->all();
        $routes = $packageIds
            ? DB::table('lokasi_paket')
                ->join('lokasi', 'lokasi_paket.id_lokasi', '=', 'lokasi.id_lokasi')
                ->whereIn('lokasi_paket.id_paket', $packageIds)
                ->orderBy('lokasi_paket.hari_ke')
                ->get([
                    'lokasi_paket.id_paket',
                    'lokasi_paket.hari_ke',
                    'lokasi.id_lokasi',
                    'lokasi.nama_lokasi',
                ])
                ->groupBy('id_paket')
            : collect();
        $latestOrders = $tripIds
            ? DB::table('pesanan')
                ->whereIn('id_perjalanan', $tripIds)
                ->orderByDesc('id_pesanan')
                ->get(['id_perjalanan', 'id_pesanan', 'kode_qr_ambil', 'status_pesanan'])
                ->unique('id_perjalanan')
                ->keyBy('id_perjalanan')
            : collect();

        $trips = $tripRows->map(static function (object $trip) use ($routes, $latestOrders): array {
            $order = $latestOrders->get($trip->id);
            $status = $order->status_pesanan ?? 'Belum dipesan';
            if (in_array($status, ['Dibayar', 'Diproses', 'Siap Diambil', 'Selesai'], true)) {
                $status = 'Lunas';
            }

            return [
                'id' => (string) $trip->id,
                'nama' => $trip->nama,
                'id_paket' => $trip->id_paket ? (string) $trip->id_paket : null,
                'paket' => $trip->paket,
                'total_anggaran' => (float) $trip->total_anggaran,
                'tanggal_mulai' => $trip->tanggal_mulai,
                'tanggal_selesai' => $trip->tanggal_selesai,
                'rute' => $routes->get($trip->id_paket, collect())
                    ->map(fn ($stop) => [
                        'id_lokasi' => (string) $stop->id_lokasi,
                        'nama' => $stop->nama_lokasi,
                        'hari_ke' => (int) $stop->hari_ke,
                    ])->values()->all(),
                'status_pemesanan' => $status,
                'kode_pesanan' => $order->kode_qr_ambil ?? null,
            ];
        });

        return response()->json([
            'success' => true,
            'items' => $trips,
        ]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $userId = (int) $request->session()->get('passgo_frontoffice_user_id');
        abort_unless($userId > 0, 401, 'Masuk ke akun PassGo sebelum membuat pesanan.');

        $validated = $request->validate([
            'nama' => 'required|string|max:120',
            'telepon' => 'required|string|max:30',
            'email' => [
                'nullable',
                'email',
                'max:190',
                Rule::unique('pengguna', 'email')->ignore($userId, 'id_pengguna'),
            ],
            'pickup_hub' => 'nullable|integer|min:1',
            'tanggal_kunjungan' => 'nullable|date|after_or_equal:today',
            'id_perjalanan' => 'nullable|integer|min:1',
            'items' => 'required|array|min:1|max:20',
            'items.*.type' => 'required|in:paket-tiket,oleh-oleh',
            'items.*.id' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1|max:20',
        ]);

        $order = DB::transaction(function () use ($validated, $userId) {
            $user = DB::table('pengguna')
                ->where('id_pengguna', $userId)
                ->where('peran', 'pengguna')
                ->lockForUpdate()
                ->first(['id_pengguna']);
            abort_unless($user, 401, 'Akun PassGo tidak ditemukan. Silakan masuk kembali.');
            $userUpdate = [
                'nama_pengguna' => trim($validated['nama']),
                'no_telepon' => trim($validated['telepon']),
            ];
            if (!empty($validated['email'])) {
                $userUpdate['email'] = mb_strtolower(trim($validated['email']));
            }
            DB::table('pengguna')->where('id_pengguna', $userId)->update($userUpdate);

            $hasTickets = collect($validated['items'])->contains(fn ($item) => $item['type'] === 'paket-tiket');
            $hasSouvenirs = collect($validated['items'])->contains(fn ($item) => $item['type'] === 'oleh-oleh');
            if ($hasTickets && empty($validated['tanggal_kunjungan']) && empty($validated['id_perjalanan'])) {
                throw ValidationException::withMessages([
                    'tanggal_kunjungan' => 'Pilih tanggal kunjungan untuk membeli tiket wisata.',
                ]);
            }

            $trip = null;
            $visitDate = $validated['tanggal_kunjungan'] ?? null;
            $routeLocationIds = [];
            if (!empty($validated['id_perjalanan'])) {
                if (!$hasTickets || $hasSouvenirs) {
                    throw ValidationException::withMessages([
                        'id_perjalanan' => 'Booking Trip Bareng hanya dapat berisi tiket wisata.',
                    ]);
                }

                $trip = DB::table('grup_perjalanan')
                    ->where('id_perjalanan', $validated['id_perjalanan'])
                    ->where('id_pembuat', $userId)
                    ->lockForUpdate()
                    ->first(['id_perjalanan', 'id_paket', 'tanggal_mulai']);
                if (!$trip || !$trip->id_paket) {
                    throw ValidationException::withMessages([
                        'id_perjalanan' => 'Trip ini tidak ditemukan, bukan milik akunmu, atau belum memiliki rute paket.',
                    ]);
                }

                $hasExistingBooking = DB::table('pesanan')
                    ->where('id_perjalanan', $trip->id_perjalanan)
                    ->whereNotIn('status_pesanan', ['Dibatalkan', 'Kedaluwarsa'])
                    ->exists();
                if ($hasExistingBooking) {
                    throw ValidationException::withMessages([
                        'id_perjalanan' => 'Trip ini sudah memiliki booking aktif. Periksa status pesanan di menu Trip Bareng.',
                    ]);
                }

                $routeLocationIds = DB::table('lokasi_paket')
                    ->where('id_paket', $trip->id_paket)
                    ->pluck('id_lokasi')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                if (!$routeLocationIds) {
                    throw ValidationException::withMessages([
                        'id_perjalanan' => 'Rute trip belum memiliki destinasi. Lengkapi Lokasi Paket di dashboard admin.',
                    ]);
                }
                $visitDate = $trip->tanggal_mulai;
            }

            $pickup = null;
            if ($hasSouvenirs) {
                $pickup = DB::table('lokasi')
                    ->where('kategori', 'PICKUP')
                    ->where('id_lokasi', $validated['pickup_hub'] ?? null)
                    ->first(['id_lokasi']);
                if (!$pickup) {
                    throw ValidationException::withMessages([
                        'pickup_hub' => 'Pilih titik pickup untuk mengambil produk oleh-oleh.',
                    ]);
                }
            }

            $lines = [];
            $total = 0;
            foreach ($validated['items'] as $item) {
                $expectedCategory = $item['type'] === 'paket-tiket' ? 'WISATA' : 'UMKM';
                $product = DB::table('produk')
                    ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
                    ->where('produk.id_produk', $item['id'])
                    ->where('lokasi.kategori', $expectedCategory)
                    ->lockForUpdate()
                    ->first([
                        'produk.id_produk',
                        'produk.nama_produk',
                        'produk.harga',
                        'produk.stok',
                        'produk.kapasitas_orang',
                        'produk.id_lokasi',
                    ]);

                $quantity = (int) $item['quantity'];
                if (!$product || (int) $product->stok < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Item sudah tidak tersedia atau stoknya tidak mencukupi.',
                    ]);
                }
                if ($trip && !in_array((int) $product->id_lokasi, $routeLocationIds, true)) {
                    throw ValidationException::withMessages([
                        'items' => 'Tiket booking Trip Bareng harus berasal dari destinasi pada rute paket trip.',
                    ]);
                }

                $price = (float) $product->harga;
                $subtotal = $price * $quantity;
                $total += $subtotal;
                if ($total > 2000000000) {
                    throw ValidationException::withMessages([
                        'items' => 'Total pesanan melebihi batas pemrosesan.',
                    ]);
                }

                DB::table('produk')
                    ->where('id_produk', $product->id_produk)
                    ->decrement('stok', $quantity);
                $lines[] = [
                    'id_produk' => (int) $product->id_produk,
                    'nama' => $product->nama_produk,
                    'quantity' => $quantity,
                    'harga' => $price,
                    'jumlah_orang' => $item['type'] === 'paket-tiket' ? (int) $product->kapasitas_orang : 1,
                    'total_orang' => $item['type'] === 'paket-tiket' ? (int) $product->kapasitas_orang * $quantity : null,
                    'subtotal' => $subtotal,
                ];
            }

            $orderCode = 'PG-' . now()->format('ymd') . '-' . Str::upper(Str::random(10));
            $orderId = DB::table('pesanan')->insertGetId([
                'id_pengguna' => $user->id_pengguna,
                'id_titik_pickup' => $pickup->id_lokasi ?? null,
                'id_perjalanan' => $trip->id_perjalanan ?? null,
                'id_petugas_verif' => null,
                'tanggal_pesan' => now(),
                'tanggal_ambil' => null,
                'tanggal_kunjungan' => $visitDate,
                'status_pesanan' => 'Menunggu Pembayaran',
                'total_bayar' => $total,
                'kode_qr_ambil' => $orderCode,
                'waktu_verifikasi' => null,
            ], 'id_pesanan');

            foreach ($lines as $line) {
                DB::table('detail_pesanan')->insert([
                    'id_pesanan' => $orderId,
                    'id_produk' => $line['id_produk'],
                    'jumlah' => $line['quantity'],
                    'jumlah_orang' => $line['jumlah_orang'],
                    'harga_satuan' => $line['harga'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            return [
                'id' => (string) $orderId,
                'kode' => $orderCode,
                'pelanggan' => $validated['nama'],
                'item' => implode(', ', array_map(
                    fn ($line) => $line['nama'] . ' x' . $line['quantity']
                        . ($line['total_orang'] ? ' (' . $line['total_orang'] . ' orang)' : ''),
                    $lines
                )),
                'items' => $lines,
                'id_perjalanan' => $trip->id_perjalanan ?? null,
                'tanggal_kunjungan' => $visitDate,
                'total' => $total,
                'status' => 'Menunggu Pembayaran',
                'tanggal' => now()->format('d M Y H:i'),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Pesanan tersimpan pada tabel relasional. Selesaikan pembayaran dan tunggu verifikasi admin.',
            'order' => $order,
        ], 201);
    }

    public function paymentNotice(string $code): JsonResponse
    {
        $status = DB::transaction(function () use ($code) {
            $order = DB::table('pesanan')->where('kode_qr_ambil', $code)->lockForUpdate()->first();
            abort_unless($order, 404, 'Pesanan tidak ditemukan.');
            abort_unless(
                in_array($order->status_pesanan, ['Menunggu Pembayaran', 'Menunggu Verifikasi'], true),
                409,
                'Status pesanan tidak dapat meminta verifikasi pembayaran.'
            );
            if ($order->status_pesanan === 'Menunggu Pembayaran') {
                DB::table('pesanan')->where('id_pesanan', $order->id_pesanan)->update([
                    'status_pesanan' => 'Menunggu Verifikasi',
                ]);
                return 'Menunggu Verifikasi';
            }
            return $order->status_pesanan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pemberitahuan diterima. Admin perlu memeriksa pembayaran secara manual.',
            'status' => $status,
        ]);
    }

    public function orderStatus(string $code): JsonResponse
    {
        $status = DB::table('pesanan')->where('kode_qr_ambil', $code)->value('status_pesanan');
        abort_unless($status, 404, 'Pesanan tidak ditemukan.');

        return response()->json(['success' => true, 'status' => $status]);
    }
}
