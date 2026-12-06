<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requireLogin();
require_once dirname(__DIR__) . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE . '/rideshare/index.php');
    exit;
}

$conn = db();
$username = $_SESSION['username'];
$rideId = (int)($_POST['ride_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

if (!$rideId || !in_array($newStatus, ['Started', 'Completed'], true)) {
    header('Location: ' . BASE . '/rideshare/index.php?error=invalid');
    exit;
}

$conn->begin_transaction();
try {
    $q = $conn->prepare("SELECT id, status FROM shared_rides WHERE id=? AND driver_username=? FOR UPDATE");
    $q->bind_param('is', $rideId, $username);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    if (!$r) throw new Exception('invalid');

    $validTransition = ($newStatus === 'Started' && in_array($r['status'], ['Available', 'Full'], true))
        || ($newStatus === 'Completed' && $r['status'] === 'Started');
    if (!$validTransition) throw new Exception('invalid');

    $u = $conn->prepare("UPDATE shared_rides SET status=? WHERE id=?");
    $u->bind_param('si', $newStatus, $rideId);
    $u->execute();

    if ($newStatus === 'Completed') {
        $b = $conn->prepare("UPDATE shared_ride_bookings SET status='Completed' WHERE ride_id=? AND status='Booked'");
        $b->bind_param('i', $rideId);
        $b->execute();
    }
    $conn->commit();
    header('Location: ' . BASE . '/rideshare/index.php?updated=1');
} catch (Throwable $e) {
    $conn->rollback();
    header('Location: ' . BASE . '/rideshare/index.php?error=invalid');
}
?>
