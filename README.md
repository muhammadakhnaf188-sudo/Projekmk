# PassGo Backoffice Demo - Laravel 12
Project admin panel PassGo memakai Laravel 12 dan Bootstrap 5. Katalog dan transaksi tersimpan di MySQL database `passgo` melalui 11 tabel ERD.

## Menjalankan dengan Laragon
1. Ekstrak folder ke `C:\laragon\www\PassGo_Backoffice_Demo_Laravel11`
2. Buka folder di VS Code.
3. Terminal: `composer install`
4. Salin `.env.example` menjadi `.env` (PowerShell: `Copy-Item .env.example .env`)
5. Isi `DEMO_ADMIN_EMAIL` dan `DEMO_ADMIN_PASSWORD` di `.env` dengan kredensial pribadi.
6. `php artisan key:generate`
7. Jalankan server agar bisa diakses komputer dan perangkat lain pada jaringan lokal:
   `php artisan serve --host=0.0.0.0 --port=8000`
8. Buka `http://127.0.0.1:8000/login`

Jangan sertakan atau bagikan file `.env`; gunakan `.env.example` saat membagikan project.

## Integrasi frontoffice Android
- Backoffice menyimpan katalog ke MySQL; Android membaca katalog aktif dari tabel ERD melalui API Laravel, tidak mengakses MySQL secara langsung.
- Endpoint katalog: `GET /api/passgo/records/wisata`, `paket-tiket`, `menu-kuliner`, `oleh-oleh`, `pickup-hub`, dan `pickup-locker`. Pemeriksaan koneksi/database: `GET /api/passgo/ping`.
- Frontoffice web tersedia di `public/frontoffice`; buka `http://127.0.0.1:8000/frontoffice/` saat Laravel berjalan. Katalog dan perubahan admin dibaca dari API yang sama.
- Pengguna mendaftar dengan username, nama, kata sandi, email, dan nomor telepon. Akun disimpan di tabel `pengguna`, kata sandi di-hash, dan peran pendaftar ditetapkan sebagai `pengguna`. Login memakai sesi server; endpoint sesi tersedia di `/api/passgo/auth/session`.
- Endpoint checkout: `POST /api/passgo/orders` (dibatasi 10 permintaan/menit). Trip: `GET /api/passgo/trips` hanya menampilkan rencana akun yang sedang masuk, sedangkan `POST /api/passgo/trips` menyimpan rencana baru (dibatasi 5 permintaan/menit). Semua endpoint tersebut memerlukan sesi pengguna Frontoffice. QRIS statis perlu dicocokkan admin; frontoffice memberi notifikasi pembayaran, admin mengonfirmasi di dashboard, lalu halaman mengecek statusnya. Transfer bank tidak dideteksi otomatis.
- Satu produk tiket terhubung ke satu destinasi melalui `produk.id_lokasi`. Untuk beberapa destinasi dalam satu rencana, susun rute melalui `paket_anggaran` dan tabel `lokasi_paket`; paket anggaran adalah template rencana, bukan produk yang dibayar langsung. Tiket tetap dibeli melalui keranjang.
- Android dan komputer harus berada pada jaringan yang sama. URL API bawaan aplikasi Android adalah `http://192.168.1.4:8000`; ubah Gradle property `passGoApiBaseUrl` jika alamat laptop berbeda.
- Untuk Android emulator gunakan `http://10.0.2.2:8000`. Untuk HP fisik gunakan IPv4 laptop yang tampil di `ipconfig`, dan izinkan PHP pada jaringan Private di Windows Firewall bila diminta.
- Jalankan ulang aplikasi Android atau tekan **Muat ulang** pada bagian Destinasi Populer untuk mengambil perubahan terbaru dari backoffice.

