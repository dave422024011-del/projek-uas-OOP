# Laporan & Checklist Pengujian — Aplikasi Reservasi Hotel (HotelKu)

Dokumen ini berisi hasil pengujian otomatis (sintaks, unit OOP, validasi Docker), metrik kepatuhan rubrik UAS PBO, skenario pengujian *black-box* (WAMP & Docker), serta daftar screenshot yang perlu dilampirkan di `docs/screenshots/`.

---

## 1. Metrik Kepatuhan Ketentuan Teknis (Terverifikasi pada `main`)

| Kriteria Wajib | Syarat Minimum | Kondisi Saat Ini (`main`) | Status |
|---|---|---|---|
| Line of Code (LOC) | `≥ 1.000 LOC` | **6.567 baris** (`src/`, `views/`, `public/`, `database/`) | ✅ PASS |
| Jumlah Class OOP | `≥ 8 class` | **29 class/interface** di `src/` *(+4 saat modul Anggota 2 merge)* | ✅ PASS |
| Syntax PHP (`php -l`) | 0 syntax error | **55 / 55 file PHP** lolos (PHP `8.0.30`) | ✅ PASS |
| Validasi `docker-compose.yml` | Konfigurasi valid | `docker compose config -q` → exit code `0` | ✅ PASS |

---

## 2. Hasil Pengujian Unit OOP Otomatis (CLI PHP)

Diuji menggunakan `C:\wamp64\bin\php\php8.0.30\php.exe` pada `2026-12-15`:

| No | Modul / Class | Skenario Uji | Output Aktual | Hasil |
|---|---|---|---|---|
| 1 | `PricingService`, `RoomRate`, `WeekdayRate`, `WeekendRate` | `calculateStay(500000, '2026-12-17', '2026-12-20')` (1 malam weekday + 2 malam weekend +25% + pajak 11%) | `nights=3, wkday=1, wkend=2, subtotal=1750000, tax=192500, total=1942500` | ✅ PASS |
| 2 | `Paginator` | `new Paginator(35, 10, 2)` | `pages=4, offset=10, prev=1, next=1` | ✅ PASS |
| 3 | `Validator` | Field kosong (`required`) & format email salah (`email`) | `fails=1, errors=2` | ✅ PASS |
| 4 | `Text` (Static Helper) | `Text::rupiah(1250000)` & `Text::e("D&#039;Angelo")` | `Rp 1.250.000` & `D&#039;Angelo` *(tanpa double-escape)* | ✅ PASS |
| 5 | `Config::load()` | Memuat konfigurasi lokal & fallback env | `app_name=HotelKu - Sistem Reservasi Hotel, db=hotel_reservation` | ✅ PASS |

---

## 3. Skenario Pengujian End-to-End (Black-Box — WAMP & Docker)

> **Catatan:** Pengujian browser otomatis sempat terblokir karena Chrome Remote Debugging belum aktif (`chrome://inspect/#remote-debugging`). Jalankan checklist ini di browser WAMP (`http://localhost/projek-uas-OOP/public`) dan Docker (`http://localhost:8080`).

