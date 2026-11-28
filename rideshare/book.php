<?php
session_start();
require_once dirname(__DIR__) . '/includes/db.php';
if (empty($_SESSION['loggedin']) || $_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: '.BASE.'/front/login.php'); exit; }
$conn=db(); $username=$_SESSION['username']; $rideId=(int)($_POST['ride_id']??0); $seats=(int)($_POST['seats']??0);
if($rideId<1 || $seats<1 || $seats>8){ header('Location: '.BASE.'/rideshare/index.php?error=invalid'); exit; }
$conn->begin_transaction();
try {
    $q=$conn->prepare("SELECT id,driver_username,available_seats,price_per_seat,status,ride_date,departure_time FROM shared_rides WHERE id=? FOR UPDATE");
    $q->bind_param('i',$rideId); $q->execute(); $r=$q->get_result()->fetch_assoc();
    if(!$r || !in_array($r['status'],['Available']) || (int)$r['available_seats']<$seats || $r['driver_username']===$username || strtotime($r['ride_date'].' '.$r['departure_time'])<=time()) throw new Exception('unavailable');
    $dup=$conn->prepare("SELECT id FROM shared_ride_bookings WHERE ride_id=? AND passenger_username=? AND status='Booked'");
    $dup->bind_param('is',$rideId,$username); $dup->execute(); if($dup->get_result()->num_rows) throw new Exception('duplicate');
    $amount=round($seats*(float)$r['price_per_seat'],2);
    $ins=$conn->prepare("INSERT INTO shared_ride_bookings(ride_id,passenger_username,seats_booked,amount,status) VALUES(?,?,?,?,'Booked') ON DUPLICATE KEY UPDATE seats_booked=VALUES(seats_booked), amount=VALUES(amount), status='Booked'");
    $ins->bind_param('isid',$rideId,$username,$seats,$amount); $ins->execute();
    $left=(int)$r['available_seats']-$seats; $status=$left===0?'Full':'Available';
    $up=$conn->prepare("UPDATE shared_rides SET available_seats=?,status=? WHERE id=?"); $up->bind_param('isi',$left,$status,$rideId); $up->execute();
    $conn->commit(); header('Location: '.BASE.'/rideshare/index.php?booked=1');
} catch(Throwable $e){ $conn->rollback(); header('Location: '.BASE.'/rideshare/index.php?error='.urlencode($e->getMessage())); }
