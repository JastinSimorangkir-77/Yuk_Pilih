# Yuk_Pilih — Sistem Pemungutan Suara Anonim

Aplikasi web dan REST API **Yuk_Pilih** untuk **Modul C (Sisi Server) LKS Internal SMK Bina Mandiri Multimedia 2026**. Dibangun dengan **Laravel 12**, **JWT Auth** (`php-open-source-saver/jwt-auth`), dan **MySQL** untuk menyelenggarakan jajak pendapat yang terbuka bagi seluruh pengguna dari divisi mana pun, dengan tetap menjaga kerahasiaan pilihan setiap pemilih.

## Teknologi yang Digunakan

- **Backend:** Laravel 12 (PHP 8.2+)
- **Database:** MySQL (`db_yuk_pilih`)
- **Autentikasi:** `php-open-source-saver/jwt-auth` (TTL 24 jam + token blacklist saat logout)
- **Frontend:** Laravel Blade, Tailwind CSS, Alpine.js
- **Zona Waktu:** `Asia/Jakarta` (sinkronisasi waktu server)

## Fitur Utama

- **Autentikasi JWT (24 Jam):** Login, cek profil, ganti sandi, dan logout dengan *token invalidation* (blacklist) sehingga token lama langsung tidak berlaku.
- **Wajib Ganti Sandi Akun Baru:** Akun yang masih menggunakan sandi bawaan (misalnya hasil impor CSV) otomatis diarahkan untuk mengganti kata sandi sebelum bisa mengakses fitur voting atau endpoint poll.
- **Manajemen Jajak Pendapat (Role-Based):** Admin dapat membuat dan menghapus poll; User dapat melihat daftar poll, mencari judul, dan memfilter status (*Semua*, *Sedang Berjalan*, *Selesai*).
- **Voting Anonim Terbuka & Anti-Double Vote:** Siapa pun dari divisi mana pun dapat ikut memilih tanpa dibatasi pembobotan divisi (**1 pengguna = 1 suara** per poll). Duplikasi suara dicegah di level database dengan *unique constraint* `(user_id, poll_id)`, dan identitas pemilih tidak pernah ditampilkan pada hasil akhir.
- **Rekapitulasi Suara Langsung (Agregat):** Perolehan suara dihitung murni berdasarkan jumlah suara terbanyak dan persentase tiap pilihan—hanya ditampilkan kepada pengguna yang berhak melihat hasil (Admin, atau User setelah memberikan suara / poll berakhir).
- **Live Countdown Sinkron Server:** Penghitung waktu mundur menyesuaikan selisih waktu server (`Asia/Jakarta`) dan perangkat pengguna.
- **Modal Konfirmasi Vote & Grafik Hasil:** Konfirmasi sebelum suara dikirim, bar chart perbandingan jumlah suara dan persentase antar pilihan, serta ekspor rekap hasil ke CSV untuk Admin.
- **Impor Akun CSV Idempoten:** Perintah Artisan `php artisan import:users` untuk menambahkan banyak akun sekaligus dengan *hashing* `bcrypt` tanpa risiko duplikasi jika dijalankan berulang kali.

## Mekanisme Voting & Perhitungan Hasil

- **Satu orang, satu suara:** Setiap pengguna terdaftar (apa pun divisinya) memiliki hak suara yang sama (**1 suara** per poll).
- **Anonimitas penuh:** Sistem hanya mencatat bahwa seorang pengguna *sudah berpartisipasi* pada suatu poll untuk mencegah *double voting*, sementara rekapitulasi hasil hanya menampilkan total suara dan persentase per pilihan.
- **Penentuan pemenang:** Pilihan dengan total suara terbanyak menjadi pemenang. Jika dua atau lebih pilihan memperoleh jumlah suara tertinggi yang sama, status poll ditampilkan sebagai **Seri**.

## Daftar Endpoint REST API

### Autentikasi (`/api/auth`)

| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/login` | Publik | Login dan mendapatkan JWT token (24 jam) |
| `POST` | `/api/auth/logout` | Auth | Logout dan memasukkan token ke blacklist |
| `POST` | `/api/auth/me` | Auth | Menampilkan profil pengguna yang sedang login |
| `POST` | `/api/auth/reset_password` | Auth | Mengganti sandi dan menonaktifkan flag sandi bawaan |

### Jajak Pendapat (`/v1/api/poll`)

| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `POST` | `/v1/api/poll` | Admin | Membuat poll baru beserta pilihan dan batas waktu |
| `GET` | `/v1/api/poll` | Admin & User | Daftar poll (mendukung filter status & pencarian judul) |
| `GET` | `/v1/api/poll/{poll_id}` | Admin & User | Detail poll & rekap jumlah suara (jika berhak melihat) |
| `POST` | `/v1/api/poll/{poll_id}/vote/{choice_id}` | User | Mengirim suara anonim (1 kali per poll) |
| `DELETE` | `/v1/api/poll/{poll_id}` | Admin | Menghapus poll |

## Akun Pengujian Bawaan (`DatabaseSeeder`)

| Role | Username | Password | Divisi | Status Sandi |
| :--- | :--- | :--- | :--- | :--- |
| Admin | `admin` | `admin123` | TI | Sudah diganti |
| User | `user_baru` | `123456` | Pembayaran | Sandi bawaan (wajib ganti saat login) |
| User | `user_pembayaran1` | `password123` | Pembayaran | Sudah diganti |
| User | `user_pengadaan1` | `password123` | Pengadaan | Sudah diganti |
| User | `user_ti1` | `password123` | TI | Sudah diganti |
| User | `user_ti2` | `password123` | TI | Sudah diganti |

> Kolom divisi pada akun hanya berfungsi sebagai data profil pengguna, tidak membatasi hak pilih maupun memengaruhi bobot suara.

## Cara Menjalankan Secara Lokal

### Prasyarat
- PHP **8.2** atau lebih baru (disarankan sesuai kompatibilitas Laravel 12)
- Composer
- MySQL (pastikan database `db_yuk_pilih` sudah dibuat)
- Node.js & NPM (opsional jika ingin membangun ulang aset Tailwind CSS)

### Langkah Instalasi

```bash
# 1. Instal dependensi PHP
composer install

# 2. Salin konfigurasi environment dan buat application key & JWT secret
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Sesuaikan koneksi database dan masa berlaku token di file `.env`:

```env
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_yuk_pilih
DB_USERNAME=root
DB_PASSWORD=

JWT_TTL=1440
```

Lanjutkan dengan migrasi, seeder, dan menjalankan server:

```bash
# 3. Jalankan migrasi dan data awal
php artisan migrate:fresh --seed

# 4. (Opsional) Impor akun tambahan dari CSV (aman dijalankan berulang kali)
php artisan import:users users.csv

# 5. (Opsional) Build aset frontend
npm install && npm run build

# 6. Jalankan server lokal
php artisan serve
```

Aplikasi dapat diakses di `http://127.0.0.1:8000`.

## Pengujian

Jalankan seluruh *feature test* otomatis dengan perintah:

```bash
php artisan test
```

Skenario utama yang diuji:
- Login JWT, kewajiban ganti sandi untuk akun `user_baru`, dan blacklist token saat logout.
- Proteksi role (`403 Forbidden` saat User mencoba membuat atau menghapus poll).
- Pencegahan *double vote* (`409 Conflict`) dan penolakan suara pada poll yang sudah lewat batas waktu.
- Kebebasan voting dari divisi mana pun (1 pengguna = 1 suara anonim) dan akurasi total suara serta persentase pilihan.
- Pembatasan tampilan hasil voting bagi pengguna yang belum berhak melihatnya.
- Idempotensi perintah `php artisan import:users users.csv` saat dijalankan dua kali berturut-turut.

## Diagram Basis Data

Dokumentasi skema tabel dan relasi basis data tersedia pada berkas `db-diagram.pdf`.
