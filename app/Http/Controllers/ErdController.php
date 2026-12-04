<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ErdController extends Controller
{
    private const ORDER_STATUSES = [
        'Menunggu Pembayaran',
        'Menunggu Verifikasi',
        'Dibayar',
        'Diproses',
        'Siap Diambil',
        'Selesai',
        'Dibatalkan',
        'Kedaluwarsa',
    ];

    private const MODULES = [
        'wisata' => [
            'label' => 'Lokasi Wisata',
            'table' => 'lokasi',
            'key' => 'id_lokasi',
            'category' => 'WISATA',
            'fields' => [
                'nama_lokasi' => 'Nama lokasi',
                'alamat' => 'Alamat',
                'harga_tiket' => 'Harga tiket utama (Rp)',
                'stok_tiket' => 'Stok tiket utama',
                'gambar' => 'Foto destinasi',
            ],
        ],
        'pickup-hub' => [
            'label' => 'Titik Pickup',
            'table' => 'lokasi',
            'key' => 'id_lokasi',
            'category' => 'PICKUP',
            'fields' => ['nama_lokasi' => 'Nama titik pickup', 'alamat' => 'Alamat'],
        ],
        'paket-anggaran' => [
            'label' => 'Paket Anggaran',
            'table' => 'paket_anggaran',
            'key' => 'id_paket',
            'fields' => [
                'nama_paket' => 'Nama paket',
                'anggaran_min' => 'Anggaran minimum (Rp)',
                'anggaran_maks' => 'Anggaran maksimum (Rp)',
                'durasi_hari' => 'Durasi (hari)',
                'deskripsi' => 'Deskripsi',
            ],
        ],
        'lokasi-paket' => [
            'label' => 'Lokasi Paket',
            'table' => 'lokasi_paket',
            'key' => 'id_lokasi_paket',
            'fields' => ['id_paket' => 'Paket anggaran', 'id_lokasi' => 'Lokasi', 'hari_ke' => 'Hari ke'],
        ],
        'produk' => [
            'label' => 'Produk',
            'table' => 'produk',
            'key' => 'id_produk',
            'fields' => [
                'id_vendor' => 'Vendor (ID pengguna)',
                'id_lokasi' => 'Lokasi',
                'nama_produk' => 'Nama produk/tiket',
                'harga' => 'Harga (Rp)',
                'stok' => 'Stok',
                'gambar' => 'Foto produk',
            ],
        ],
        'oleh-oleh' => [
            'label' => 'Produk Oleh-Oleh',
            'table' => 'produk',
            'key' => 'id_produk',
            'category' => 'UMKM',
            'fields' => [
                'id_vendor' => 'Vendor',
                'id_lokasi' => 'Lokasi vendor',
                'nama_produk' => 'Nama produk',
                'harga' => 'Harga (Rp)',
                'stok' => 'Stok',
                'gambar' => 'Foto produk',
            ],
        ],
        'paket-tiket' => [
            'label' => 'Produk Tiket',
            'table' => 'produk',
            'key' => 'id_produk',
            'category' => 'WISATA',
            'fields' => [
                'id_lokasi' => 'Destinasi',
                'nama_produk' => 'Nama tiket',
                'harga' => 'Harga (Rp)',
                'stok' => 'Stok paket',
                'kapasitas_orang' => 'Jumlah orang per paket',
                'gambar' => 'Foto paket tiket',
            ],
        ],
        'group-trip' => [
            'label' => 'Grup Perjalanan',
            'table' => 'grup_perjalanan',
            'key' => 'id_perjalanan',
            'fields' => [
                'id_pembuat' => 'Pembuat (ID pengguna)',
                'id_paket' => 'Paket anggaran',
                'nama_perjalanan' => 'Nama perjalanan',
                'total_anggaran' => 'Total anggaran (Rp)',
                'tanggal_mulai' => 'Tanggal mulai',
                'tanggal_selesai' => 'Tanggal selesai',
            ],
        ],
        'pengguna' => [
            'label' => 'Pengguna',
            'table' => 'pengguna',
            'key' => 'id_pengguna',
            'fields' => [
                'username' => 'Username',
                'nama_pengguna' => 'Nama pengguna',
                'kata_sandi' => 'Kata sandi (hash otomatis)',
                'peran' => 'Peran',
                'email' => 'Email',
                'no_telepon' => 'Nomor telepon',
            ],
        ],
        'pesanan' => [
            'label' => 'Pesanan',
            'table' => 'pesanan',
            'key' => 'id_pesanan',
            'fields' => [
                'id_pengguna' => 'Pengguna',
                'id_titik_pickup' => 'Titik pickup',
                'id_perjalanan' => 'Trip Bareng',
                'id_petugas_verif' => 'Petugas verifikasi',
                'tanggal_pesan' => 'Tanggal pesan',
                'tanggal_ambil' => 'Tanggal ambil',
                'tanggal_kunjungan' => 'Tanggal kunjungan',
                'status_pesanan' => 'Status pesanan',
                'total_bayar' => 'Total bayar (Rp)',
                'kode_qr_ambil' => 'Kode QR pengambilan',
                'waktu_verifikasi' => 'Waktu verifikasi',
            ],
        ],
        'trip-anggota' => [
            'label' => 'Anggota Grup',
            'table' => 'anggota_grup',
            'key' => 'id_anggota',
            'fields' => [
                'id_perjalanan' => 'Grup perjalanan',
                'id_pengguna' => 'Pengguna',
                'status' => 'Status anggota',
            ],
        ],
        'pengeluaran-trip' => [
            'label' => 'Pengeluaran',
            'table' => 'pengeluaran',
            'key' => 'id_pengeluaran',
            'fields' => [
                'id_perjalanan' => 'Grup perjalanan',
                'id_pembayar' => 'Pembayar',
                'keterangan' => 'Keterangan',
                'nominal' => 'Nominal (Rp)',
                'tgl_pengeluaran' => 'Tanggal pengeluaran',
            ],
        ],
        'tagihan-anggota' => [
            'label' => 'Rincian Patungan',
            'table' => 'rincian_patungan',
            'key' => 'id_patungan',
            'fields' => [
                'id_pengeluaran' => 'Pengeluaran',
                'id_anggota' => 'Anggota grup',
                'nominal_bagian' => 'Nominal bagian (Rp)',
                'status_lunas' => 'Status lunas',
            ],
        ],
    ];

    public function dashboard()
    {
        $orders = $this->orderRows();
        $paidStatuses = ['Dibayar', 'Diproses', 'Siap Diambil', 'Selesai'];
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $revenueByMonth = array_fill_keys($months, 0);

        foreach (DB::table('pesanan')->whereIn('status_pesanan', $paidStatuses)->get(['tanggal_pesan', 'total_bayar']) as $order) {
            $month = Carbon::parse($order->tanggal_pesan)->format('M');
            $monthNames = ['Jan' => 'Jan', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Apr', 'May' => 'Mei', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Agu', 'Sep' => 'Sep', 'Oct' => 'Okt', 'Nov' => 'Nov', 'Dec' => 'Des'];
            $label = $monthNames[$month] ?? null;
            if ($label !== null) {
                $revenueByMonth[$label] += (float) $order->total_bayar;
            }
        }

        $verificationQueue = array_values(array_filter(
            array_reverse($orders),
            fn ($order) => $order['status_pesanan'] === 'Menunggu Verifikasi'
        ));

        return view('dashboard', [
            'counts' => [
                'wisata' => DB::table('lokasi')->where('kategori', 'WISATA')->count(),
                'paket-tiket' => DB::table('produk')->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')->where('lokasi.kategori', 'WISATA')->count(),
                'oleh-oleh' => DB::table('produk')->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')->where('lokasi.kategori', 'UMKM')->count(),
                'pesanan' => count($orders),
                'pembayaran' => DB::table('pesanan')->whereIn('status_pesanan', $paidStatuses)->count(),
                'pickup-locker' => 0,
                'mitra-umkm' => DB::table('pengguna')->where('peran', 'vendor')->count(),
                'eco-wallet' => 0,
                'petugas-hub' => DB::table('pengguna')->where('peran', 'petugas')->count(),
                'group-trip' => DB::table('grup_perjalanan')->count(),
                'pengguna' => DB::table('pengguna')->where('peran', 'pengguna')->count(),
            ],
            'revenueByMonth' => $revenueByMonth,
            'currentRevenue' => array_values($revenueByMonth)[(int) now()->format('n') - 1] ?? 0,
            'ordersAwaitingPayment' => DB::table('pesanan')->where('status_pesanan', 'Menunggu Pembayaran')->count(),
            'ordersAwaitingVerification' => count($verificationQueue),
            'verificationQueue' => array_slice($verificationQueue, 0, 6),
            'orders' => array_slice(array_reverse($orders), 0, 4),
            'history' => [],
        ]);
    }

    public function index(Request $request, string $module)
    {
        $config = $this->module($module);
        $rows = $this->rows($module);
        if (array_key_exists('gambar', $config['fields'])) {
            $rows = array_map(function (array $row) {
                $row['gambar_url'] = $this->catalogImageUrl($row['gambar'] ?? null);
                return $row;
            }, $rows);
        }
        $defaultValues = [];
        if ($module === 'paket-tiket' && $request->filled('id_lokasi')) {
            $defaultValues['id_lokasi'] = (string) $request->query('id_lokasi');
            $rows = array_values(array_filter($rows, fn ($row) => (string) $row['id_lokasi'] === $defaultValues['id_lokasi']));
        } elseif ($module === 'lokasi-paket' && $request->filled('id_paket')) {
            $defaultValues['id_paket'] = (string) $request->query('id_paket');
            $rows = array_values(array_filter($rows, fn ($row) => (string) $row['id_paket'] === $defaultValues['id_paket']));
        }
        $query = trim(mb_strtolower((string) $request->query('q', '')));
        if ($query !== '') {
            $rows = array_values(array_filter($rows, fn ($row) => str_contains(
                mb_strtolower(implode(' ', array_map(fn ($value) => is_scalar($value) ? (string) $value : '', $row))),
                $query
            )));
        }
        $displayFields = match ($module) {
            'wisata' => [
                'nama_lokasi' => 'Nama lokasi',
                'gambar' => 'Foto',
                'alamat' => 'Alamat',
                'harga_tiket' => 'Harga tiket utama',
                'stok_tiket' => 'Stok tiket utama',
                'jumlah_tiket' => 'Jumlah paket tiket',
            ],
            'paket-tiket' => [
                'nama_lokasi' => 'Destinasi wisata',
                'nama_produk' => 'Nama paket tiket',
                'gambar' => 'Foto',
                'harga' => 'Harga (Rp)',
                'stok' => 'Stok paket',
                'kapasitas_orang' => 'Orang per paket',
            ],
            'pesanan' => [
                'pelanggan' => 'Pelanggan',
                'nama_perjalanan' => 'Trip Bareng',
                'nama_pickup' => 'Titik pickup',
                'tanggal_kunjungan' => 'Tanggal kunjungan',
                'ringkasan_item' => 'Item & kapasitas',
                'status_pesanan' => 'Status pesanan',
                'total_bayar' => 'Total bayar (Rp)',
            ],
            'lokasi-paket' => [
                'nama_paket' => 'Paket anggaran',
                'nama_lokasi' => 'Destinasi wisata',
                'hari_ke' => 'Hari ke',
            ],
            'paket-anggaran' => [
                'nama_paket' => 'Nama paket',
                'anggaran_min' => 'Anggaran minimum (Rp)',
                'anggaran_maks' => 'Anggaran maksimum (Rp)',
                'durasi_hari' => 'Durasi (hari)',
                'rute' => 'Rute wisata',
            ],
            'pengguna' => [
                'username' => 'Username',
                'nama_pengguna' => 'Nama pengguna',
                'peran' => 'Peran',
                'email' => 'Email',
                'no_telepon' => 'Nomor telepon',
            ],
            default => $config['fields'],
        };
        $helpText = match ($module) {
            'wisata' => 'Nama, alamat, dan foto tersimpan di Lokasi. Harga serta stok tiket utama tersimpan sebagai Produk Tiket yang terhubung; paket lain dikelola di menu Produk Tiket.',
            'paket-tiket' => 'Setiap paket terhubung ke satu destinasi. Atur stok, foto, dan jumlah orang tetap per paket di sini; pelanggan hanya memilih jumlah paket. Rute beberapa wisata dikelola melalui Paket Anggaran dan Lokasi Paket.',
            'produk' => 'Unggah foto produk agar tampil pada katalog Frontoffice. Foto disimpan secara lokal di public storage.',
            'oleh-oleh' => 'Unggah foto produk agar pelanggan dapat melihatnya di katalog oleh-oleh Frontoffice.',
            'paket-anggaran' => 'Paket anggaran adalah template rencana, bukan barang yang dibayar langsung. Buat paket, lalu atur destinasi per hari di Lokasi Paket. Frontoffice memakai paket ini untuk estimasi dan rencana Trip Bareng.',
            'lokasi-paket' => 'Tambahkan satu baris untuk setiap destinasi pada hari perjalanan. Relasi ini memungkinkan satu paket anggaran memiliki banyak lokasi.',
            'pengeluaran-trip' => 'Catat pengeluaran yang sudah dibayar untuk satu perjalanan, misalnya sewa kendaraan atau makan. Setiap pengeluaran dapat dibagi menjadi rincian patungan anggota.',
            'tagihan-anggota' => 'Catat bagian biaya yang menjadi tanggungan seorang anggota dan tandai lunas setelah anggota membayar. Buat rincian untuk setiap anggota pada setiap pengeluaran.',
            default => '',
        };

        return view('module', [
            'module' => $module,
            'label' => $config['label'],
            'fields' => $config['fields'],
            'displayFields' => $displayFields,
            'defaultValues' => $defaultValues,
            'helpText' => $helpText,
            'rows' => $rows,
            'statusOptions' => $this->statusOptions($module),
            'selectOptions' => $this->selectOptions($module),
        ]);
    }

    public function store(Request $request, string $module)
    {
        $config = $this->module($module);
        $data = $this->validatedPayload($request, $module, false);
        unset($data['gambar'], $data['foto']);
        $ticketData = [];
        if ($module === 'wisata') {
            $ticketData = ['harga' => $data['harga_tiket'], 'stok' => $data['stok_tiket']];
            unset($data['harga_tiket'], $data['stok_tiket']);
        }
        $data = $this->preparePayload($data, $module);
        $imagePath = $this->storeCatalogImage($request, $module);
        if ($imagePath !== null) {
            $data['gambar'] = $imagePath;
        }
        abort_if(
            $module === 'pesanan' && in_array($data['status_pesanan'], ['Dibayar', 'Diproses', 'Siap Diambil', 'Selesai'], true),
            422,
            'Pesanan baru harus melalui pembayaran dan verifikasi terlebih dahulu.'
        );
        try {
            if ($module === 'wisata') {
                DB::transaction(function () use ($data, $ticketData) {
                    $locationId = (int) DB::table('lokasi')->insertGetId($data, 'id_lokasi');
                    $this->syncPrimaryTicket($locationId, $data['nama_lokasi'], $ticketData);
                });
            } else {
                DB::table($config['table'])->insert($data);
            }
        } catch (\Throwable $error) {
            $this->deleteCatalogImage($imagePath);
            throw $error;
        }

        return back()->with('success', $config['label'] . ' berhasil ditambahkan ke database.');
    }

    public function update(Request $request, string $module, string $id)
    {
        $config = $this->module($module);
        $data = $this->validatedPayload($request, $module, true);
        unset($data['gambar'], $data['foto']);
        $ticketData = [];
        if ($module === 'wisata') {
            $ticketData = ['harga' => $data['harga_tiket'], 'stok' => $data['stok_tiket']];
            unset($data['harga_tiket'], $data['stok_tiket']);
        }
        $data = $this->preparePayload($data, $module, true);
        $query = $this->scopedQuery($config)->where($config['key'], $id);
        $oldImage = $request->hasFile('foto') ? $query->value('gambar') : null;
        $imagePath = $this->storeCatalogImage($request, $module);
        if ($imagePath !== null) {
            $data['gambar'] = $imagePath;
        }

        try {
            if ($module === 'wisata') {
                DB::transaction(function () use ($query, $data, $ticketData, $id) {
                    $location = $query->lockForUpdate()->first();
                    abort_unless($location, 404, 'Data tidak ditemukan.');
                    $query->update($data);
                    $this->syncPrimaryTicket((int) $id, $data['nama_lokasi'], $ticketData);
                });
            } elseif ($module === 'pesanan') {
                DB::transaction(function () use ($query, $data, $id) {
                    $order = $query->lockForUpdate()->first();
                    abort_unless($order, 404, 'Data tidak ditemukan.');
                    $existingStatus = (string) $order->status_pesanan;
                    $targetStatus = (string) $data['status_pesanan'];
                    $transitions = [
                        'Menunggu Pembayaran' => ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dibatalkan', 'Kedaluwarsa'],
                        'Menunggu Verifikasi' => ['Menunggu Verifikasi', 'Dibayar', 'Dibatalkan', 'Kedaluwarsa'],
                        'Dibayar' => ['Dibayar', 'Diproses'],
                        'Diproses' => ['Diproses', 'Siap Diambil'],
                        'Siap Diambil' => ['Siap Diambil', 'Selesai'],
                        'Selesai' => ['Selesai'],
                        'Dibatalkan' => ['Dibatalkan'],
                        'Kedaluwarsa' => ['Kedaluwarsa'],
                    ];
                    abort_unless(
                        in_array($targetStatus, $transitions[$existingStatus] ?? [], true),
                        409,
                        'Perubahan status pesanan tidak mengikuti alur pembayaran dan pengambilan.'
                    );
                    if ($existingStatus === 'Menunggu Verifikasi' && $targetStatus === 'Dibayar') {
                        $data['id_petugas_verif'] = DB::table('pengguna')->where('peran', 'admin')->value('id_pengguna');
                        $data['waktu_verifikasi'] = now();
                    }
                    if (
                        in_array($existingStatus, ['Menunggu Pembayaran', 'Menunggu Verifikasi'], true)
                        && in_array($targetStatus, ['Dibatalkan', 'Kedaluwarsa'], true)
                    ) {
                        $lines = DB::table('detail_pesanan')
                            ->where('id_pesanan', $id)
                            ->get(['id_produk', 'jumlah']);
                        foreach ($lines as $line) {
                            DB::table('produk')->where('id_produk', $line->id_produk)->increment('stok', $line->jumlah);
                        }
                    }
                    $query->update($data);
                });
            } else {
                $exists = $query->exists();
                abort_unless($exists, 404, 'Data tidak ditemukan.');
                $query->update($data);
            }
        } catch (\Throwable $error) {
            $this->deleteCatalogImage($imagePath);
            throw $error;
        }

        if ($imagePath !== null) {
            $this->deleteCatalogImage($oldImage);
        }
        return back()->with('success', $config['label'] . ' berhasil diperbarui.');
    }

    public function destroy(string $module, string $id)
    {
        $config = $this->module($module);
        $query = $this->scopedQuery($config)->where($config['key'], $id);
        $record = $query->first();
        abort_unless($record, 404, 'Data tidak ditemukan.');

        if ($config['table'] === 'produk' && DB::table('detail_pesanan')->where('id_produk', $id)->exists()) {
            return back()->withErrors(['record' => 'Produk ini sudah tercatat pada riwayat pesanan. Ubah stok menjadi 0 agar tidak ditampilkan di Frontoffice, sementara riwayat transaksi tetap utuh.']);
        }
        if ($config['table'] === 'lokasi') {
            $usedByProduct = DB::table('produk')->where('id_lokasi', $id)->exists();
            $usedByOrder = DB::table('pesanan')->where('id_titik_pickup', $id)->exists();
            $usedByPlan = DB::table('lokasi_paket')->where('id_lokasi', $id)->exists();
            if ($usedByProduct || $usedByOrder || $usedByPlan) {
                return back()->withErrors(['record' => 'Lokasi ini masih dipakai produk, pesanan, atau paket perjalanan. Hapus/pindahkan relasinya terlebih dahulu.']);
            }
        }
        if ($module === 'pengguna') {
            if (($record->peran ?? null) === 'admin') {
                return back()->withErrors(['record' => 'Akun admin tidak dapat dihapus dari menu Pengguna.']);
            }
            $references = [
                'produk' => ['id_vendor', 'produk/vendor'],
                'pesanan' => ['id_pengguna', 'pesanan'],
                'grup_perjalanan' => ['id_pembuat', 'trip sebagai pembuat'],
                'anggota_grup' => ['id_pengguna', 'keanggotaan trip'],
                'pengeluaran' => ['id_pembayar', 'pengeluaran trip'],
            ];
            $usedBy = [];
            foreach ($references as $table => [$column, $label]) {
                if (DB::table($table)->where($column, $id)->exists()) {
                    $usedBy[] = $label;
                }
            }
            if ($usedBy) {
                return back()->withErrors([
                    'record' => 'Pengguna masih terhubung dengan ' . implode(', ', $usedBy) . '. Data dipertahankan agar riwayat dan relasi ERD tidak rusak.',
                ]);
            }
        }

        $imagePath = $record->gambar ?? null;
        $query->delete();
        $this->deleteCatalogImage($imagePath);
        return back()->with('success', $config['label'] . ' berhasil dihapus. Katalog Frontoffice akan memperbarui data saat dimuat ulang.');
    }

    public function confirmPayment(Request $request, int $id)
    {
        $adminId = DB::table('pengguna')->where('peran', 'admin')->value('id_pengguna');
        $updated = DB::table('pesanan')
            ->where('id_pesanan', $id)
            ->where('status_pesanan', 'Menunggu Verifikasi')
            ->update([
                'status_pesanan' => 'Dibayar',
                'id_petugas_verif' => $adminId,
                'waktu_verifikasi' => now(),
            ]);

        abort_unless($updated === 1, 409, 'Konfirmasi hanya tersedia setelah pelanggan meminta verifikasi pembayaran.');
        return back()->with('success', 'Pembayaran diverifikasi dan status pesanan diperbarui.');
    }

    public function exportOrders()
    {
        return response()->streamDownload(function () {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['ID Pesanan', 'Pelanggan', 'Total Bayar', 'Tanggal Pesan', 'Status']);
            foreach ($this->orderRows() as $row) {
                fputcsv($stream, [
                    $row['kode'],
                    $row['pelanggan'],
                    $row['total_bayar'],
                    $row['tanggal_pesan'],
                    $row['status_pesanan'],
                ]);
            }
            fclose($stream);
        }, 'passgo-pesanan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function module(string $module): array
    {
        abort_unless(isset(self::MODULES[$module]), 404, 'Modul tidak ditemukan pada ERD PassGo.');
        return self::MODULES[$module];
    }

    private function scopedQuery(array $config)
    {
        $query = DB::table($config['table']);
        if (!isset($config['category'])) {
            return $query;
        }

        if ($config['table'] === 'produk') {
            return $query->whereIn('id_lokasi', function ($subquery) use ($config) {
                $subquery->select('id_lokasi')
                    ->from('lokasi')
                    ->where('kategori', $config['category']);
            });
        }

        return $query->where('kategori', $config['category']);
    }

    private function rows(string $module): array
    {
        $config = $this->module($module);
        if ($module === 'wisata') {
            $ticketStats = DB::table('produk')
                ->select('id_lokasi')
                ->selectRaw('SUM(stok) AS jumlah_stok, COUNT(*) AS jumlah_tiket')
                ->groupBy('id_lokasi');
            $primaryIds = DB::table('produk')
                ->select('id_lokasi')
                ->selectRaw('MIN(id_produk) AS id_produk')
                ->groupBy('id_lokasi');
            $primaryTicket = DB::table('produk AS primary_products')
                ->joinSub($primaryIds, 'primary_ids', function ($join) {
                    $join->on('primary_products.id_lokasi', '=', 'primary_ids.id_lokasi')
                        ->on('primary_products.id_produk', '=', 'primary_ids.id_produk');
                })
                ->get([
                    'primary_products.id_lokasi',
                    'primary_products.harga AS harga_tiket',
                    'primary_products.stok AS stok_tiket',
                ])
                ->keyBy('id_lokasi');
            return DB::table('lokasi')
                ->leftJoinSub($ticketStats, 'ticket_stats', function ($join) {
                    $join->on('ticket_stats.id_lokasi', '=', 'lokasi.id_lokasi');
                })
                ->where('lokasi.kategori', 'WISATA')
                ->orderBy('lokasi.nama_lokasi')
                ->get([
                    'lokasi.*',
                    DB::raw('COALESCE(ticket_stats.jumlah_stok, 0) AS jumlah_stok'),
                    DB::raw('COALESCE(ticket_stats.jumlah_tiket, 0) AS jumlah_tiket'),
                ])
                ->map(function ($row) use ($primaryTicket) {
                    $data = (array) $row;
                    $primary = $primaryTicket->get($row->id_lokasi);
                    $data['harga_tiket'] = $primary->harga_tiket ?? 0;
                    $data['stok_tiket'] = $primary->stok_tiket ?? 0;
                    $data['id'] = $data['id_lokasi'];
                    return $data;
                })
                ->all();
        }
        if ($module === 'lokasi-paket') {
            return DB::table('lokasi_paket')
                ->join('paket_anggaran', 'lokasi_paket.id_paket', '=', 'paket_anggaran.id_paket')
                ->join('lokasi', 'lokasi_paket.id_lokasi', '=', 'lokasi.id_lokasi')
                ->orderBy('paket_anggaran.nama_paket')
                ->orderBy('lokasi_paket.hari_ke')
                ->get([
                    'lokasi_paket.*',
                    'paket_anggaran.nama_paket',
                    'lokasi.nama_lokasi',
                ])
                ->map(fn ($row) => (array) $row + ['id' => $row->id_lokasi_paket])
                ->all();
        }
        if ($module === 'paket-anggaran') {
            $routes = DB::table('lokasi_paket')
                ->join('lokasi', 'lokasi_paket.id_lokasi', '=', 'lokasi.id_lokasi')
                ->orderBy('lokasi_paket.hari_ke')
                ->orderBy('lokasi.nama_lokasi')
                ->get(['lokasi_paket.id_paket', 'lokasi_paket.hari_ke', 'lokasi.nama_lokasi'])
                ->groupBy('id_paket');

            return DB::table('paket_anggaran')
                ->orderBy('nama_paket')
                ->get()
                ->map(function ($row) use ($routes) {
                    $data = (array) $row;
                    $data['rute'] = $routes->get($row->id_paket, collect())
                        ->groupBy('hari_ke')
                        ->map(fn ($stops, $day) => 'Hari ' . $day . ': ' . $stops->pluck('nama_lokasi')->implode(', '))
                        ->implode(' · ');
                    $data['id'] = $data['id_paket'];
                    return $data;
                })
                ->all();
        }
        if ($module === 'paket-tiket' || $module === 'oleh-oleh' || $module === 'produk') {
            $query = DB::table('produk')
                ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
                ->join('pengguna', 'produk.id_vendor', '=', 'pengguna.id_pengguna')
                ->select('produk.*', 'lokasi.nama_lokasi', 'lokasi.kategori', 'pengguna.nama_pengguna AS vendor_name');
            if (isset($config['category'])) {
                $query->where('lokasi.kategori', $config['category']);
            }
            return $query->orderBy('produk.id_produk')->get()->map(fn ($row) => (array) $row + ['id' => $row->id_produk])->all();
        }

        $query = DB::table($config['table']);
        if (isset($config['category'])) {
            $query->where('kategori', $config['category']);
        }
        $primary = $config['key'];
        return $query->orderBy($primary)->get()->map(function ($row) use ($primary, $module) {
            $data = (array) $row;
            $data['id'] = $data[$primary];
            if ($module === 'pengguna') {
                $data['kata_sandi'] = '';
            }
            if ($module === 'pesanan') {
                $user = DB::table('pengguna')->where('id_pengguna', $data['id_pengguna'])->value('nama_pengguna');
                $data['pelanggan'] = $user ?: '-';
                $data['nama_perjalanan'] = $data['id_perjalanan']
                    ? (DB::table('grup_perjalanan')->where('id_perjalanan', $data['id_perjalanan'])->value('nama_perjalanan') ?: '-')
                    : '-';
                $data['nama_pickup'] = $data['id_titik_pickup']
                    ? (DB::table('lokasi')->where('id_lokasi', $data['id_titik_pickup'])->value('nama_lokasi') ?: '-')
                    : '-';
                $data['ringkasan_item'] = DB::table('detail_pesanan')
                    ->join('produk', 'detail_pesanan.id_produk', '=', 'produk.id_produk')
                    ->join('lokasi', 'produk.id_lokasi', '=', 'lokasi.id_lokasi')
                    ->where('detail_pesanan.id_pesanan', $data['id_pesanan'])
                    ->get([
                        'produk.nama_produk',
                        'lokasi.kategori',
                        'detail_pesanan.jumlah',
                        'detail_pesanan.jumlah_orang',
                    ])
                    ->map(fn ($item) => $item->nama_produk . ' × ' . $item->jumlah
                        . ($item->kategori === 'WISATA' ? ' (' . ($item->jumlah * $item->jumlah_orang) . ' orang)' : ''))
                    ->implode(', ');
            }
            return $data;
        })->all();
    }

    private function syncPrimaryTicket(int $locationId, string $locationName, array $ticketData): void
    {
        $ticket = DB::table('produk')
            ->where('id_lokasi', $locationId)
            ->orderBy('id_produk')
            ->first(['id_produk']);

        if ($ticket) {
            DB::table('produk')
                ->where('id_produk', $ticket->id_produk)
                ->update($ticketData);
            return;
        }

        $vendorId = DB::table('pengguna')->where('peran', 'vendor')->orderBy('id_pengguna')->value('id_pengguna');
        if (!$vendorId) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'harga_tiket' => 'Tambahkan minimal satu pengguna dengan peran Vendor sebelum membuat lokasi wisata bertiket.',
            ]);
        }

        DB::table('produk')->insert([
            'id_vendor' => $vendorId,
            'id_lokasi' => $locationId,
            'nama_produk' => mb_substr('Tiket ' . $locationName, 0, 100),
            'harga' => $ticketData['harga'],
            'stok' => $ticketData['stok'],
        ]);
    }

    private function orderRows(): array
    {
        return DB::table('pesanan')
            ->join('pengguna', 'pesanan.id_pengguna', '=', 'pengguna.id_pengguna')
            ->leftJoin('grup_perjalanan', 'pesanan.id_perjalanan', '=', 'grup_perjalanan.id_perjalanan')
            ->leftJoin('lokasi as pickup', 'pesanan.id_titik_pickup', '=', 'pickup.id_lokasi')
            ->orderBy('pesanan.id_pesanan')
            ->get([
                'pesanan.*',
                'pengguna.nama_pengguna AS pelanggan',
                'pengguna.no_telepon AS telepon',
                'grup_perjalanan.nama_perjalanan',
                'pickup.nama_lokasi AS nama_pickup',
            ])
            ->map(function ($row) {
                $items = DB::table('detail_pesanan')
                    ->join('produk', 'detail_pesanan.id_produk', '=', 'produk.id_produk')
                    ->where('detail_pesanan.id_pesanan', $row->id_pesanan)
                    ->select('produk.nama_produk', 'detail_pesanan.jumlah')
                    ->get()
                    ->map(fn ($item) => $item->nama_produk . ' x' . $item->jumlah)
                    ->implode(', ');
                return [
                    'id' => $row->id_pesanan,
                    'kode' => $row->kode_qr_ambil,
                    'pelanggan' => $row->pelanggan,
                    'telepon' => $row->telepon,
                    'item' => $items !== '' ? $items : '-',
                    'total' => $row->total_bayar,
                    'total_bayar' => $row->total_bayar,
                    'tanggal' => $row->tanggal_pesan,
                    'tanggal_pesan' => $row->tanggal_pesan,
                    'status' => $row->status_pesanan,
                    'status_pesanan' => $row->status_pesanan,
                ];
            })->all();
    }

    private function selectOptions(string $module): array
    {
        $options = [];
        $addRows = function (string $field, $rows, string $idField, string $labelField) use (&$options): void {
            $options[$field] = collect($rows)->mapWithKeys(fn ($row) => [(string) $row->{$idField} => $row->{$labelField}])->all();
        };

        if ($module === 'lokasi-paket' || $module === 'group-trip') {
            $addRows('id_paket', DB::table('paket_anggaran')->orderBy('nama_paket')->get(['id_paket', 'nama_paket']), 'id_paket', 'nama_paket');
        }
        if (in_array($module, ['lokasi-paket', 'produk', 'oleh-oleh', 'paket-tiket', 'pesanan'], true)) {
            $locations = DB::table('lokasi')->orderBy('nama_lokasi')->get(['id_lokasi', 'nama_lokasi', 'kategori']);
            if ($module === 'pesanan') {
                $locations = $locations->where('kategori', 'PICKUP');
            } elseif ($module === 'paket-tiket') {
                $locations = $locations->where('kategori', 'WISATA');
            } elseif ($module === 'oleh-oleh') {
                $locations = $locations->where('kategori', 'UMKM');
            } elseif ($module === 'lokasi-paket') {
                $locations = $locations->where('kategori', 'WISATA');
            } elseif ($module === 'produk') {
                $locations = $locations->whereIn('kategori', ['WISATA', 'UMKM', 'KULINER']);
            }
            $addRows('id_lokasi', $locations, 'id_lokasi', 'nama_lokasi');
            if ($module === 'pesanan') {
                $addRows('id_titik_pickup', $locations, 'id_lokasi', 'nama_lokasi');
            }
        }
        if (in_array($module, ['produk', 'oleh-oleh', 'group-trip', 'pesanan', 'trip-anggota', 'pengeluaran-trip'], true)) {
            $users = DB::table('pengguna')->orderBy('nama_pengguna')->get(['id_pengguna', 'nama_pengguna', 'peran']);
            if (in_array($module, ['produk', 'oleh-oleh'], true)) {
                $users = $users->where('peran', 'vendor');
            } elseif ($module === 'pesanan') {
                $users = $users->where('peran', 'petugas');
                $addRows('id_pengguna', DB::table('pengguna')->where('peran', 'pengguna')->orderBy('nama_pengguna')->get(['id_pengguna', 'nama_pengguna']), 'id_pengguna', 'nama_pengguna');
                $addRows('id_petugas_verif', $users, 'id_pengguna', 'nama_pengguna');
            } elseif ($module === 'group-trip') {
                $users = $users->whereIn('peran', ['pengguna', 'admin']);
                $addRows('id_pembuat', $users, 'id_pengguna', 'nama_pengguna');
                $users = collect();
            } elseif ($module === 'pengeluaran-trip') {
                $users = $users->whereIn('peran', ['pengguna', 'admin']);
                $addRows('id_pembayar', $users, 'id_pengguna', 'nama_pengguna');
                $users = collect();
            } elseif ($module === 'trip-anggota') {
                $users = $users->where('peran', 'pengguna');
            }
            if (in_array($module, ['produk', 'oleh-oleh'], true)) {
                $addRows('id_vendor', $users, 'id_pengguna', 'nama_pengguna');
            } elseif (in_array($module, ['trip-anggota'], true)) {
                $addRows('id_pengguna', $users, 'id_pengguna', 'nama_pengguna');
            }
        }
        if (in_array($module, ['group-trip', 'trip-anggota', 'pengeluaran-trip', 'pesanan'], true)) {
            $addRows('id_perjalanan', DB::table('grup_perjalanan')->orderBy('nama_perjalanan')->get(['id_perjalanan', 'nama_perjalanan']), 'id_perjalanan', 'nama_perjalanan');
        }
        if ($module === 'tagihan-anggota') {
            $addRows('id_pengeluaran', DB::table('pengeluaran')->orderBy('keterangan')->get(['id_pengeluaran', 'keterangan']), 'id_pengeluaran', 'keterangan');
            $addRows('id_anggota', DB::table('anggota_grup')->join('pengguna', 'anggota_grup.id_pengguna', '=', 'pengguna.id_pengguna')->orderBy('pengguna.nama_pengguna')->get(['anggota_grup.id_anggota', 'pengguna.nama_pengguna']), 'id_anggota', 'nama_pengguna');
            $options['status_lunas'] = ['0' => 'Belum lunas', '1' => 'Lunas'];
        }
        if ($module === 'pengguna') {
            $options['peran'] = ['admin' => 'Admin', 'pengguna' => 'Pengguna', 'petugas' => 'Petugas', 'vendor' => 'Vendor'];
        }
        if ($module === 'pesanan') {
            $options['status_pesanan'] = array_combine(self::ORDER_STATUSES, self::ORDER_STATUSES);
        }
        if ($module === 'trip-anggota') {
            $options['status'] = ['Menunggu' => 'Menunggu', 'Aktif' => 'Aktif', 'Keluar' => 'Keluar'];
        }
        return $options;
    }

    private function statusOptions(string $module): array
    {
        return match ($module) {
            'pesanan' => array_combine(self::ORDER_STATUSES, self::ORDER_STATUSES),
            'trip-anggota' => ['Menunggu' => 'Menunggu', 'Aktif' => 'Aktif', 'Keluar' => 'Keluar'],
            default => [],
        };
    }

    private function validatedPayload(Request $request, string $module, bool $isUpdate): array
    {
        $config = $this->module($module);
        $rules = [];
        foreach ($config['fields'] as $field => $label) {
            $value = $request->input($field);
            if ($field === 'kata_sandi') {
                $rules[$field] = $isUpdate ? 'nullable|string|min:8|max:255' : 'required|string|min:8|max:255';
            } elseif ($field === 'username') {
                $unique = Rule::unique('pengguna', 'username');
                if ($isUpdate) {
                    $unique->ignore($request->input('_record_id'), 'id_pengguna');
                }
                $rules[$field] = ['required', 'string', 'min:3', 'max:80', 'alpha_dash:ascii', $unique];
            } elseif ($field === 'email') {
                $unique = Rule::unique('pengguna', 'email');
                if ($isUpdate) {
                    $unique->ignore($request->input('_record_id'), 'id_pengguna');
                }
                $rules[$field] = ['nullable', 'email', 'max:190', $unique];
            } elseif (str_starts_with($field, 'id_')) {
                $foreignKeys = [
                    'id_paket' => ['paket_anggaran', 'id_paket'],
                    'id_lokasi' => ['lokasi', 'id_lokasi'],
                    'id_vendor' => ['pengguna', 'id_pengguna'],
                    'id_pembuat' => ['pengguna', 'id_pengguna'],
                    'id_pengguna' => ['pengguna', 'id_pengguna'],
                    'id_titik_pickup' => ['lokasi', 'id_lokasi'],
                    'id_petugas_verif' => ['pengguna', 'id_pengguna'],
                    'id_perjalanan' => ['grup_perjalanan', 'id_perjalanan'],
                    'id_pembayar' => ['pengguna', 'id_pengguna'],
                    'id_pengeluaran' => ['pengeluaran', 'id_pengeluaran'],
                    'id_anggota' => ['anggota_grup', 'id_anggota'],
                ];
                $existsRule = Rule::exists($foreignKeys[$field][0], $foreignKeys[$field][1]);
                if ($field === 'id_vendor') {
                    $existsRule->where('peran', 'vendor');
                } elseif ($field === 'id_pengguna' && in_array($module, ['pesanan', 'trip-anggota'], true)) {
                    $existsRule->where('peran', 'pengguna');
                } elseif ($field === 'id_lokasi' && in_array($module, ['paket-tiket', 'oleh-oleh', 'lokasi-paket'], true)) {
                    $category = $module === 'oleh-oleh' ? 'UMKM' : 'WISATA';
                    $existsRule->where('kategori', $category);
                } elseif ($field === 'id_lokasi' && $module === 'produk') {
                    $existsRule->whereIn('kategori', ['WISATA', 'UMKM', 'KULINER']);
                } elseif ($field === 'id_titik_pickup') {
                    $existsRule->where('kategori', 'PICKUP');
                } elseif ($field === 'id_petugas_verif') {
                    $existsRule->whereIn('peran', ['admin', 'petugas']);
                } elseif ($field === 'id_pembuat') {
                    $existsRule->whereIn('peran', ['admin', 'pengguna']);
                } elseif ($field === 'id_pembayar') {
                    $existsRule->whereIn('peran', ['admin', 'pengguna']);
                }
                $presence = in_array($field, ['id_paket', 'id_petugas_verif', 'id_perjalanan', 'id_titik_pickup'], true) ? 'nullable' : 'required';
                $rules[$field] = [$presence, 'integer', 'min:1', $existsRule];
            } elseif (in_array($field, ['harga', 'harga_tiket', 'anggaran_min', 'anggaran_maks', 'total_anggaran', 'total_bayar', 'nominal', 'nominal_bagian'], true)) {
                $rules[$field] = 'required|numeric|min:0|max:9999999999.99';
            } elseif (in_array($field, ['stok', 'stok_tiket', 'durasi_hari', 'hari_ke', 'jumlah'], true)) {
                $rules[$field] = 'required|integer|min:0|max:2147483647';
            } elseif ($field === 'kapasitas_orang') {
                $rules[$field] = 'required|integer|min:1|max:2147483647';
            } elseif (in_array($field, ['tanggal_mulai', 'tanggal_selesai'], true)) {
                $rules[$field] = 'required|date';
            } elseif ($field === 'tanggal_kunjungan') {
                $rules[$field] = 'nullable|date';
            } elseif (in_array($field, ['tanggal_pesan', 'tanggal_ambil', 'waktu_verifikasi', 'tgl_pengeluaran'], true)) {
                $rules[$field] = str_contains($field, 'verifikasi') || $field === 'tanggal_ambil'
                    ? 'nullable|date'
                    : 'required|date';
            } elseif (in_array($field, ['alamat', 'deskripsi'], true)) {
                $rules[$field] = 'nullable|string|max:5000';
            } elseif ($field === 'gambar') {
                $rules[$field] = 'nullable|string|max:500';
            } elseif ($field === 'no_telepon') {
                $rules[$field] = 'nullable|string|max:30';
            } elseif ($field === 'status_lunas') {
                $rules[$field] = 'required|boolean';
            } elseif ($field === 'peran') {
                $rules[$field] = ['required', Rule::in(['admin', 'pengguna', 'petugas', 'vendor'])];
            } elseif ($field === 'status_pesanan') {
                $rules[$field] = ['required', Rule::in(self::ORDER_STATUSES)];
            } elseif ($field === 'status') {
                $rules[$field] = ['required', Rule::in(['Menunggu', 'Aktif', 'Keluar'])];
            } else {
                $maxLength = match ($field) {
                    'nama_lokasi', 'nama_produk', 'nama_paket', 'nama_perjalanan' => 100,
                    'nama_pengguna' => 150,
                    'keterangan' => 150,
                    'kode_qr_ambil' => 64,
                    'no_telepon' => 30,
                    default => 180,
                };
                $rules[$field] = 'required|string|max:' . $maxLength;
            }
        }
        if ($request->hasFile('foto')) {
            abort_unless(array_key_exists('gambar', $config['fields']), 422, 'Modul ini tidak mendukung unggah foto.');
            $rules['foto'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }
        $validated = $request->validate($rules);
        if (array_key_exists('status_lunas', $validated)) {
            $validated['status_lunas'] = filter_var($validated['status_lunas'], FILTER_VALIDATE_BOOLEAN);
        }
        if ($module === 'paket-anggaran' && $validated['anggaran_maks'] < $validated['anggaran_min']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'anggaran_maks' => 'Anggaran maksimum harus lebih besar atau sama dengan minimum.',
            ]);
        }
        if ($module === 'group-trip' && $validated['tanggal_selesai'] < $validated['tanggal_mulai']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }
        return $validated;
    }

    private function preparePayload(array $data, string $module, bool $isUpdate = false): array
    {
        $config = $this->module($module);
        if (in_array($module, ['wisata', 'pickup-hub'], true)) {
            $data['kategori'] = $config['category'];
        }
        if ($module === 'paket-tiket' && !$isUpdate) {
            $vendorId = DB::table('pengguna')->where('peran', 'vendor')->orderBy('id_pengguna')->value('id_pengguna');
            abort_unless($vendorId, 422, 'Tambahkan pengguna dengan peran Vendor terlebih dahulu.');
            $data['id_vendor'] = $vendorId;
        }
        if ($module === 'pengguna') {
            $data['username'] = mb_strtolower(trim($data['username']));
            $data['nama_pengguna'] = trim($data['nama_pengguna']);
            if (isset($data['kata_sandi']) && $data['kata_sandi'] !== '') {
                $data['kata_sandi'] = password_hash($data['kata_sandi'], PASSWORD_DEFAULT);
            } elseif ($isUpdate) {
                unset($data['kata_sandi']);
            }
            $data['email'] = $data['email'] !== '' ? $data['email'] : null;
        }
        if ($module === 'pesanan') {
            if (empty($data['kode_qr_ambil']) && !$isUpdate) {
                $data['kode_qr_ambil'] = 'PG-' . strtoupper(bin2hex(random_bytes(10)));
            }
            if (empty($data['tanggal_pesan']) && !$isUpdate) {
                $data['tanggal_pesan'] = now();
            }
        }
        foreach (['tanggal_pesan', 'tanggal_ambil', 'waktu_verifikasi', 'tgl_pengeluaran'] as $dateField) {
            if (array_key_exists($dateField, $data) && $data[$dateField] === '') {
                $data[$dateField] = null;
            } elseif (array_key_exists($dateField, $data) && $data[$dateField] !== null) {
                $data[$dateField] = Carbon::parse($data[$dateField])->format('Y-m-d H:i:s');
            }
        }
        return $data;
    }

    private function storeCatalogImage(Request $request, string $module): ?string
    {
        if (!$request->hasFile('foto')) {
            return null;
        }

        abort_unless(array_key_exists('gambar', $this->module($module)['fields']), 422, 'Modul ini tidak mendukung unggah foto.');
        $path = $request->file('foto')->store('passgo/catalog', 'public');
        if (!is_string($path) || $path === '') {
            throw new \RuntimeException('Foto gagal disimpan ke penyimpanan lokal.');
        }

        return $path;
    }

    private function catalogImageUrl(?string $path): string
    {
        return $path ? Storage::disk('public')->url($path) : '';
    }

    private function deleteCatalogImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'passgo/catalog/')
            && !Storage::disk('public')->delete($path)) {
            Log::warning('Gagal menghapus foto katalog lokal.', ['path' => $path]);
        }
    }
}
