<?php
/**
 * Drifter — Database Installer & Migration Helper
 * Sets up all tables and test accounts for InfinityFree / Cloud deployment.
 */
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: text/html; charset=utf-8');

$lockFile = __DIR__ . '/.installed';
$alreadyInstalled = file_exists($lockFile);
if ($alreadyInstalled) {
    requireAdmin();
}

$statusMessages = [];
$error = null;
$success = false;

if (isset($_GET['run']) && $_GET['run'] === '1') {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int)DB_PORT);
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error . " (Check DB_PASS and credentials in config.php / .env)");
        }
        $conn->set_charset('utf8mb4');

        $sqlPath = __DIR__ . '/db_setup_infinityfree.sql';
        if (!file_exists($sqlPath)) {
            throw new Exception("SQL setup file not found: db_setup_infinityfree.sql");
        }

        $sql = file_get_contents($sqlPath);
        // Remove comments
        $sql = preg_replace('/--.*$/m', '', $sql);
        // Split by semicolon
        $statements = explode(';', $sql);

        $executed = 0;
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '') continue;
            if ($conn->query($stmt) === false) {
                // Log warning but continue for duplicate keys/tables
                $statusMessages[] = "Notice on statement: " . htmlspecialchars(substr($stmt, 0, 60)) . "... (" . $conn->error . ")";
            } else {
                $executed++;
            }
        }

        // Verify key tables
        $tables = ['signup', 'vehicles', 'booking', 'support_messages', 'companies', 'services', 'user_requests', 'movers_companies', 'movers_services', 'movers_requests', 'admin_logs', 'shared_rides', 'shared_ride_bookings'];
        $missing = [];
        foreach ($tables as $tbl) {
            $res = $conn->query("SHOW TABLES LIKE '$tbl'");
            if ($res->num_rows === 0) {
                $missing[] = $tbl;
            }
        }

        if (empty($missing)) {
            $success = true;
            @file_put_contents($lockFile, date('Y-m-d H:i:s'));
            $statusMessages[] = "Successfully executed $executed schema statements!";
            $statusMessages[] = "All " . count($tables) . " tables verified and active.";
        } else {
            throw new Exception("Some tables could not be verified: " . implode(', ', $missing));
        }

        $conn->close();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Database Setup — Drifter</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
body { font-family: 'Inter', sans-serif; background: #0a1628; color: #f1f5f9; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
.card { background: #0f2b5e; border: 1px solid #1e4a8a; border-radius: 20px; max-width: 620px; width: 100%; padding: 40px; box-shadow: 0 25px 60px rgba(0,0,0,0.4); }
h1 { font-size: 1.6rem; font-weight: 800; margin-bottom: 10px; color: #fff; }
p { color: #94a3b8; font-size: 0.92rem; line-height: 1.6; margin-bottom: 20px; }
.badge { display: inline-block; padding: 5px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 700; background: #f97316; color: white; margin-bottom: 16px; }
.btn { display: inline-block; background: #f97316; color: white; padding: 12px 28px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.95rem; border: none; cursor: pointer; transition: 0.2s; }
.btn:hover { background: #ea580c; }
.btn-alt { background: #1e4a8a; margin-left: 10px; }
.btn-alt:hover { background: #2563eb; }
.alert-ok { background: rgba(34,197,94,0.15); border: 1px solid #22c55e; color: #86efac; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; }
.alert-err { background: rgba(239,68,68,0.15); border: 1px solid #ef4444; color: #fca5a5; padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; }
.logs { background: #061120; border-radius: 10px; padding: 14px; font-family: monospace; font-size: 0.8rem; color: #cbd5e1; max-height: 180px; overflow-y: auto; margin-bottom: 20px; }
.info-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 0.88rem; }
.info-table td { padding: 8px 12px; border-bottom: 1px solid #1e4a8a; }
.info-table td:first-child { color: #94a3b8; width: 35%; font-weight: 600; }
</style>
</head>
<body>
<div class="card">
  <span class="badge">DRIFTER SYSTEM</span>
  <h1>Database Initialization</h1>
  <p>Set up all database tables and seed test accounts on your live host (InfinityFree / Cloud).</p>

  <table class="info-table">
    <tr><td>Database Host</td><td><code><?= htmlspecialchars(DB_HOST) ?></code></td></tr>
    <tr><td>Database User</td><td><code><?= htmlspecialchars(DB_USER) ?></code></td></tr>
    <tr><td>Database Name</td><td><code><?= htmlspecialchars(DB_NAME) ?></code></td></tr>
    <tr><td>App URL</td><td><code><?= htmlspecialchars(APP_URL) ?></code></td></tr>
    <tr><td>Status</td><td><?= $alreadyInstalled ? '<strong style="color:#22c55e">Already Initialized</strong>' : '<strong style="color:#f97316">Pending Setup</strong>' ?></td></tr>
  </table>

  <?php if ($success): ?>
    <div class="alert-ok">
      <strong>Success!</strong> All database tables and seed accounts have been initialized successfully!
    </div>
  <?php elseif ($error): ?>
    <div class="alert-err">
      <strong>Error:</strong> <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($statusMessages)): ?>
    <div class="logs">
      <?php foreach ($statusMessages as $msg): ?>
        <div><?= htmlspecialchars($msg) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div>
    <a href="setup_database.php?run=1" class="btn"><?= $alreadyInstalled ? 'Re-run Setup' : 'Initialize Database Now' ?></a>
    <a href="<?= BASE ?>/front/index.php" class="btn btn-alt">Open Homepage</a>
  </div>
</div>
</body>
</html>
