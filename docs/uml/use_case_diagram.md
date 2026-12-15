# Use Case Diagram — Aplikasi Reservasi Hotel (HotelKu)

Dokumen ini menggambarkan interaksi antara aktor (**Admin**, **Resepsionis**, dan **Client REST API**) dengan seluruh fungsionalitas pada sistem **HotelKu**.

---

## Diagram Use Case

```mermaid
flowchart LR
    Admin(["Admin"])
    Resep(["Resepsionis"])
    ApiClient(["REST API Client"])

    subgraph Sistem["Sistem Informasi Reservasi Hotel (HotelKu)"]
        UC1["Login & Logout (Session)"]
        UC2["Lihat Profil & Ganti Password"]
        UC3["Lihat Dashboard, Chart & Notifikasi Real-time"]
        UC4["Kelola Staff / User (CRUD, Search, Filter, Sort, Paginate)"]
        UC5["Kelola Tipe Kamar (CRUD, Search, Sort, Paginate)"]
        UC6["Kelola Data Kamar & Upload Foto (CRUD, Filter)"]
        UC7["Kelola Data Tamu & Riwayat Reservasi (CRUD)"]
        UC8["Buat & Edit Reservasi (Anti Double-Booking & Tarif Weekday/Weekend)"]
        UC9["Proses Alur Status (Confirm, Check-in, Check-out, Cancel)"]
        UC10["Cetak Invoice PDF & Export Laporan CSV"]
        UC11["Lihat Log Email Simulasi"]
        UC12["Hapus Data Master / Reservasi"]
        UC13["Cek Ketersediaan Kamar & Quote via REST API JSON"]
    end

    %% Relasi Admin
    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12

    %% Relasi Resepsionis
    Resep --> UC1
    Resep --> UC2
    Resep --> UC3
    Resep --> UC5
    Resep --> UC6
    Resep --> UC7
    Resep --> UC8
    Resep --> UC9
    Resep --> UC10
    Resep --> UC11

    %% Relasi REST API Client
    ApiClient --> UC13
```

---

## Deskripsi Aktor & Hak Akses (RBAC)

| Aktor | Deskripsi | Hak Akses Utama |
|---|---|---|
| **Admin** | Pengelola penuh sistem hotel | Seluruh fitur Resepsionis **ditambah** Manajemen Staff (`/users`), hak hapus data master (Tipe Kamar, Kamar, Tamu) dan reservasi (`pending`/`cancelled`). |
| **Resepsionis** | Petugas operasional harian *front desk* | Login/Logout, Profil, Dashboard + Notifikasi, lihat/tambah/edit Tipe Kamar, Kamar, Tamu, buat/edit Reservasi, proses Confirm/Check-in/Check-out/Cancel, cetak Invoice PDF, Export CSV, dan lihat Log Email Simulasi. Tidak memiliki akses ke `/users` maupun aksi hapus permanen. |
| **REST API Client** | Aplikasi eksternal / integrasi | Mengakses endpoint publik `GET /api/rooms` (cek daftar & ketersediaan kamar) serta endpoint terautentikasi `GET /api/reservations/{code}` dan `GET /api/quote`. |

---

## Ringkasan Skenario Use Case Utama

| Kode | Nama Use Case | Controller & Endpoint |
|---|---|---|
| UC-01 | Login, Logout & Proteksi Session | `AuthController` (`/auth/login`, `/auth/logout`) |
| UC-02 | Profil & Ganti Password | `AuthController` (`/auth/profile`, `/auth/change-password`) |
| UC-03 | Dashboard Statistik, Chart.js & Notifikasi Real-time | `DashboardController` (`/dashboard`, `/dashboard/notifications`) |
| UC-04 | Kelola Staff (Khusus Admin) | `UserController` (`/users/*`) |
| UC-05 | Kelola Tipe Kamar *(Modul Anggota 2)* | `RoomTypeController` (`/room-types/*`) |
| UC-06 | Kelola Data Kamar & Upload Foto *(Modul Anggota 2)* | `RoomController` (`/rooms/*`) |
| UC-07 | Kelola Data Tamu & Riwayat Reservasi | `GuestController` (`/guests/*`) |
| UC-08 | Buat & Edit Reservasi + Kalkulasi Tarif | `ReservationController` (`/reservations/create`, `/store`, `/edit`, `/update`) |
| UC-09 | Alur Status (Confirm → Check-in → Check-out / Cancel) | `ReservationController` (`/reservations/confirm`, `/check-in`, `/check-out`, `/cancel`) |
| UC-10 | Cetak Invoice PDF & Export Laporan CSV | `ReservationController` (`/reservations/invoice/{id}`, `/reservations/export`) |
| UC-11 | Preview Log Email Simulasi | `ReservationController` (`/email-logs`) |
| UC-12 | Hapus Data (Khusus Admin) | `UserController`, `GuestController`, `ReservationController`, `RoomTypeController`, `RoomController` |
| UC-13 | REST API Ketersediaan, Status Booking & Quote | `ApiController` (`/api/rooms`, `/api/reservations/{code}`, `/api/quote`) |
