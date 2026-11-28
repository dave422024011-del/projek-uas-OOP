-- =====================================================
-- HOTEL RESERVATION SYSTEM - Database Schema
-- UAS Pemrograman Berorientasi Objek (PBO)
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+07:00";

-- Buat database jika belum ada
CREATE DATABASE IF NOT EXISTS `hotel_reservation`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `hotel_reservation`;

-- =====================================================
-- TABEL 1: users (Autentikasi & Role)
-- =====================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'Hashed with password_hash()',
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'resepsionis') NOT NULL DEFAULT 'resepsionis',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL 2: room_types (Tipe / Kategori Kamar)
-- =====================================================
CREATE TABLE IF NOT EXISTS `room_types` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Standard, Deluxe, Suite, dll.',
  `base_price` DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Harga dasar per malam (Rp)',
  `capacity` TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT 'Maks jumlah tamu',
  `description` TEXT DEFAULT NULL COMMENT 'Deskripsi fasilitas tipe kamar',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL 3: rooms (Kamar Hotel)
-- =====================================================
CREATE TABLE IF NOT EXISTS `rooms` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `room_type_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(10) NOT NULL UNIQUE COMMENT 'Nomor kamar unik, misal 101, 202',
  `floor` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Lantai',
  `status` ENUM('available', 'occupied', 'maintenance') NOT NULL DEFAULT 'available',
  `image` VARCHAR(255) DEFAULT NULL COMMENT 'Path file foto kamar',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT `fk_rooms_room_type`
    FOREIGN KEY (`room_type_id`) REFERENCES `room_types`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL 4: guests (Data Tamu)
-- =====================================================
CREATE TABLE IF NOT EXISTS `guests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `identity_number` VARCHAR(20) NOT NULL UNIQUE COMMENT 'No. KTP / Identitas',
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL 5: reservations (Reservasi / Booking)
-- =====================================================
CREATE TABLE IF NOT EXISTS `reservations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `booking_code` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Kode unik, misal RSV-20261128-001',
  `guest_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL COMMENT 'Petugas yang memproses',
  `check_in_date` DATE NOT NULL,
  `check_out_date` DATE NOT NULL,
  `num_guests` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `total_nights` INT UNSIGNED NOT NULL DEFAULT 1,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT 'Total harga sebelum pajak',
  `tax` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT 'Pajak (11%)',
  `total_price` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT 'Grand total setelah pajak',
  `status` ENUM('pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL COMMENT 'Catatan khusus tamu',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT `fk_reservations_guest`
    FOREIGN KEY (`guest_id`) REFERENCES `guests`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,

  CONSTRAINT `fk_reservations_room`
    FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,

  CONSTRAINT `fk_reservations_user`
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,

  CONSTRAINT `chk_checkout_after_checkin`
    CHECK (`check_out_date` > `check_in_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- TABEL 6: email_logs (Simulasi Log Email)
-- =====================================================
CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reservation_id` INT UNSIGNED NOT NULL,
  `recipient_email` VARCHAR(100) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `body` TEXT NOT NULL COMMENT 'HTML body email simulasi',
  `type` ENUM('confirmation', 'cancellation', 'reminder') NOT NULL DEFAULT 'confirmation',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT `fk_email_logs_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- INDEX TAMBAHAN untuk performa query
-- =====================================================
CREATE INDEX `idx_rooms_status` ON `rooms`(`status`);
CREATE INDEX `idx_reservations_status` ON `reservations`(`status`);
CREATE INDEX `idx_reservations_dates` ON `reservations`(`check_in_date`, `check_out_date`);
CREATE INDEX `idx_reservations_booking_code` ON `reservations`(`booking_code`);
CREATE INDEX `idx_guests_identity` ON `guests`(`identity_number`);

-- =====================================================
-- DATA AWAL (SEEDER)
-- =====================================================

-- User Admin & Resepsionis
-- Password: admin123 dan resepsionis123 (di-hash dengan password_hash)
INSERT INTO `users` (`username`, `password`, `full_name`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin'),
('resepsionis', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staff Resepsionis', 'resepsionis');
-- NOTE: Hash di atas adalah placeholder. Gunakan PHP password_hash('admin123', PASSWORD_DEFAULT) untuk hash sebenarnya.

-- Tipe Kamar
INSERT INTO `room_types` (`name`, `base_price`, `capacity`, `description`) VALUES
('Standard', 350000.00, 2, 'Kamar standar dengan fasilitas dasar: tempat tidur double, AC, TV, kamar mandi dalam, Wi-Fi gratis.'),
('Deluxe', 550000.00, 3, 'Kamar deluxe dengan fasilitas premium: tempat tidur king, AC, Smart TV 43 inch, minibar, kamar mandi shower & bathtub, Wi-Fi gratis, pemandangan kota.'),
('Suite', 950000.00, 4, 'Suite mewah dengan ruang tamu terpisah, 2 tempat tidur king, jacuzzi, dapur kecil, Smart TV 55 inch, balkon pribadi, Wi-Fi gratis, akses lounge eksekutif.');

-- Kamar Hotel (12 kamar, 3 tipe)
INSERT INTO `rooms` (`room_type_id`, `room_number`, `floor`, `status`) VALUES
-- Standard (Lantai 1)
(1, '101', 1, 'available'),
(1, '102', 1, 'available'),
(1, '103', 1, 'available'),
(1, '104', 1, 'maintenance'),
-- Deluxe (Lantai 2)
(2, '201', 2, 'available'),
(2, '202', 2, 'available'),
(2, '203', 2, 'available'),
(2, '204', 2, 'available'),
-- Suite (Lantai 3)
(3, '301', 3, 'available'),
(3, '302', 3, 'available'),
(3, '303', 3, 'available'),
(3, '304', 3, 'available');

-- Data Tamu Contoh
INSERT INTO `guests` (`identity_number`, `full_name`, `email`, `phone`, `address`) VALUES
('3201234567890001', 'Budi Santoso', 'budi.santoso@email.com', '081234567890', 'Jl. Merdeka No. 10, Jakarta Pusat'),
('3201234567890002', 'Siti Nurhaliza', 'siti.nur@email.com', '081298765432', 'Jl. Sudirman No. 25, Jakarta Selatan'),
('3201234567890003', 'Ahmad Rizky', 'ahmad.rizky@email.com', '085612345678', 'Jl. Gatot Subroto No. 50, Bandung');

COMMIT;
