-- ============================================================
-- DRIFTER — Local XAMPP Database Setup
-- Run in phpMyAdmin → SQL tab
-- ============================================================

-- 1. MAIN DATABASE
CREATE DATABASE IF NOT EXISTS db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db;

CREATE TABLE IF NOT EXISTS signup (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(100) NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('customer','owner','company','admin') DEFAULT 'customer',
    phone      VARCHAR(20) DEFAULT NULL,
    is_active  TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS vehicles (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    owner_name       VARCHAR(100) NOT NULL,
    mobile           VARCHAR(20)  NOT NULL,
    email            VARCHAR(100) NOT NULL,
    address          TEXT         NOT NULL,
    license_image    VARCHAR(255),
    vehicle_image    VARCHAR(255),
    capacity         DECIMAL(10,2),
    rate_per_km      DECIMAL(10,2),
    vehicle_category ENUM('transport','travel') DEFAULT 'transport',
    is_available     TINYINT(1) DEFAULT 1,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS booking (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id       INT NOT NULL,
    user_name        VARCHAR(100) NOT NULL,
    user_mobile      VARCHAR(20)  NOT NULL,
    pickup_location  TEXT NOT NULL,
    drop_location    TEXT NOT NULL,
    distance_km      DECIMAL(10,2),
    total_cost       DECIMAL(10,2),
    date             DATE,
    time             TIME,
    status           ENUM('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
    cancel_reason    VARCHAR(255) DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS support_messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL,
    phone       VARCHAR(20) DEFAULT NULL,
    service     VARCHAR(50) DEFAULT NULL,
    message     TEXT NOT NULL,
    status      ENUM('unread','read','replied') DEFAULT 'unread',
    admin_reply TEXT DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    admin_user VARCHAR(100) NOT NULL,
    action     VARCHAR(255) NOT NULL,
    target     VARCHAR(255) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Ride Sharing (main database)
CREATE TABLE IF NOT EXISTS shared_rides (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    driver_username  VARCHAR(100) NOT NULL,
    source           VARCHAR(150) NOT NULL,
    destination      VARCHAR(150) NOT NULL,
    ride_date        DATE NOT NULL,
    departure_time   TIME NOT NULL,
    vehicle_name     VARCHAR(100) NOT NULL,
    vehicle_number   VARCHAR(30) DEFAULT NULL,
    total_seats      INT NOT NULL,
    available_seats  INT NOT NULL,
    price_per_seat   DECIMAL(10,2) NOT NULL DEFAULT 0,
    status           ENUM('Available','Full','Started','Completed','Cancelled') DEFAULT 'Available',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ride_search (source,destination,ride_date,status),
    INDEX idx_ride_driver (driver_username)
);

CREATE TABLE IF NOT EXISTS shared_ride_bookings (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    ride_id            INT NOT NULL,
    passenger_username VARCHAR(100) NOT NULL,
    seats_booked       INT NOT NULL DEFAULT 1,
    amount             DECIMAL(10,2) NOT NULL DEFAULT 0,
    status             ENUM('Booked','Cancelled','Completed') DEFAULT 'Booked',
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_passenger_ride (ride_id, passenger_username),
    FOREIGN KEY (ride_id) REFERENCES shared_rides(id) ON DELETE CASCADE
);

-- 2. COURIER DATABASE
CREATE DATABASE IF NOT EXISTS drifter_courier CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE drifter_courier;

CREATE TABLE IF NOT EXISTS companies (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    owner_username    VARCHAR(100) DEFAULT NULL,
    name              VARCHAR(100) NOT NULL,
    description       TEXT,
    email             VARCHAR(100) NOT NULL,
    phone             VARCHAR(20)  NOT NULL,
    address           TEXT NOT NULL,
    service_locations TEXT NOT NULL,
    services_offered  TEXT NOT NULL,
    rating            DECIMAL(3,1) DEFAULT 0,
    reviews           INT DEFAULT 0,
    logo_path         VARCHAR(255),
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS services (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    company_id   INT NOT NULL,
    service_type ENUM('same_day','next_day','standard','international') NOT NULL,
    min_price    DECIMAL(10,2),
    max_price    DECIMAL(10,2),
    max_weight   DECIMAL(10,2),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_requests (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    company_id        INT DEFAULT NULL,
    customer_username VARCHAR(100) DEFAULT NULL,
    sender_name       VARCHAR(100) NOT NULL,
    sender_phone     VARCHAR(20)  NOT NULL,
    sender_address   TEXT NOT NULL,
    pickup_date      DATE NOT NULL,
    receiver_name    VARCHAR(100) NOT NULL,
    receiver_phone   VARCHAR(20)  NOT NULL,
    receiver_address TEXT NOT NULL,
    delivery_date    DATE NOT NULL,
    package_details  TEXT,
    status           ENUM('Pending','Assigned','Delivered','Cancelled') DEFAULT 'Pending',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
);

-- 3. MOVERS DATABASE
CREATE DATABASE IF NOT EXISTS moveeasy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE moveeasy;

CREATE TABLE IF NOT EXISTS companies (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    owner_username    VARCHAR(100) DEFAULT NULL,
    name              VARCHAR(100) NOT NULL,
    description       TEXT,
    email             VARCHAR(100) NOT NULL,
    phone             VARCHAR(20)  NOT NULL,
    address           TEXT NOT NULL,
    service_locations TEXT NOT NULL,
    services_offered  TEXT NOT NULL,
    rating            DECIMAL(3,1) DEFAULT 0,
    reviews           INT DEFAULT 0,
    logo_path         VARCHAR(255),
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS services (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    company_id    INT NOT NULL,
    service_type  ENUM('packing','moving','packing_moving','full_service','vehicle','international') NOT NULL,
    min_price     DECIMAL(10,2),
    max_price     DECIMAL(10,2),
    property_type ENUM('1bhk','2bhk','3bhk','villa','office') NOT NULL,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_requests (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    company_id        INT DEFAULT NULL,
    customer_username VARCHAR(100) DEFAULT NULL,
    customer_name     VARCHAR(100) DEFAULT NULL,
    current_address  TEXT NOT NULL,
    new_address      TEXT NOT NULL,
    moving_date      DATE NOT NULL,
    property_type    ENUM('1bhk','2bhk','3bhk','villa','office') NOT NULL,
    work_type        ENUM('packing','moving','packing_moving','full_service','vehicle','international') NOT NULL,
    special_items    TEXT,
    additional_info  TEXT,
    status           ENUM('Pending','Assigned','Completed','Cancelled') DEFAULT 'Pending',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
);