| ID | Fitur | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| TC-01 | Auth Guard | Buka `/` sebelum login | Redirect ke `/auth/login` dengan flash warning | ⏳ Uji Browser |
| TC-02 | Login & Role | Login `admin` / `password` dan `resepsionis` / `password` | Masuk ke `/dashboard`; menu **Kelola Staff** hanya muncul untuk `admin` | ⏳ Uji Browser |
| TC-03 | Dashboard & Chart | Buka `/dashboard` | 4 kartu statistik, progress okupansi, 2 grafik Chart.js, & jadwal check-in hari ini tampil | ⏳ Uji Browser |
| TC-04 | Notifikasi Real-time | Klik ikon lonceng di navbar | Memuat data dari `/dashboard/notifications` dan auto-refresh tiap 15 detik | ⏳ Uji Browser |
| TC-05 | Profil & Password | Buka `/auth/profile`, ubah nama lengkap | Nama di navbar & DB ikut berubah dengan flash success | ⏳ Uji Browser |
| TC-06 | Kelola Staff (Admin) | Tambah, cari, filter role, sort, detail, edit, hapus staff | CRUD berjalan; hapus akun sendiri ditolak; akses oleh `resepsionis` diblokir | ⏳ Uji Browser |
| TC-07 | Data Tamu | Tambah, edit, detail (riwayat), cari, hapus tamu | CRUD berjalan; duplikasi NIK ditolak; tamu dengan reservasi tidak bisa dihapus | ⏳ Uji Browser |
| TC-08 | Reservasi & Tarif | Buat reservasi lintas Kamis–Minggu | Total otomatis memakai tarif Weekday + Weekend (+25%) + Pajak 11% | ⏳ Uji Browser |
| TC-09 | Anti Double-Booking | Pesan kamar & rentang tanggal yang bentrok | Ditolak dengan pesan error *double booking* | ⏳ Uji Browser |
| TC-10 | Alur Status | Jalankan `Confirm → Check-in → Check-out` | Status kamar otomatis berubah `occupied` saat Check-in & kembali `available` saat Check-out | ⏳ Uji Browser |
| TC-11 | Invoice PDF & Export CSV | Klik **Invoice PDF** & **Export CSV** | Halaman invoice cetak/PDF terbuka; file `.csv` terunduh rapi | ⏳ Uji Browser |
| TC-12 | Log Email Simulasi | Buka `/email-logs` setelah konfirmasi/pembatalan | Email konfirmasi/pembatalan tercatat dengan preview HTML | ⏳ Uji Browser |
| TC-13 | REST API | Akses `/api/rooms` & `/api/reservations/{code}` | Respons JSON valid (`"status": "success"`); endpoint terproteksi mengembalikan `401` jika belum login | ⏳ Uji Browser |
| TC-14 | Docker Deployment | Jalankan `docker compose up -d --build` | Aplikasi jalan di `http://localhost:8080`, DB auto-import, phpMyAdmin di `:8081` | ⏳ Uji Docker |
| TC-15 | Tipe Kamar *(Anggota 2)* | Merge `feat/room-types`, uji CRUD `/room-types` | CRUD + proteksi hapus jika dipakai kamar berjalan | ⏳ Menunggu PR Raiden |
| TC-16 | Data Kamar *(Anggota 2)* | Merge modul `rooms`, uji CRUD `/rooms` + Upload Foto | CRUD + upload foto ke `public/uploads/rooms/` + filter/pagination berjalan | ⏳ Menunggu PR Raiden |

---

## 4. Daftar Screenshot yang Disimpan di `docs/screenshots/`

Simpan gambar screenshot dengan penamaan konsisten berikut agar siap dimasukkan ke Laporan Proyek & `README.md`:

- `01_login.png` — Halaman Login + validasi form
- `02_dashboard_chart.png` — Dashboard statistik, 2 grafik Chart.js, & dropdown Notifikasi Bell
- `03_profile.png` — Halaman Profil Saya & Ganti Password
- `04_staff_crud.png` — Halaman Kelola Staff (Search, Filter, Sort, Pagination)
- `05_guests.png` — Halaman Daftar Tamu & Detail Riwayat Reservasi
- `06_reservations_list.png` — Daftar Reservasi (Filter status/tanggal & Export CSV)
- `07_reservation_detail.png` — Detail Reservasi (Rincian Tarif Weekday/Weekend & tombol status)
- `08_invoice_pdf.png` — Tampilan Invoice PDF / Cetak
- `09_email_logs.png` — Halaman Log Email Simulasi + Preview HTML
- `10_rest_api.png` — Respons JSON `GET /api/rooms`
- `11_room_types.png` — *(Setelah PR Anggota 2 merge)* Halaman Master Tipe Kamar
- `12_rooms_upload.png` — *(Setelah PR Anggota 2 merge)* Halaman Data Kamar + Foto Kamar
