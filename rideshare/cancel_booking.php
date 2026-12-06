<?php
session_start(); require_once dirname(__DIR__).'/includes/db.php';
if(empty($_SESSION['loggedin']) || $_SERVER['REQUEST_METHOD']!=='POST'){ header('Location: '.BASE.'/front/login.php'); exit; }
$conn=db(); $username=$_SESSION['username']; $bid=(int)($_POST['booking_id']??0); $conn->begin_transaction();
try{
$q=$conn->prepare("SELECT b.id,b.ride_id,b.seats_booked,b.status,r.ride_date,r.departure_time FROM shared_ride_bookings b JOIN shared_rides r ON r.id=b.ride_id WHERE b.id=? AND b.passenger_username=? FOR UPDATE"); $q->bind_param('is',$bid,$username); $q->execute(); $b=$q->get_result()->fetch_assoc();
if(!$b || $b['status']!=='Booked' || strtotime($b['ride_date'].' '.$b['departure_time'])<=time()) throw new Exception('cannot_cancel');
$u=$conn->prepare("UPDATE shared_ride_bookings SET status='Cancelled' WHERE id=?"); $u->bind_param('i',$bid); $u->execute();
$r=$conn->prepare("UPDATE shared_rides SET available_seats=LEAST(total_seats,available_seats+?), status=CASE WHEN status='Full' THEN 'Available' ELSE status END WHERE id=? AND status IN ('Available','Full')"); $r->bind_param('ii',$b['seats_booked'],$b['ride_id']); $r->execute();
$conn->commit();
header('Location: '.BASE.'/rideshare/index.php?cancelled=1');
exit;
}catch(Throwable $e){$conn->rollback(); header('Location: '.BASE.'/rideshare/index.php?error=cannot_cancel'); exit;}
