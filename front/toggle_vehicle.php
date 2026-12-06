<?php
session_start();
require_once dirname(__DIR__).'/includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']))         { echo json_encode(['success'=>false,'msg'=>'Unauthorized']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'msg'=>'Invalid method']); exit; }

$conn     = db();
$id       = intval($_POST['id'] ?? 0);
$username = $_SESSION['username'];

if (!$id) { echo json_encode(['success'=>false,'msg'=>'Invalid vehicle id']); exit; }

// Get owner's email to handle legacy owner_name = email records
$eStmt = $conn->prepare("SELECT email FROM signup WHERE username=? LIMIT 1");
$eStmt->bind_param("s", $username);
$eStmt->execute();
$emailRow = $eStmt->get_result()->fetch_assoc();
$ownerEmail = $emailRow['email'] ?? '';

// Verify ownership — match against both username and email
$check = $conn->prepare('SELECT id, is_available FROM vehicles WHERE id=? AND (owner_name=? OR owner_name=?)');
$check->bind_param('iss', $id, $username, $ownerEmail);
$check->execute();
$row = $check->get_result()->fetch_assoc();

if (!$row) { echo json_encode(['success'=>false,'msg'=>'Vehicle not found or not yours']); exit; }

$new_val = $row['is_available'] ? 0 : 1;
$upd = $conn->prepare('UPDATE vehicles SET is_available=? WHERE id=?');
$upd->bind_param('ii', $new_val, $id);
$upd->execute();

echo json_encode(['success'=>true, 'is_available'=>$new_val]);
$conn->close();
?>
