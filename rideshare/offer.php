<?php
session_start();
require_once dirname(__DIR__) . '/includes/db.php';
if (empty($_SESSION['loggedin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: '.BASE.'/front/login.php'); exit; }
$conn = db();
$username = $_SESSION['username'];
$source = trim($_POST['source'] ?? '');
$destination = trim($_POST['destination'] ?? '');
$rideDate = $_POST['ride_date'] ?? '';
$departure = $_POST['departure_time'] ?? '';
$vehicle = trim($_POST['vehicle_name'] ?? '');
$vehicleNumber = strtoupper(trim($_POST['vehicle_number'] ?? ''));
$seats = (int)($_POST['total_seats'] ?? 0);
$price = (float)($_POST['price_per_seat'] ?? -1);

if (!$source || !$destination || !$rideDate || !$departure || !$vehicle || $seats < 1 || $seats > 8 || $price < 0 || strcasecmp($source,$destination)===0) {
    header('Location: '.BASE.'/rideshare/index.php?error=invalid'); exit;
}
$rideTs = strtotime($rideDate.' '.$departure);
if (!$rideTs || $rideTs <= time()) { header('Location: '.BASE.'/rideshare/index.php?error=past'); exit; }
$stmt=$conn->prepare("INSERT INTO shared_rides(driver_username,source,destination,ride_date,departure_time,vehicle_name,vehicle_number,total_seats,available_seats,price_per_seat) VALUES(?,?,?,?,?,?,?,?,?,?)");
$stmt->bind_param('sssssssiid',$username,$source,$destination,$rideDate,$departure,$vehicle,$vehicleNumber,$seats,$seats,$price);
$stmt->execute();
header('Location: '.BASE.'/rideshare/index.php?offered=1');
