# Entity Relationship Diagram (ERD) — Database `hotel_reservation`

Dokumen ini memvisualisasikan struktur 6 tabel beserta relasi **Primary Key (PK)**, **Foreign Key (FK)**, dan kardinalitas sesuai dengan [hotel_reservation.sql](../../database/hotel_reservation.sql).

---

## Diagram ERD

```mermaid
erDiagram
    USERS {
        INT id PK
        VARCHAR username UK
        VARCHAR password
        VARCHAR full_name
        ENUM role "admin | resepsionis"
        DATETIME created_at
        DATETIME updated_at
    }

    ROOM_TYPES {
        INT id PK
        VARCHAR name UK
        DECIMAL base_price
        TINYINT capacity
        TEXT description
        DATETIME created_at
        DATETIME updated_at
    }

    ROOMS {
        INT id PK
        INT room_type_id FK
        VARCHAR room_number UK
        TINYINT floor
        ENUM status "available | occupied | maintenance"
        VARCHAR image
        DATETIME created_at
        DATETIME updated_at
    }

    GUESTS {
        INT id PK
        VARCHAR identity_number UK
        VARCHAR full_name
        VARCHAR email
        VARCHAR phone
        TEXT address
        DATETIME created_at
        DATETIME updated_at
    }

    RESERVATIONS {
        INT id PK
        VARCHAR booking_code UK
        INT guest_id FK
        INT room_id FK
        INT user_id FK
        DATE check_in_date
        DATE check_out_date
        TINYINT num_guests
        INT total_nights
        DECIMAL subtotal
        DECIMAL tax
        DECIMAL total_price
        ENUM status "pending | confirmed | checked_in | checked_out | cancelled"
        TEXT notes
        DATETIME created_at
        DATETIME updated_at
    }

    EMAIL_LOGS {
        INT id PK
        INT reservation_id FK
        VARCHAR recipient_email
        VARCHAR subject
        TEXT body
        ENUM type "confirmation | cancellation | reminder"
        DATETIME created_at
    }

    ROOM_TYPES ||--o{ ROOMS : "memiliki (1:N)"
    ROOMS ||--o{ RESERVATIONS : "dipesan_dalam (1:N)"
    GUESTS ||--o{ RESERVATIONS : "melakukan (1:N)"
    USERS ||--o{ RESERVATIONS : "memproses (1:N)"
    RESERVATIONS ||--o{ EMAIL_LOGS : "menghasilkan (1:N)"
```

---

## Penjelasan Relasi & Integritas Referensial

| Relasi | Kardinalitas | Constraint SQL | Tujuan Bisnis |
|---|---|---|---|
| `room_types` → `rooms` | `1 : N` | `ON UPDATE CASCADE ON DELETE RESTRICT` | Tipe kamar tidak dapat dihapus selama masih ada kamar yang menggunakannya. |
| `rooms` → `reservations` | `1 : N` | `ON UPDATE CASCADE ON DELETE RESTRICT` | Kamar yang memiliki riwayat transaksi reservasi tidak dapat dihapus sembarangan. |
| `guests` → `reservations` | `1 : N` | `ON UPDATE CASCADE ON DELETE RESTRICT` | Data tamu yang pernah memesan kamar tetap terjaga untuk audit & riwayat tamu. |
| `users` → `reservations` | `1 : N` | `ON UPDATE CASCADE ON DELETE RESTRICT` | Menjaga jejak petugas (`Admin`/`Resepsionis`) yang memproses tiap reservasi. |
| `reservations` → `email_logs` | `1 : N` | `ON UPDATE CASCADE ON DELETE CASCADE` | Jika reservasi `pending`/`cancelled` dihapus, log email simulasinya ikut dibersihkan otomatis. |

---

## Constraint Tambahan & Index Performa
- **Check Constraint:** `chk_checkout_after_checkin` memastikan `check_out_date > check_in_date` di level database.
- **Index:** `idx_rooms_status`, `idx_reservations_status`, `idx_reservations_dates`, `idx_reservations_booking_code`, `idx_guests_identity` untuk mempercepat pencarian, filter status, dan pengecekan bentrok tanggal (*anti double-booking*).
