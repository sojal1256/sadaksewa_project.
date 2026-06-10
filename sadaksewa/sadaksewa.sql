-- ============================================
-- SadakSewa - Traffic & Vehicle Management
-- Import this in phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS sadaksewa;
USE sadaksewa;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS vehicle_transfers;
DROP TABLE IF EXISTS merit_log;
DROP TABLE IF EXISTS stolen_vehicles;
DROP TABLE IF EXISTS public_reports;
DROP TABLE IF EXISTS violations;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS users;

-- Users (citizens, police, admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) UNIQUE,
    citizenship_number VARCHAR(30) UNIQUE,
    citizenship_photo VARCHAR(255),
    driving_license_number VARCHAR(30) UNIQUE,
    driving_license_photo VARCHAR(255),
    license_expiry DATE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','police','citizen') DEFAULT 'citizen',
    is_verified TINYINT(1) DEFAULT 0,
    merit_points INT DEFAULT 0,
    demerit_points INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Vehicle Registry
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_number VARCHAR(20) UNIQUE NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    owner_phone VARCHAR(15),
    owner_address TEXT,
    vehicle_type ENUM('bike','car','truck','bus','other') NOT NULL,
    make VARCHAR(50),
    model VARCHAR(50),
    color VARCHAR(30),
    year INT,
    engine_number VARCHAR(50),
    chassis_number VARCHAR(50),
    is_stolen TINYINT(1) DEFAULT 0,
    tax_paid_until DATE,
    insurance_valid_until DATE,
    bluebook_number VARCHAR(50),
    status ENUM('active','flagged','under_observation','blacklisted') DEFAULT 'active',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Violations / Offenses
CREATE TABLE violations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    reported_by INT,               -- user_id (police or citizen)
    violation_type VARCHAR(100) NOT NULL,
    description TEXT,
    location VARCHAR(200),
    evidence_image VARCHAR(255),   -- file path
    fine_amount DECIMAL(10,2) DEFAULT 0,
    fine_paid TINYINT(1) DEFAULT 0,
    demerit_points INT DEFAULT 1,
    verified TINYINT(1) DEFAULT 0, -- admin/police must verify
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (reported_by) REFERENCES users(id)
);

-- Public Reports (citizens report stolen/violation)
CREATE TABLE public_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    plate_number VARCHAR(20) NOT NULL,
    report_type ENUM('stolen','violation','suspicious','accident') NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(200),
    evidence_image VARCHAR(255),
    status ENUM('pending','verified','rejected') DEFAULT 'pending',
    merit_awarded INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id)
);

-- Stolen Vehicles
CREATE TABLE stolen_vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    reported_by INT,
    theft_date DATE,
    theft_location VARCHAR(200),
    description TEXT,
    recovered TINYINT(1) DEFAULT 0,
    recovered_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (reported_by) REFERENCES users(id)
);

-- Merit / Demerit Log
CREATE TABLE merit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    points INT NOT NULL,           -- positive = merit, negative = demerit
    reason VARCHAR(255),
    reference_id INT,              -- id of report or violation
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Second-hand Transfer History
CREATE TABLE vehicle_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    previous_owner VARCHAR(100),
    new_owner VARCHAR(100),
    sale_date DATE,
    verified_by_admin TINYINT(1) DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
);

-- Notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- Sample Data
-- ============================================

INSERT INTO users (full_name, email, phone, citizenship_number, password, role, is_verified) VALUES
('Admin User', 'admin@sadaksewa.np', '9800000001', '00-00-00', MD5('admin123'), 'admin', 1),
('SP Hari Prasad', 'police@sadaksewa.np', '9800000002', '00-00-01', MD5('police123'), 'police', 1),
('Ram Sharma', 'ram@gmail.com', '9812345678', '12-34-56', MD5('citizen123'), 'citizen', 1),
('Sita Karki', 'sita@gmail.com', '9823456789', '23-45-67', MD5('citizen123'), 'citizen', 1);

INSERT INTO users (full_name, email, phone, citizenship_number, citizenship_photo, driving_license_number, driving_license_photo, license_expiry, password, role, is_verified) VALUES
('Hari Bahadur', 'hari@gmail.com', '9841999888', '54-32-10', 'uploads/cit_hari.jpg', '99-88-77', 'uploads/lic_hari.jpg', '2029-12-31', MD5('citizen123'), 'citizen', 0);

INSERT INTO vehicles (plate_number, owner_name, owner_phone, vehicle_type, make, model, color, year, tax_paid_until, insurance_valid_until, status) VALUES
('BA 1 CHA 2345', 'Ram Sharma', '9812345678', 'car', 'Toyota', 'Vigo', 'White', 2020, '2025-07-15', '2025-06-30', 'active'),
('BA 2 JA 8910', 'Sita Karki', '9823456789', 'bike', 'Hero', 'Splendor', 'Black', 2019, '2024-12-31', '2024-11-30', 'flagged'),
('GA 3 KA 1122', 'Unknown Owner', '9811111111', 'truck', 'Tata', '407', 'Blue', 2018, '2023-06-15', '2023-05-30', 'blacklisted'),
('LU 5 CHA 4567', 'Bikash Thapa', '9841234567', 'car', 'Hyundai', 'i20', 'Silver', 2022, '2026-03-31', '2026-02-28', 'active');

INSERT INTO stolen_vehicles (vehicle_id, theft_date, theft_location, description) VALUES
(3, '2024-09-10', 'Biratnagar, Morang', 'Stolen from Traffic Chowk area at night');

INSERT INTO violations (vehicle_id, violation_type, location, fine_amount, demerit_points, verified) VALUES
(2, 'Running Red Light', 'Biratnagar Chowk', 500.00, 2, 1),
(2, 'No Helmet', 'Rangeli Road', 200.00, 1, 1),
(3, 'Overloading', 'Itahari Highway', 1000.00, 3, 1);

INSERT INTO vehicle_transfers (vehicle_id, previous_owner, new_owner, sale_date, verified_by_admin, notes) VALUES
(1, 'Ram Sharma', 'Hari Bahadur', '2026-05-25', 0, 'Sold on Biratnagar second hand market for Rs 1,500,000');
