# PassGo Frontoffice Web

Frontoffice responsif, disiapkan terpisah dari kode tampilan backoffice. Jalankan bersama Laravel supaya katalog memakai API dan database PassGo yang sama.

## Menjalankan

1. Pastikan MySQL lokal dan Laravel backoffice berjalan.
2. Buka `http://127.0.0.1:8000/frontoffice/`.
3. Dashboard admin tetap tersedia di `http://127.0.0.1:8000/login`.

File ini harus tetap berada di `public/frontoffice` supaya browser bisa mengambil API dari origin Laravel yang sama. API root yang dipakai adalah `/api/passgo`.

## Sinkronisasi data

- Destinasi dan pickup hub dibaca dari tabel `lokasi`; paket tiket, kuliner, dan oleh-oleh dibaca dari tabel `produk` yang terhubung ke `lokasi`.
- Paket anggaran beserta rute harian dibaca dari `paket_anggaran`, `lokasi_paket`, dan `lokasi`. Paket anggaran adalah template estimasi/rencana, bukan barang yang dibayar langsung. Admin menyusun beberapa destinasi dan urutan hari melalui menu **Lokasi Paket**.
- Menu Paket Tiket menampilkan produk yang terkait dengan lokasi wisata; admin mengatur stok paket dan kapasitas orang tetap per paket. Pelanggan hanya memilih jumlah paket.
- Satu produk tiket terhubung ke satu destinasi. Rute beberapa wisata disimpan sebagai beberapa baris Lokasi Paket; tiket untuk setiap wisata tetap dipilih dan dibeli melalui keranjang.
- Keranjang disinkronkan dengan katalog terbaru agar nama atau destinasi produk lama tidak tertinggal. Tiket meminta tanggal kunjungan tanpa titik pickup; produk oleh-oleh tetap meminta titik pickup.
- Perubahan katalog di backoffice tampil setelah tombol muat ulang atau pemuatan ulang halaman.
- Checkout mencatat pesanan ke tabel `pesanan` dan rincian ke `detail_pesanan`; pesanan menyimpan tanggal kunjungan, jumlah paket, dan kapasitas orang saat dibeli.
- Stok tiket dan produk oleh-oleh dikurangi di dalam transaksi database ketika pesanan berhasil dicatat.
- Form Trip Bareng menyimpan rencana ke `grup_perjalanan` dan mencatat pembuat sebagai anggota aktif di `anggota_grup`. Daftar trip hanya memuat rencana milik akun yang sedang masuk. Booking dari trip membuat tiket pada keranjang, memakai tanggal mulai trip, dan menghubungkan order ke trip; status tampil **Lunas** hanya sesudah admin memverifikasi pembayaran.
- Pengeluaran mencatat biaya perjalanan yang sudah dibayar; Rincian Patungan membagi tiap pengeluaran ke bagian per anggota. Pengelolaan anggota, pengeluaran, dan patungan tetap melalui Backoffice.
- Setelah pesanan dibuat, halaman pembayaran menampilkan QRIS Toko ramaa dan nominal yang harus dibayar.
- QRIS pada demo ini statis: pembeli memasukkan nominal secara manual dan menekan `Saya sudah transfer` untuk meminta verifikasi. Status menjadi `Menunggu Verifikasi`; admin mencocokkan mutasi lalu menekan `Konfirmasi` di dashboard. Halaman pembayaran mengecek status dan berubah setelah admin menyetujui. Web tidak menerima notifikasi otomatis dari bank.
- Foto destinasi, tiket, dan oleh-oleh yang diunggah admin dibaca dari URL Laravel public storage melalui API. Jika suatu record belum memiliki foto unggahan, Frontoffice tetap dapat memakai foto fallback lokal di folder `assets`.
- Smart Budget membandingkan semua destinasi aktif. Estimasi menghitung jumlah paket tiket yang diperlukan menurut kapasitas tetapnya, satu kuliner per orang per hari, dan satu produk oleh-oleh per grup; biaya perjalanan, penginapan, dan biaya lain tidak termasuk.

Pengguna dapat mendaftar dengan username, nama pengguna, kata sandi, email, dan nomor telepon. Akun disimpan di tabel `pengguna`, kata sandi di-hash, dan peran pendaftar ditetapkan otomatis sebagai `pengguna`. Login memakai sesi Laravel; sesi tetap aktif setelah halaman dimuat ulang. Logout mengakhiri sesi di server. Keranjang, favorit, dan riwayat browser disimpan dengan ruang terpisah berdasarkan ID akun; data akun yang berbeda tidak memakai daftar lokal yang sama. Pesanan dan trip di database juga terhubung ke akun pembuatnya.

## Batasan dan keamanan

Endpoint checkout dibatasi 10 permintaan per menit dan trip 5 permintaan per menit. Keduanya memerlukan sesi pengguna; checkout memeriksa harga, stok, kapasitas paket, tanggal trip, dan relasi rute di server, serta tidak menerima harga atau kapasitas dari browser. Pemberitahuan pembayaran dibatasi 5 permintaan per menit dan hanya mengubah status menjadi menunggu verifikasi; hanya admin login yang dapat menandai pembayaran lunas. QRIS pada demo ini statis dan tidak menerima notifikasi otomatis dari bank. Gunakan HTTPS dan penyedia pembayaran resmi untuk production. Jangan taruh kredensial database di file frontoffice.

Desain mengikuti warna hijau, mint, dan kuning serta pola layar mobile pada frame login dan pembayaran Figma PassGo yang tersedia.