## Database dan mode demo
- Database MySQL `passgo` menggunakan 11 tabel ERD. Sebelum migrasi pertama pada database yang berisi tabel lama, buat cadangan: migrasi awal mengarsipkan skema legacy. Migrasi username, kapasitas tiket, dan `2026_12_04_000001_add_catalog_image_paths` hanya menambah/mengubah kolom atau data pada tabel yang sudah ada; migrasi foto menambahkan kolom `gambar` pada `lokasi` dan `produk`, tanpa menambah tabel ERD. Jalankan `php artisan migrate` setelah mengatur `.env` bila migrasi belum diterapkan.
- Paket tiket memiliki kapasitas orang yang ditetapkan admin per paket; jumlah tersebut disimpan sebagai snapshot pada rincian pesanan. Tiket reguler memakai tanggal kunjungan tanpa titik pickup. Booking Trip Bareng terhubung ke pesanan dan hanya berstatus Lunas setelah pembayaran dikonfirmasi admin.
- Contoh Pengeluaran dan Rincian Patungan dapat disiapkan idempotently dengan `php artisan db:seed --class="Database\Seeders\PassGoTripExamplesSeeder"`. Seeder ini membuat grup contoh dan dua akun anggota berlabel Contoh, bukan mengubah trip pelanggan.
- Paket contoh **Paket Keluarga** disiapkan untuk empat orang; admin dapat mengubah kapasitas setiap paket tiket kapan saja.
- Login admin demo hanya untuk lokal/presentasi, jangan dipakai di production. Akun Frontoffice berbeda dan disimpan di tabel `pengguna`.
- Admin dapat mengunggah foto destinasi, paket tiket, dan produk oleh-oleh (JPG, PNG, atau WebP, maksimal 2 MB). File disimpan lokal di `storage/app/public/passgo/catalog`, sedangkan path-nya disimpan di kolom `gambar` pada tabel `lokasi` atau `produk`. Jalankan `php artisan storage:link` agar foto dapat ditampilkan melalui katalog/API. Fitur ini tidak membuat tabel baru.

## Kesiapan deployment Railway
- Railpack mendeteksi aplikasi Laravel dari `artisan` dan `composer.json`, memakai PHP 8.2 atau lebih baru, dan menyajikan folder `public`. Variabel yang perlu disiapkan di environment Railway: `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD`, dan `FILESYSTEM_DISK=public`. Jangan masukkan nilai rahasia ke repository.
- Siapkan database MySQL kosong untuk migrasi awal, atau pulihkan cadangan database lengkap termasuk tabel `migrations`. Jangan mengimpor tabel ERD tanpa riwayat migrasinya: migrasi awal dapat mengarsipkan tabel lama sebelum membuat skema baru. Railpack menjalankan migrasi Laravel saat startup secara default; gunakan `RAILPACK_SKIP_MIGRATIONS=true` sampai strategi migrasi/pemulihan data dipastikan, lalu jalankan migrasi dengan sengaja.
- Foto admin memerlukan Railway Volume persisten yang dipasang pada `/app/storage/app/public`; filesystem container biasa tidak menjamin file tetap ada setelah deployment/restart. Pastikan symlink `public/storage` tersedia (`php artisan storage:link`) dan uji URL foto setelah deployment.
- Bagian ini hanya catatan kesiapan; aplikasi belum di-deploy dan data lokal belum dipindahkan.

## Modul
Dashboard, Destinasi Wisata, Paket Tiket, Produk Oleh-Oleh/UMKM, Keranjang, Pickup Hub dan Loker, Mitra UMKM, Pesanan & E-Tiket, Pembayaran, Eco-Wallet, Group Trip dan Anggota, Kontribusi Kas, Pengeluaran Trip, Smart Budget dan Rencana, Split Bill dan Tagihan Anggota, Promo, Galeri, Ulasan, Pengguna, dan Riwayat Pengguna.
- Data contoh katalog mengikuti frontoffice PassGo: tiga destinasi dan empat produk UMKM (Mendoan, Getuk Goreng, Keripik Tempe, dan Nopia).
- Pengelolaan Group Trip mencakup trip, anggota, anggaran, dan status. Smart Budget menampilkan rincian pengeluaran per kategori; Split Bill menampilkan pembayar, total, dan bagian per anggota.
- Loker Pickup, Anggota Trip, Kontribusi Kas, Pengeluaran Trip, Tagihan Anggota, dan Rencana Smart Budget disiapkan agar entitas utama frontoffice punya tempat pengelolaan di backoffice.
- Form destinasi menggunakan pilihan rating 1-5 dan jam buka/tutup per jam dari 01:00 sampai 24:00. Data destinasi lama tetap disimpan.
- Menu Paket Tiket tersedia kembali di admin. Menu Kuliner disembunyikan dari admin, tetapi data dan endpoint API-nya tetap dipertahankan agar integrasi katalog tidak terganggu.
- Field kemasan, alergen, dan pre-order disembunyikan pada form Oleh-Oleh; data lama tidak dihapus dan tetap dipertahankan saat record diedit.
- Modul Keranjang admin mengelola record backoffice; belum membaca keranjang live dari Room Android.
- Riwayat Pengguna memuat contoh pesanan wisata/produk serta aktivitas Group Trip dan pengeluaran.
- Data contoh pengguna dibatasi pada satu pelanggan, Raka Pratama, agar mudah dipresentasikan.
- Foto contoh tetap tersedia di `public/assets`; foto katalog yang diunggah admin disimpan lokal melalui Laravel public storage dan dikirim ke Frontoffice melalui API.
- Backoffice ini menyimpan katalog di MySQL dan menyediakan API baca untuk frontoffice Android.
