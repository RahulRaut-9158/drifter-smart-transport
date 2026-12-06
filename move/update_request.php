<?php
require_once dirname(__DIR__) . '/includes/auth.php';
header('Content-Type: application/json');
if (empty($_SESSION['loggedin'])) {
    echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'msg' => 'Invalid method']);
    exit;
}
if (!in_array($_SESSION['role'] ?? '', ['company', 'admin'], true)) {
    echo json_encode(['success' => false, 'msg' => 'Not a company account']);
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';
$pdo = moversPDO();

$tCompanies = mTbl('companies');
$tRequests  = mTbl('user_requests');

$reqId     = intval($_POST['request_id'] ?? 0);
$action    = trim($_POST['action'] ?? '');
$companyId = intval($_POST['company_id'] ?? 0);
$username  = $_SESSION['username'];

$statusMap = ['assign' => 'Assigned', 'complete' => 'Completed', 'cancel' => 'Cancelled'];
if (!$reqId || !isset($statusMap[$action])) {
    echo json_encode(['success' => false, 'msg' => 'Invalid parameters']);
    exit;
}

$cStmt = $pdo->prepare("SELECT id FROM $tCompanies WHERE owner_username = ?");
$cStmt->execute([$username]);
$myCompanyIds = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));

$rStmt = $pdo->prepare("SELECT id, company_id, status FROM $tRequests WHERE id = ?");
$rStmt->execute([$reqId]);
$req = $rStmt->fetch(PDO::FETCH_ASSOC);
if (!$req) {
    echo json_encode(['success' => false, 'msg' => 'Request not found']);
    exit;
}

$reqCoId = $req['company_id'] ? (int)$req['company_id'] : 0;
if (($_SESSION['role'] ?? '') !== 'admin') {
    if ($reqCoId > 0 && !in_array($reqCoId, $myCompanyIds, true)) {
        echo json_encode(['success' => false, 'msg' => 'Unauthorized for this request']);
        exit;
    }
    if ($reqCoId === 0) {
        if ($action !== 'assign' || !$companyId || !in_array($companyId, $myCompanyIds, true)) {
            echo json_encode(['success' => false, 'msg' => 'Select one of your companies to claim this request']);
            exit;
        }
        $reqCoId = $companyId;
    }
}

$newStatus = $statusMap[$action];
$upd = $pdo->prepare("UPDATE $tRequests SET status = ?, company_id = COALESCE(company_id, ?) WHERE id = ?");
$upd->execute([$newStatus, $reqCoId ?: null, $reqId]);

echo json_encode(['success' => true, 'status' => $newStatus, 'request_id' => $reqId]);
?>
