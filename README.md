# Car Washing Booking System

## Deskripsi Proyek

Sistem booking cuci mobil yang dibangun dengan Laravel 12. Sistem ini terdiri dari 5 tabel utama: Users, Kendaraan, Layanan, Bookings, dan Pembayaran dengan relasi yang saling terhubung untuk mengelola proses booking cuci mobil secara komprehensif.

## Entity Relationship Diagram (ERD)

![ERD Car Washing Booking System](image.png)

_File ERD sumber: [erd.drawio](erd.drawio)_

## Skema Database

### Tabel Users

- **id_user** (Primary Key)
- **nama** (string) - Nama lengkap user
- **email** (string, unique) - Email user untuk login
- **no_hp** (string, nullable, max 30) - Nomor handphone
- **password** (string) - Password terenkripsi
- **role** (enum: 'cust', 'staff', 'manager') - Role user, default 'cust'
- **dibuat_pada** (timestamp) - Waktu pembuatan record
- **diperbarui_pada** (timestamp) - Waktu update terakhir

### Tabel Kendaraan

- **id_kendaraan** (Primary Key)
- **jenis_kendaraan** (string) - Jenis kendaraan (mobil, motor, truk, dll)
- **merek** (string) - Merek kendaraan
- **model** (string) - Model kendaraan
- **warna** (string) - Warna kendaraan
- **no_polisi** (string, unique) - Nomor polisi kendaraan
- **dibuat_pada** (timestamp) - Waktu pembuatan record
- **diperbarui_pada** (timestamp) - Waktu update terakhir

### Tabel Layanan

- **id_layanan** (Primary Key)
- **nama_layanan** (string) - Nama layanan cuci
- **deskripsi** (text, nullable) - Deskripsi layanan
- **durasi_menit** (integer) - Durasi layanan dalam menit
- **harga_dasar** (decimal 10,2) - Harga dasar layanan
- **dibuat_pada** (timestamp) - Waktu pembuatan record
- **diperbarui_pada** (timestamp) - Waktu update terakhir

### Tabel Bookings

- **id_booking** (Primary Key)
- **id_user** (Foreign Key) - Referensi ke users.id_user
- **id_kendaraan** (Foreign Key) - Referensi ke kendaraan.id_kendaraan
- **id_layanan** (Foreign Key) - Referensi ke layanan.id_layanan
- **waktu_mulai** (dateTime) - Waktu mulai booking
- **waktu_selesai** (dateTime) - Waktu selesai booking
- **status_pemesanan** (enum: 'pending', 'confirmed', 'in_progress', 'completed', 'cancelled') - Status booking
- **catatan** (text, nullable) - Catatan tambahan dari customer
- **total_harga** (decimal 10,2) - Total biaya booking
- **dibuat_pada** (timestamp) - Waktu pembuatan record
- **diperbarui_pada** (timestamp) - Waktu update terakhir

### Tabel Pembayaran

- **id_pembayaran** (Primary Key)
- **id_booking** (Foreign Key) - Referensi ke bookings.id_booking
- **metode_pembayaran** (string) - Metode pembayaran (cash, transfer, card, ewallet)
- **jumlah_bayar** (decimal 10,2) - Jumlah yang dibayar
- **status_bayar** (enum: 'pending', 'paid', 'failed', 'refunded') - Status pembayaran
- **dibuat_pada** (timestamp) - Waktu pembuatan record
- **diperbarui_pada** (timestamp) - Waktu update terakhir

### Constraint dan Indeks

- **UNIQUE INDEX** pada email di tabel users
- **UNIQUE INDEX** pada no_polisi di tabel kendaraan
- **INDEX** pada waktu_mulai di tabel bookings untuk optimasi query
- **UNIQUE CONSTRAINT** pada kombinasi (id_user, waktu_mulai) di tabel bookings
- **FOREIGN KEY** dengan CASCADE DELETE pada semua relasi

### Constraint dan Indeks

- **UNIQUE INDEX** pada email di tabel users
- **INDEX** pada waktu_mulai di tabel bookings untuk optimasi query
- **UNIQUE CONSTRAINT** pada kombinasi (id_user, waktu_mulai) sebagai guard sederhana
- **FOREIGN KEY** id_user dengan CASCADE DELETE

## Relasi Database

```
Users (1) ←→ (M) Bookings (1) ←→ (1) Pembayaran
Kendaraan (1) ←→ (M) Bookings
Layanan (1) ←→ (M) Bookings
```

- Users dapat memiliki banyak booking
- Kendaraan dapat digunakan untuk banyak booking
- Layanan dapat dipilih untuk banyak booking
- Setiap booking memiliki satu pembayaran

## Cara Menjalankan

1. **Install Dependencies**

   ```bash
   cd laravel
   composer install
   npm install
   ```

2. **Setup Environment**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Buat Database**

   - Buka MySQL/phpMyAdmin dan buat database baru:
   ```sql
   CREATE DATABASE internbwa;
   ```

4. **Konfigurasi Database**

   - File `.env` sudah dikonfigurasi untuk database `internbwa`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=internbwa
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   - Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` jika diperlukan

5. **Jalankan Migration**

   ```bash
   php artisan migrate
   ```

6. **Jalankan Server**
   ```bash
   php artisan serve
   ```

## Struktur Direktori

```
laravel/
├── database/
│   ├── migrations/
│   │   ├── 2025_09_18_100001_create_users_table.php
│   │   ├── 2025_09_18_100002_create_kendaraan_table.php
│   │   ├── 2025_09_18_100003_create_layanan_table.php
│   │   ├── 2025_09_18_100005_create_bookings_table.php
│   │   └── 2025_09_18_100006_create_pembayaran_table.php
│   ├── factories/
│   ├── seeders/
│   └── database.sqlite
├── routes/
│   ├── api.php
│   └── web.php
└── app/
    ├── Models/
    └── Http/Controllers/
```

## Catatan Desain

### Timestamps Kustom

- Menggunakan nama kolom `dibuat_pada` dan `diperbarui_pada` alih-alih `created_at` dan `updated_at` untuk konsistensi dengan konvensi bahasa Indonesia
- Timestamps menggunakan `useCurrent()` dan `useCurrentOnUpdate()` untuk automatic handling

### Validasi Overlap Waktu

- Constraint UNIQUE(id_user, waktu_mulai) hanya mencegah booking dengan waktu mulai yang sama persis
- Validasi overlap interval waktu_mulai–waktu_selesai harus dilakukan di level aplikasi (Laravel validation rules atau business logic)

### Engine dan Charset

- Menggunakan engine InnoDB untuk mendukung foreign key constraints dan transactions
- Charset utf8mb4 untuk mendukung emoji dan karakter Unicode penuh

## Teknologi yang Digunakan

- **Framework**: Laravel 12
- **Database**: MySQL dengan engine InnoDB
- **PHP**: 8.2+
- **Composer**: Dependency management
