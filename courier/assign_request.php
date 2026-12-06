<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');
if (empty($_SESSION['loggedin'])) {
    echo json_encode(['success' => false, 'msg' => 'Please login first.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'msg' => 'Invalid method.']);
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';
$pdo = courierPDO();

$reqId     = intval($_POST['req_id'] ?? 0);
$companyId = intval($_POST['company_id'] ?? 0);
$username  = $_SESSION['username'];

if (!$reqId || !$companyId) {
    echo json_encode(['success' => false, 'msg' => 'Missing request or company details.']);
    exit;
}

$cStmt = $pdo->prepare("SELECT id, name, phone, email FROM companies WHERE id = ?");
$cStmt->execute([$companyId]);
$company = $cStmt->fetch(PDO::FETCH_ASSOC);
if (!$company) {
    echo json_encode(['success' => false, 'msg' => 'Company not found.']);
    exit;
}

$rStmt = $pdo->prepare("SELECT id, status FROM user_requests WHERE id = ? AND (customer_username = ? OR sender_name = ?)");
$rStmt->execute([$reqId, $username, $username]);
$req = $rStmt->fetch(PDO::FETCH_ASSOC);
if (!$req) {
    echo json_encode(['success' => false, 'msg' => 'Courier request not found.']);
    exit;
}

$upd = $pdo->prepare("UPDATE user_requests SET company_id = ? WHERE id = ?");
$upd->execute([$companyId, $reqId]);

echo json_encode([
    'success'      => true,
    'msg'          => 'Request sent to ' . $company['name'] . '!',
    'company_name' => $company['name'],
    'redirect'     => (($_SESSION['role'] ?? '') === 'customer') ? BASE . '/front/dashboard_customer.php' : ''
]);
?>
