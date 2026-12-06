<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');
if (empty($_SESSION['loggedin'])) {
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';
$conn = db();
$username = $_SESSION['username'];

$stmt = $conn->prepare("
    SELECT b.*, v.vehicle_category, v.capacity, v.rate_per_km,
           v.address AS vehicle_base, v.owner_name AS driver_name,
           v.mobile AS driver_mobile, v.vehicle_image
    FROM booking b
    JOIN vehicles v ON b.vehicle_id = v.id
    WHERE b.user_name = ?
    ORDER BY b.created_at DESC
");
$stmt->bind_param('s', $username);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$active = array_values(array_filter($bookings, fn($b) => in_array($b['status'], ['Pending', 'Confirmed'], true)));
$past   = array_values(array_filter($bookings, fn($b) => $b['status'] === 'Cancelled'));

$total_spent = array_sum(array_column(
    array_filter($bookings, fn($b) => $b['status'] === 'Confirmed'),
    'total_cost'
));

$pending_count   = count(array_filter($bookings, fn($b) => $b['status'] === 'Pending'));
$confirmed_count = count(array_filter($bookings, fn($b) => $b['status'] === 'Confirmed'));
$cancelled_count = count(array_filter($bookings, fn($b) => $b['status'] === 'Cancelled'));

// Ride sharing bookings
$rideshare = [];
try {
    $rs = $conn->prepare("
        SELECT b.id, b.ride_id, b.seats_booked, b.amount, b.status, b.created_at,
               r.source, r.destination, r.ride_date, r.departure_time, r.vehicle_name,
               r.vehicle_number, r.driver_username, r.status AS ride_status,
               s.phone AS driver_phone
        FROM shared_ride_bookings b
        JOIN shared_rides r ON r.id = b.ride_id
        LEFT JOIN signup s ON s.username = r.driver_username
        WHERE b.passenger_username = ?
        ORDER BY b.created_at DESC
        LIMIT 25
    ");
    $rs->bind_param('s', $username);
    $rs->execute();
    $rideshare = $rs->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    $rideshare = [];
}

// Courier requests
$courier = [];
try {
    $cpdo = courierPDO();
    $cs = $cpdo->prepare("
        SELECT r.*, c.name AS company_name, c.phone AS company_phone, c.email AS company_email
        FROM user_requests r
        LEFT JOIN companies c ON c.id = r.company_id
        WHERE r.customer_username = ? OR r.sender_name = ?
        ORDER BY r.created_at DESC
        LIMIT 25
    ");
    $cs->execute([$username, $username]);
    $courier = $cs->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $courier = [];
}

// Movers requests
$movers = [];
try {
    $mpdo = moversPDO();
    $tReq = mTbl('user_requests');
    $tCo  = mTbl('companies');
    $ms = $mpdo->prepare("
        SELECT r.*, c.name AS company_name, c.phone AS company_phone, c.email AS company_email
        FROM $tReq r
        LEFT JOIN $tCo c ON c.id = r.company_id
        WHERE r.customer_username = ? OR r.customer_name = ?
        ORDER BY r.created_at DESC
        LIMIT 25
    ");
    $ms->execute([$username, $username]);
    $movers = $ms->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $movers = [];
}

echo json_encode([
    'all'         => array_values($bookings),
    'active'      => $active,
    'past'        => $past,
    'rideshare'   => $rideshare,
    'courier'     => $courier,
    'movers'      => $movers,
    'total_spent' => round($total_spent, 2),
    'count'       => count($bookings),
    'pending'     => $pending_count,
    'confirmed'   => $confirmed_count,
    'cancelled'   => $cancelled_count,
    'timestamp'   => date('H:i:s'),
]);
$conn->close();
?>
