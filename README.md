# Aplikasi Reservasi Hotel (PHP OOP MVC)

Proyek Ujian Akhir Semester (UAS) Mata Kuliah **Pemrograman Berorientasi Objek (PBO)** — Universitas Kristen Krida Wacana (UKRIDA).

Aplikasi web **Sistem Informasi Reservasi Hotel** yang dibangun menggunakan **Native PHP Object-Oriented Programming (OOP)** dengan pola **MVC Sederhana** dan database **MySQL**.

---

## Anggota Kelompok (3 Orang)

| No | Nama | NIM | Role / Modul Utama |
|---|---|---|---|
| 1 | Dave Milano | 422024011 | Core OOP, Database, Auth & Dashboard + Chart |
| 2 | raiden Varelino Halim | 422024009 | Master Tipe Kamar, Kamar (+ Upload Foto), Search/Filter/Pagination |
| 3 | Glory Melianna Simanjuntak | 422024021 | Manajemen Tamu, Transaksi Reservasi (Polymorphism Tarif), PDF/Email Simulation & API |

---

## Konsep OOP yang Diterapkan

- **Class & Object**: `≥ 8 class` terpisah pada `src/Core`, `src/Models`, `src/Controllers`, `src/Services`, `src/Contracts`, dan `src/Exceptions`.
- **Encapsulation**: Properti `private` / `protected` dengan getter, setter, dan validasi internal.
- **Inheritance**: `BaseModel` → `User`, `RoomType`, `Room`, `Guest`, `Reservation`, `EmailLog`; `BaseController` → seluruh Controller; `RoomRate` → `WeekdayRate`, `WeekendRate`.
- **Polymorphism (Method Overriding)**: Override `validate()` pada model dan `calculate()` pada strategi tarif kamar.
- **Abstraction**: `abstract class BaseModel`, `abstract class BaseController`, `abstract class RoomRate`, serta `interface ExportableInterface`.
- **Constructor & Static Method**: `__construct()` untuk dependency/state objek; `Database::getInstance()`, `Session::get()`, `Validator::sanitize()`.
- **Namespace & Exception Handling**: PSR-4 style namespace (`App\...`) dengan `try-catch` (`PDOException` & `AppException`).

---

## Fitur Sistem

### Fitur Wajib
- Authentication (Login, Logout, Session, Role Admin & Resepsionis)
- Dashboard Ringkas & Statistik Okupansi
- CRUD Lengkap (Tambah, Edit, Hapus, Detail) pada 4 entitas berelasi: **Tipe Kamar**, **Kamar**, **Tamu**, dan **Reservasi**

### Fitur Tambahan & Bonus
- Search, Filter, Sorting, dan Pagination
- Upload Foto Kamar dengan validasi tipe & ukuran
- Dashboard Chart (Chart.js)
- Email Simulation Log (preview konfirmasi booking)
- Export Invoice PDF & Laporan CSV
- REST API Sederhana (`/api/rooms`, `/api/reservations`)
- Docker Deployment (`Dockerfile` & `docker-compose.yml`)

---

## Cara Menjalankan Proyek

### Opsi 1 — Lokal (WAMP / XAMPP / Laragon)
1. Salin `config/config.example.php` menjadi `config/config.php` dan sesuaikan koneksi MySQL serta `base_url`.
2. Aktifkan `rewrite_module` pada Apache dan arahkan server ke folder proyek.
3. Import [database/hotel_reservation.sql](database/hotel_reservation.sql) melalui phpMyAdmin.
4. Buka `http://localhost/projek-uas-OOP/public` dan login dengan akun demo:
   - Admin: `admin` / `password`
   - Resepsionis: `resepsionis` / `password`

### Opsi 2 — Docker Deployment
1. Pastikan Docker Desktop berjalan, lalu jalankan dari root folder proyek:
   ```bash
   docker compose up -d --build
   ```
2. Database MySQL akan otomatis di-import dari `database/hotel_reservation.sql`.
3. Akses layanan:
   - **Aplikasi Web:** `http://localhost:8080`
   - **phpMyAdmin:** `http://localhost:8081` (server: `db`, user: `hotel_user`, pass: `hotel_pass`)
4. Untuk menghentikan container: `docker compose down`
