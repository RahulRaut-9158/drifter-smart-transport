<?php
session_start(); require_once dirname(__DIR__).'/includes/db.php';
if(empty($_SESSION['loggedin']) || $_SERVER['REQUEST_METHOD']!=='POST'){ header('Location: '.BASE.'/front/login.php'); exit; }
$conn=db(); $username=$_SESSION['username']; $rideId=(int)($_POST['ride_id']??0); $conn->begin_transaction();
try{
$q=$conn->prepare("SELECT id,status FROM shared_rides WHERE id=? AND driver_username=? FOR UPDATE"); $q->bind_param('is',$rideId,$username); $q->execute(); $r=$q->get_result()->fetch_assoc();
if(!$r || !in_array($r['status'],['Available','Full'])) throw new Exception('invalid');
$u=$conn->prepare("UPDATE shared_rides SET status='Cancelled',available_seats=0 WHERE id=?"); $u->bind_param('i',$rideId); $u->execute();
$b=$conn->prepare("UPDATE shared_ride_bookings SET status='Cancelled' WHERE ride_id=? AND status='Booked'"); $b->bind_param('i',$rideId); $b->execute();
$conn->commit();
header('Location: '.BASE.'/rideshare/index.php?cancelled=1');
exit;
}catch(Throwable $e){$conn->rollback(); header('Location: '.BASE.'/rideshare/index.php?error=invalid'); exit;}
