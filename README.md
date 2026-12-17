# Serajaya

Website internal untuk mengelola usaha jasa washing jeans. Antarmuka dibuat responsif untuk laptop, tablet, dan ponsel.

> **Status:** fondasi login, role, dan pencatatan keuangan sudah tersedia. Modul HR serta barang/konsumen masih berupa halaman placeholder dan belum menyimpan data operasional.

## Daftar isi

- [Kebutuhan aplikasi](#kebutuhan-aplikasi)
- [Setup Windows](#setup-windows)
- [Database dan migrasi](#database-dan-migrasi)
- [Akun dan hak akses](#akun-dan-hak-akses)
- [Empat modul sistem](#empat-modul-sistem)
- [Fitur keuangan](#fitur-keuangan)
- [Reset kata sandi dan email](#reset-kata-sandi-dan-email)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Testing dan pemeriksaan](#testing-dan-pemeriksaan)
- [Struktur database](#struktur-database)
- [Struktur folder penting](#struktur-folder-penting)
- [Pemecahan masalah](#pemecahan-masalah)
- [Keamanan dan kesiapan produksi](#keamanan-dan-kesiapan-produksi)
- [Rencana modul berikutnya](#rencana-modul-berikutnya)

## Kebutuhan aplikasi

- PHP **8.3 atau lebih baru**.
- Composer.
- PostgreSQL yang berjalan.
- Ekstensi PHP `pdo_pgsql` untuk aplikasi dan `pdo_sqlite` untuk menjalankan test.
- Browser modern.

Periksa PHP yang dipakai terminal Windows:

```powershell
Get-Command php
php -v
php --ini
php -m
```

Pastikan `php --ini` menunjukkan konfigurasi PHP yang benar dan daftar modul mencakup `pdo_pgsql`, `openssl`, `mbstring`, dan `fileinfo`. Untuk test, aktifkan juga `pdo_sqlite` dan `sqlite3`.

> Di Windows, beberapa instalasi PHP dapat terpasang bersamaan (misalnya PHP bawaan Laragon dan PHP lain). Gunakan instalasi yang sama untuk `php artisan`, Composer, dan server; aktifkan ekstensi database di `php.ini` milik PHP yang tampil pada `Get-Command php`.

## Setup Windows

Buka PowerShell pada direktori proyek:

```powershell
cd D:\project\serajaya
```

Siapkan konfigurasi lokal jika `.env` belum ada:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Edit `.env` dan sesuaikan koneksi PostgreSQL lokal:

```dotenv
APP_NAME=Serajaya
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=serajaya
DB_USERNAME=postgres
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
```

`APP_KEY` akan diisi oleh `php artisan key:generate`; jangan mengosongkannya dan jangan membagikan nilainya. Isi `DB_PASSWORD` dengan kata sandi PostgreSQL lokal Anda. Contoh di atas tidak menyertakan kata sandi.

Siapkan database PostgreSQL bernama `serajaya` jika belum ada. Database harus dapat diakses dari kredensial pada `.env`. Setelah itu lanjut ke [migrasi](#database-dan-migrasi).

## Database dan migrasi

PostgreSQL adalah database utama untuk akun, role, kategori, transaksi, session login, cache, dan antrean pekerjaan. Sesi login menggunakan tabel `sessions` di PostgreSQL (`SESSION_DRIVER=database`).

Jalankan migrasi beserta data awal role dan kategori:

```powershell
php artisan migrate --seed
```

Perintah tersebut **tidak membuat akun admin**. Seeder utama hanya mengisi empat role dan kategori keuangan. Migrasi menyediakan tabel `sessions` sehingga sesi web juga dapat menggunakan PostgreSQL.

Perintah database yang berguna:

```powershell
# Lihat status migrasi
php artisan migrate:status

# Terapkan migrasi baru
php artisan migrate

# Jalankan ulang data awal role dan kategori (aman untuk diulang)
php artisan db:seed
```

Jangan gunakan `migrate:fresh` pada database yang berisi data penting: perintah tersebut menghapus semua tabel lalu membuat ulang skema.

## Akun dan hak akses

Pendaftaran publik tidak tersedia. Akun dibuat melalui terminal; kata sandi diminta secara tersembunyi, perlu dikonfirmasi, minimal **10 karakter**, lalu disimpan dalam bentuk hash.

Buat akun admin pertama atau akun staff:

```powershell
php artisan serajaya:user:create
```

Isi nama, email, pilih role dari daftar, lalu masukkan dan konfirmasi kata sandi. Pilihan role:

| Key | Nama | Modul |
|---|---|---|
| `admin` | Admin / Bos | Dashboard pemilik usaha. |
| `finance` | Staff Keuangan | Buku kas dan rekening. |
| `hr` | Staff HR | Karyawan, absensi, dan penggajian. |
| `operations` | Staff Operasional | Konsumen, barang, status cucian, dan pembayaran. |

Empat role sudah terdaftar, tetapi saat ini baru fondasi akses, dashboard admin sederhana, dan modul keuangan yang benar-benar berjalan. HR dan operasional masih berupa halaman placeholder; rincian di bawah adalah cakupan yang direncanakan, bukan fitur yang sudah aktif. Pembatasan role dilakukan pada route server, bukan hanya dengan menyembunyikan navigasi.

Ada pula seeder admin interaktif yang hanya membuat akun admin:

```powershell
php artisan db:seed --class="Database\Seeders\AdminUserSeeder"
```

Seeder tersebut membutuhkan role admin yang dibuat oleh `php artisan migrate --seed`, dan tidak menjalankan migrasi. Jika menggunakan perintah `serajaya:user:create`, seeder admin ini tidak perlu dijalankan.

Login tersedia di `http://localhost:8000/login`. Keluar melalui tombol **Keluar**. Route pendaftaran seperti `/register` tidak tersedia.

### Route utama

| URL | Fungsi | Role |
|---|---|---|
| `/login` | Masuk | Publik |
| `/forgot-password` | Meminta tautan reset kata sandi | Publik |
| `/` | Mengarahkan pengguna ke beranda sesuai role | Pengguna login |
| `/admin/dashboard` | Dashboard admin | Admin |
| `/keuangan` | Ringkasan dan riwayat keuangan | Staff Keuangan |
| `/keuangan/transaksi/create` | Form transaksi baru | Staff Keuangan |
| `/keuangan/kategori` | Mengelola kategori transaksi | Staff Keuangan |
| `/hr` | Placeholder modul HR | Staff HR |
| `/operasional` | Placeholder barang/konsumen | Staff Operasional |

## Empat modul sistem

Bagian ini merangkum tujuan dan batas tanggung jawab setiap role. Detail pencatatan keuangan yang sudah berjalan ada pada [Fitur keuangan](#fitur-keuangan). Tiga modul lainnya adalah rancangan berdasarkan kebutuhan usaha dan harus dibuat sebelum dipakai untuk data nyata.

### 1. Admin / Bos

Admin adalah pemilik usaha dan menggunakan sistem untuk **melihat dashboard**, bukan mencatat transaksi operasional.

**Rencana dashboard pemilik:**

- Ringkasan pemasukan dan pengeluaran berdasarkan periode.
- Pengeluaran dipisahkan antara rumah dan perusahaan.
- Informasi jumlah karyawan dan lama bekerja.
- Riwayat gaji karyawan, termasuk perbandingan untuk rentang satu tahun atau lebih setelah data penggajian tersedia.
- Ringkasan status pekerjaan, pembayaran, dan piutang setelah modul operasional tersedia.

**Yang tersedia sekarang:** dashboard hanya menunjukkan jumlah akun staff, jumlah role, dan kesiapan modul. Dashboard belum memuat laporan keuangan, data karyawan, lama kerja, atau riwayat gaji. Admin saat ini juga tidak memiliki akses ke route staff keuangan; akses baca laporan khusus pemilik perlu dirancang sebagai izin terpisah agar dashboard dapat melihat laporan tanpa memberi hak mencatat atau mengubah transaksi.

### 2. Staff Keuangan

Staff keuangan bertanggung jawab atas pencatatan arus uang:

- Pemasukan dan pengeluaran dengan tanggal, kategori, nominal, keterangan, serta metode tunai atau rekening.
- Pengeluaran diberi tujuan rumah atau perusahaan supaya laporan keduanya dapat dipisahkan.
- Pemindahan saldo tunai ↔ rekening dicatat sebagai transfer internal.
- Saldo awal, saldo tunai, saldo rekening, laporan bulanan, dan riwayat transaksi.
- Kategori dapat ditambah dan dinonaktifkan.

**Yang tersedia sekarang:** fitur di atas tersedia pada modul keuangan. Buku transaksi dan rekening rumah/perusahaan tidak dipisah menjadi rekening terpisah; jenis pengeluaran membedakan tujuan laporan. Lihat [Fitur keuangan](#fitur-keuangan).

### 3. Staff HR

HR mengelola informasi karyawan dan proses penggajian:

- CRUD data karyawan beserta tanggal mulai kerja dan status kerja untuk menghitung lama bekerja.
- Menetapkan tarif gaji per hari dan tarif lembur per jam.
- Mencatat absensi harian melalui checklist, dengan identitas karyawan, tanggal, dan status kehadiran.
- Mencari dan memilih karyawan saat menyiapkan gaji.
- Mengisi hari kerja melalui kalender atau input manual, lalu mencatat lembur dalam jam.
- Menghitung total gaji dari hari kerja dan tarif harian, ditambah lembur dan tarif per jam; riwayat hasil disimpan agar laporan periode lalu tidak berubah ketika tarif diperbarui.

Informasi gaji dan data pribadi karyawan hanya boleh terlihat oleh role yang berwenang. Staff operasional tidak seharusnya dapat membuka tarif atau riwayat gaji. **Yang tersedia sekarang:** route HR hanya menampilkan placeholder; tabel karyawan, absensi, dan penggajian belum dibuat.

### 4. Staff Operasional — Barang dan Konsumen

Staff operasional menangani pesanan washing jeans dan riwayat pekerjaan:

- CRUD data konsumen dan barang/pesanan yang masuk.
- Mencatat barang keluar atau selesai diproses.
- Menampilkan riwayat barang/pesanan sebelumnya per konsumen.
- Memisahkan status pengambilan barang dari status pembayaran, misalnya **belum diambil** dan **sudah diambil**, serta **belum bayar**, **dibayar sebagian**, dan **lunas**.
- Menampilkan sisa tagihan sebagai piutang jika pembayaran belum lunas.

Desain perlu menjaga riwayat pembayaran supaya pembayaran sebagian menambah jumlah yang sudah dibayar dan memperbarui sisa piutang tanpa menghapus transaksi sebelumnya. Penerimaan pembayaran dari konsumen juga perlu diselaraskan dengan buku pemasukan modul keuangan agar tidak dihitung dua kali.

**Yang tersedia sekarang:** route operasional hanya menampilkan placeholder; data konsumen, barang, status pengambilan, pembayaran, dan piutang belum disimpan.

## Fitur keuangan

Modul saat ini menyediakan:

- Pemasukan dengan kategori dan metode tunai atau rekening.
- Pengeluaran dengan kategori, metode, dan tujuan **perusahaan** atau **rumah**.
- Saldo awal untuk mencatat posisi kas sebelum aplikasi digunakan.
- Pemindahan uang tunai ↔ rekening. Pemindahan harus mempunyai sumber dan tujuan berbeda.
- Ringkasan pemasukan dan pengeluaran berdasarkan bulan, termasuk pemisahan pengeluaran rumah dan perusahaan.
- Saldo berjalan terpisah untuk tunai dan rekening.
- Filter periode, jenis transaksi, dan tujuan pengeluaran.
- Kategori pemasukan/pengeluaran yang dapat ditambahkan atau dinonaktifkan. Kategori yang pernah dipakai tetap terkait dengan transaksi lama.
- Riwayat mencatat pengguna yang membuat transaksi dan, jika transaksi diubah, pengguna yang terakhir mengubahnya.

Semua jenis transaksi tersimpan dalam satu buku keuangan. Tunai dan rekening adalah dua metode saldo dalam buku yang sama, bukan rekening bank terpisah. Pemindahan internal tidak dihitung sebagai pemasukan atau pengeluaran. Saldo adalah saldo berjalan dari seluruh riwayat; kartu ringkasan pemasukan/pengeluaran dan riwayat mengikuti bulan yang dipilih. Tanggal transaksi tidak boleh di masa depan. Nominal menggunakan bilangan rupiah bulat positif.

Sebelum mencatat transaksi harian, input posisi uang saat ini menggunakan transaksi **Saldo awal** untuk metode tunai dan/atau rekening.

### Kategori awal

Seeder utama membuat kategori berikut:

- **Pemasukan:** Jasa pencucian, Pendapatan lain-lain.
- **Pengeluaran:** Operasional, Bahan dan perlengkapan, Listrik dan air, Transportasi, Gaji, Pengeluaran lain-lain.

Kategori dapat dikelola di halaman **Kategori**. Nama kategori unik untuk setiap jenis transaksi.

## Reset kata sandi dan email

Form **Lupa kata sandi?** menghasilkan token reset menggunakan penyimpanan `password_reset_tokens`. Kata sandi baru perlu dikonfirmasi dan minimal 10 karakter.

Konfigurasi lokal bawaan:

```dotenv
MAIL_MAILER=log
```

Dalam mode `log`, aplikasi **tidak mengirim email sungguhan**. Pesan reset ditulis ke:

```text
storage/logs/laravel.log
```

Untuk pengiriman email sungguhan, atur kredensial SMTP dari penyedia email di `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=host-smtp-anda
MAIL_PORT=587
MAIL_USERNAME=username-smtp
MAIL_PASSWORD=password-smtp
MAIL_FROM_ADDRESS=alamat-pengirim-anda
MAIL_FROM_NAME="${APP_NAME}"
```

Gunakan nilai yang disediakan penyedia email dan jangan memasukkan kredensial ke Git. Pesan reset hanya dikirim kepada alamat email yang terdaftar; respons aplikasi tidak membocorkan apakah sebuah alamat ditemukan.

## Menjalankan aplikasi

Jalankan server pengembangan Laravel:

```powershell
php artisan serve
```

Buka [http://localhost:8000](http://localhost:8000).

Untuk menghentikan server, tekan `Ctrl+C` pada terminal yang menjalankan `artisan serve`. Jika port 8000 sudah digunakan:

```powershell
php artisan serve --port=8001
```

Website dapat digunakan di ponsel/tablet selama perangkat berada pada jaringan yang dapat menjangkau komputer server. `localhost` pada ponsel menunjuk ke ponsel itu sendiri. Untuk akses LAN lokal, jalankan server dengan host `0.0.0.0`, atur `APP_URL` ke alamat IP komputer yang dapat dijangkau, dan konfigurasikan firewall Windows sesuai kebutuhan. Jangan mengekspos server pengembangan Laravel langsung ke internet.

## Testing dan pemeriksaan

Jalankan test otomatis:

```powershell
php artisan test
```

Test menggunakan SQLite in-memory, bukan database operasional PostgreSQL. PHP CLI yang dipakai harus mengaktifkan `pdo_sqlite` dan `sqlite3`. Test mencakup autentikasi dan reset kata sandi, pembatasan akses role, serta pencatatan dan saldo keuangan.

Periksa format kode PHP:

```powershell
vendor\bin\pint --test
```

## Struktur database

Tabel penting:

| Tabel | Kegunaan |
|---|---|
| `users` | Akun dan kredensial ter-hash, terhubung ke role. |
| `roles` | Role admin, finance, HR, dan operations. |
| `password_reset_tokens` | Token sementara reset kata sandi. |
| `sessions` | Sesi login yang disimpan di PostgreSQL. |
| `finance_categories` | Kategori pemasukan dan pengeluaran, termasuk status aktif. |
| `finance_transactions` | Buku transaksi, nilai, metode, kategori, keterangan, serta pembuat/pengubah. |
| `cache`, `cache_locks` | Penyimpanan cache Laravel. |
| `jobs`, `job_batches`, `failed_jobs` | Antrean pekerjaan Laravel. |
| `migrations` | Catatan migrasi skema yang telah dijalankan. |

Perubahan struktur data dibuat melalui migration Laravel di `database/migrations`; jangan membuat tabel aplikasi manual di luar migration.

## Struktur folder penting

```text
app/
  Console/Commands/       Perintah pembuatan akun terminal
  Http/Controllers/       Login, dashboard, dan transaksi
  Http/Middleware/        Pembatasan akses berdasarkan role
  Models/                 User, Role, FinanceCategory, FinanceTransaction
database/
  migrations/             Perubahan struktur PostgreSQL
  seeders/                Role, kategori awal, dan seeder admin interaktif
resources/views/          Template halaman Blade
public/css/               CSS responsif
routes/web.php            Route web dan pembatasan role
tests/Feature/            Test fitur dan hak akses
```

## Pemecahan masalah

### `could not find driver` saat menjalankan `php artisan`

Terminal kemungkinan menggunakan PHP yang berbeda dari server web, atau ekstensi database belum aktif. Cari executable yang dipakai:

```powershell
Get-Command php
php --ini
php -m
```

Aktifkan `pdo_pgsql` pada `php.ini` yang dilaporkan `php --ini`, lalu buka terminal baru dan pastikan `php -m` menampilkan `pdo_pgsql`. Untuk test, pastikan juga `pdo_sqlite` dan `sqlite3` aktif.

### `password authentication failed for user`

Pastikan `DB_USERNAME` dan `DB_PASSWORD` di `.env` sesuai dengan akun PostgreSQL, lalu bersihkan cache konfigurasi:

```powershell
php artisan config:clear
php artisan migrate:status
```

Jangan membagikan kata sandi database saat meminta bantuan.

### `MissingAppKeyException`

Buat key untuk lingkungan lokal, lalu restart server:

```powershell
php artisan key:generate
php artisan config:clear
```

Jangan mengganti `APP_KEY` pada aplikasi yang sudah dipakai tanpa memahami dampaknya terhadap data terenkripsi dan cookie/session.

### Session atau tabel belum tersedia

Pastikan `.env` memuat `SESSION_DRIVER=database`, PostgreSQL dapat dijangkau, lalu jalankan:

```powershell
php artisan migrate --seed
php artisan config:clear
```

Jika mengubah `php.ini` atau mengganti executable PHP, hentikan dan mulai ulang server `artisan serve` dengan PHP yang sama dengan terminal.

### Login gagal karena belum ada akun

Seeder dasar tidak membuat pengguna. Buat akun lewat:

```powershell
php artisan serajaya:user:create
```

Pilih `admin` untuk membuat akun admin. Sistem tidak menyediakan email atau kata sandi admin default.

## Keamanan dan kesiapan produksi

- Simpan `.env` hanya pada mesin/server yang berwenang. Jangan commit, menyalin ke issue, atau membagikan isinya.
- Gunakan akun PostgreSQL dengan hak minimum dan kata sandi kuat; hindari akun `postgres` untuk aplikasi produksi.
- Sebelum aplikasi diakses publik, gunakan HTTPS, atur `APP_ENV=production`, `APP_DEBUG=false`, dan konfigurasi cache/deployment sesuai Laravel.
- Atur SMTP produksi dengan kredensial khusus aplikasi.
- Batasi akses jaringan ke database dan server.
- Pendaftaran terbuka tidak tersedia; buat akun hanya untuk pengguna yang berwenang.
- Uji backup dan pemulihan database sebelum menyimpan data operasional penting.
- `artisan serve` hanya server pengembangan, bukan server produksi.

## Urutan pengembangan berikutnya

Empat modul dan role sudah dijelaskan pada [Empat modul sistem](#empat-modul-sistem). Daftar ini adalah **urutan pengerjaan lanjutan**, bukan daftar jumlah modul:

1. **HR:** data karyawan dan riwayat kerja, tarif harian/jam lembur, checklist absensi, perhitungan gaji dan lembur.
2. **Barang dan konsumen:** data konsumen, barang masuk/keluar dan riwayat per konsumen, status cucian, pembayaran lunas/sebagian, serta piutang.
3. **Perluasan dashboard Admin:** laporan usaha, ringkasan lintas modul, dan riwayat karyawan setelah sumber datanya tersedia; akses tetap baca-saja sesuai kebutuhan pemilik.
4. **Absensi QR:** peningkatan cara input setelah checklist manual tersedia dan stabil; ini fitur lanjutan modul HR, bukan role/modul kelima.

Perubahan modul sebaiknya dibuat bertahap melalui migration, model, validasi, pembatasan role, halaman responsif, dan test.
