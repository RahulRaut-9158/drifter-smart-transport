<?php
require_once __DIR__ . '/../config.php';

function safeQuery(mysqli $conn, string $sql): void {
    try {
        @$conn->query($sql);
    } catch (Throwable $e) {
        // Ignore non-fatal auto-migration notices
    }
}

function safeExec(PDO $pdo, string $sql): void {
    try {
        $pdo->exec($sql);
    } catch (Throwable $e) {
        // Ignore non-fatal auto-migration notices
    }
}

// Main DB — transport, travel, users, rideshare, admin, support
function db() {
    static $c = null;
    if ($c === null) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $c = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)DB_PORT);
        if ($c->connect_error) {
            die(json_encode(['error' => 'DB connection failed: ' . $c->connect_error]));
        }
        $c->set_charset('utf8mb4');

        // Safe auto-migrations for core tables & columns
        safeQuery($c, "ALTER TABLE signup ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1 AFTER phone");
        safeQuery($c, "ALTER TABLE signup MODIFY COLUMN role ENUM('customer','owner','company','admin') DEFAULT 'customer'");
        safeQuery($c, "ALTER TABLE booking ADD COLUMN IF NOT EXISTS cancel_reason VARCHAR(255) DEFAULT NULL AFTER status");

        safeQuery($c, "CREATE TABLE IF NOT EXISTS support_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            service VARCHAR(50) DEFAULT NULL,
            message TEXT NOT NULL,
            status ENUM('unread','read','replied') DEFAULT 'unread',
            admin_reply TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        safeQuery($c, "ALTER TABLE support_messages ADD COLUMN IF NOT EXISTS status ENUM('unread','read','replied') DEFAULT 'unread' AFTER message");
        safeQuery($c, "ALTER TABLE support_messages ADD COLUMN IF NOT EXISTS admin_reply TEXT DEFAULT NULL AFTER status");

        safeQuery($c, "CREATE TABLE IF NOT EXISTS admin_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_user VARCHAR(100) NOT NULL,
            action VARCHAR(255) NOT NULL,
            target VARCHAR(255) DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        safeQuery($c, "CREATE TABLE IF NOT EXISTS shared_rides (
            id INT AUTO_INCREMENT PRIMARY KEY,
            driver_username VARCHAR(100) NOT NULL,
            source VARCHAR(150) NOT NULL,
            destination VARCHAR(150) NOT NULL,
            ride_date DATE NOT NULL,
            departure_time TIME NOT NULL,
            vehicle_name VARCHAR(100) NOT NULL,
            vehicle_number VARCHAR(30) DEFAULT NULL,
            total_seats INT NOT NULL,
            available_seats INT NOT NULL,
            price_per_seat DECIMAL(10,2) NOT NULL DEFAULT 0,
            status ENUM('Available','Full','Started','Completed','Cancelled') DEFAULT 'Available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ride_search (source,destination,ride_date,status),
            INDEX idx_ride_driver (driver_username)
        )");

        safeQuery($c, "CREATE TABLE IF NOT EXISTS shared_ride_bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ride_id INT NOT NULL,
            passenger_username VARCHAR(100) NOT NULL,
            seats_booked INT NOT NULL DEFAULT 1,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0,
            status ENUM('Booked','Cancelled','Completed') DEFAULT 'Booked',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_passenger_ride (ride_id, passenger_username),
            CONSTRAINT fk_shared_ride_booking FOREIGN KEY (ride_id) REFERENCES shared_rides(id) ON DELETE CASCADE
        )");
    }
    return $c;
}

