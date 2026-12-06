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
$pdo = moversPDO();

$tCompanies = mTbl('companies');
$tRequests  = mTbl('user_requests');

$reqId     = intval($_POST['req_id'] ?? 0);
$companyId = intval($_POST['company_id'] ?? 0);
$username  = $_SESSION['username'];

if (!$reqId || !$companyId) {
    echo json_encode(['success' => false, 'msg' => 'Missing request or company details.']);
    exit;
}

$cStmt = $pdo->prepare("SELECT id, name FROM $tCompanies WHERE id = ?");
$cStmt->execute([$companyId]);
$company = $cStmt->fetch(PDO::FETCH_ASSOC);
if (!$company) {
    echo json_encode(['success' => false, 'msg' => 'Company not found.']);
    exit;
}

$rStmt = $pdo->prepare("SELECT id FROM $tRequests WHERE id = ? AND (customer_username = ? OR customer_name = ?)");
$rStmt->execute([$reqId, $username, $username]);
if (!$rStmt->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode(['success' => false, 'msg' => 'Moving request not found.']);
    exit;
}

$upd = $pdo->prepare("UPDATE $tRequests SET company_id = ? WHERE id = ?");
$upd->execute([$companyId, $reqId]);

echo json_encode([
    'success'      => true,
    'msg'          => 'Request sent to ' . $company['name'] . '!',
    'company_name' => $company['name'],
    'redirect'     => (($_SESSION['role'] ?? '') === 'customer') ? BASE . '/front/dashboard_customer.php' : ''
]);
?>
