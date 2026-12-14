-- Pangkalan Data Sistem BookMyShine (Servis Pembersihan Kereta)
-- Sila import fail ini ke dalam phpMyAdmin atau HeidiSQL di Laragon.

CREATE DATABASE IF NOT EXISTS bookmyshine
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE bookmyshine;

-- Jadual pengguna (Admin dan Pelanggan)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan'
) ENGINE=InnoDB;

-- Jadual perkhidmatan pembersihan kereta
CREATE TABLE IF NOT EXISTS services (
    service_id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    duration INT NOT NULL COMMENT 'Tempoh masa dalam minit'
) ENGINE=InnoDB;

-- Jadual janji temu pelanggan
CREATE TABLE IF NOT EXISTS appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_appointments_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_appointments_service
        FOREIGN KEY (service_id) REFERENCES services(service_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Data contoh pengguna
-- Akaun Admin: ausersdmin@bookmyshine.com | Kata laluan: admin123
-- Akaun Pelanggan: ahmad@bookmyshine.com | Kata laluan: pelanggan123
INSERT INTO users (name, email, phone, password, role) VALUES
('Admin BookMyShine', 'admin@bookmyshine.com', '0123456789', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin'),
('Ahmad Daniel', 'ahmad@bookmyshine.com', '0198765432', 'c72b07da279dcd31547fbce04ba65815266ae8689b0fe069ad9080502c57b264', 'pelanggan');

-- Data contoh perkhidmatan pembersihan kereta
INSERT INTO services (service_name, description, price, duration) VALUES
('Cuci Luar Asas', 'Cucian luaran badan kereta, tayar, dan rim menggunakan syampu khas.', 15.00, 30),
('Cuci Luar & Vakum Dalaman', 'Cucian penuh luaran kereta serta vakum ruang dalaman, karpet, dan papan pemuka.', 25.00, 45),
('Cuci Penuh & Wax', 'Cucian luaran dan dalaman lengkap beserta lapisan wax untuk perlindungan cat.', 45.00, 60),
('Pembersihan Dalaman Mendalam', 'Pencucian kusyen fabrik atau kulit, bumbung dalaman, dan penghapusan bau.', 90.00, 90),
('Polish & Kilat Badan Kereta', 'Rawatan menggilap cat kereta untuk mengurangkan calar halus dan mengembalikan kilauan.', 120.00, 120);

-- Data contoh janji temu
INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, status) VALUES
(2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 'Pending'),
(2, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00', 'Approved');