// Courier DB
function courierPDO() {
    static $p = null;
    if ($p === null) {
        $db  = SINGLE_DB ? DB_NAME : 'drifter_courier';
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $db . ';charset=utf8mb4';
        $p   = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        safeExec($p, "CREATE TABLE IF NOT EXISTS companies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            owner_username VARCHAR(100) DEFAULT NULL,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            address TEXT NOT NULL,
            service_locations TEXT NOT NULL,
            services_offered TEXT NOT NULL,
            rating DECIMAL(3,1) DEFAULT 0,
            reviews INT DEFAULT 0,
            logo_path VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        safeExec($p, "CREATE TABLE IF NOT EXISTS services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            service_type ENUM('same_day','next_day','standard','international') NOT NULL,
            min_price DECIMAL(10,2),
            max_price DECIMAL(10,2),
            max_weight DECIMAL(10,2),
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
        )");
        safeExec($p, "CREATE TABLE IF NOT EXISTS user_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT DEFAULT NULL,
            customer_username VARCHAR(100) DEFAULT NULL,
            sender_name VARCHAR(100) NOT NULL,
            sender_phone VARCHAR(20) NOT NULL,
            sender_address TEXT NOT NULL,
            pickup_date DATE NOT NULL,
            receiver_name VARCHAR(100) NOT NULL,
            receiver_phone VARCHAR(20) NOT NULL,
            receiver_address TEXT NOT NULL,
            delivery_date DATE NOT NULL,
            package_details TEXT,
            status ENUM('Pending','Assigned','Delivered','Cancelled') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
        )");
        safeExec($p, "ALTER TABLE user_requests ADD COLUMN IF NOT EXISTS customer_username VARCHAR(100) DEFAULT NULL AFTER company_id");
    }
    return $p;
}

// Movers DB
function moversPDO() {
    static $p = null;
    if ($p === null) {
        $db  = SINGLE_DB ? DB_NAME : 'moveeasy';
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $db . ';charset=utf8mb4';
        $p   = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $tCo  = mTbl('companies');
        $tSvc = mTbl('services');
        $tReq = mTbl('user_requests');
        safeExec($p, "CREATE TABLE IF NOT EXISTS $tCo (
            id INT AUTO_INCREMENT PRIMARY KEY,
            owner_username VARCHAR(100) DEFAULT NULL,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            address TEXT NOT NULL,
            service_locations TEXT NOT NULL,
            services_offered TEXT NOT NULL,
            rating DECIMAL(3,1) DEFAULT 0,
            reviews INT DEFAULT 0,
            logo_path VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        safeExec($p, "CREATE TABLE IF NOT EXISTS $tSvc (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            service_type ENUM('packing','moving','packing_moving','full_service','vehicle','international') NOT NULL,
            min_price DECIMAL(10,2),
            max_price DECIMAL(10,2),
            property_type ENUM('1bhk','2bhk','3bhk','villa','office') NOT NULL,
            FOREIGN KEY (company_id) REFERENCES $tCo(id) ON DELETE CASCADE
        )");
        safeExec($p, "CREATE TABLE IF NOT EXISTS $tReq (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT DEFAULT NULL,
            customer_username VARCHAR(100) DEFAULT NULL,
            customer_name VARCHAR(100) DEFAULT NULL,
            current_address TEXT NOT NULL,
            new_address TEXT NOT NULL,
            moving_date DATE NOT NULL,
            property_type ENUM('1bhk','2bhk','3bhk','villa','office') NOT NULL,
            work_type ENUM('packing','moving','packing_moving','full_service','vehicle','international') NOT NULL,
            special_items TEXT,
            additional_info TEXT,
            status ENUM('Pending','Assigned','Completed','Cancelled') DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (company_id) REFERENCES $tCo(id) ON DELETE SET NULL
        )");
        safeExec($p, "ALTER TABLE $tReq ADD COLUMN IF NOT EXISTS customer_username VARCHAR(100) DEFAULT NULL AFTER company_id");
    }
    return $p;
}

// Movers table name helper (prefixed on single DB)
function mTbl($t) {
    $map = ['companies' => 'movers_companies', 'services' => 'movers_services', 'user_requests' => 'movers_requests'];
    return SINGLE_DB ? ($map[$t] ?? $t) : $t;
}
?>
