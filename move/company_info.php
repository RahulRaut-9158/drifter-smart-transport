<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole(['company', 'admin']);
require_once dirname(__DIR__) . '/includes/db.php';
$pdo = moversPDO();

$tCompanies = mTbl('companies');
$tServices  = mTbl('services');
$tRequests  = mTbl('user_requests');

$username = $_SESSION['username'];
$stmt = $pdo->prepare("SELECT * FROM $tCompanies WHERE owner_username=? ORDER BY created_at DESC");
$stmt->execute([$username]);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

$typeLabels = ['packing'=>'Packing Only','moving'=>'Moving Only','packing_moving'=>'Pack + Move','full_service'=>'Full Service','vehicle'=>'Vehicle Transport','international'=>'International'];
$propLabels = ['1bhk'=>'1 BHK','2bhk'=>'2 BHK','3bhk'=>'3 BHK','villa'=>'Villa','office'=>'Office'];

$reqStmt = $pdo->prepare("SELECT COUNT(*) FROM $tRequests WHERE status='Pending' AND company_id IN (SELECT id FROM $tCompanies WHERE owner_username=?)");
$reqStmt->execute([$username]);
$pendingCount = (int)$reqStmt->fetchColumn();

$openRequests = [];
if (!empty($companies)) {
    $openRequests = $pdo->query("SELECT * FROM $tRequests WHERE company_id IS NULL AND status='Pending' ORDER BY created_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
}

$navActive = '';
include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Movers Companies — Drifter</title>
<style>
.page-hero{padding:50px 24px 30px;text-align:center;color:white;position:relative;overflow:hidden;}
.page-hero::before{content:'';position:absolute;inset:0;background:url('https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=1920&q=80') center/cover no-repeat;filter:brightness(0.20) saturate(1.1);}
.page-hero::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(42,37,32,0.92) 0%,rgba(188,159,139,0.38) 100%);}
.page-hero h1{font-size:1.8rem;font-weight:800;margin-bottom:6px;position:relative;z-index:1;}
.page-hero p{color:rgba(255,255,255,0.80);position:relative;z-index:1;}
.wrap{max-width:1280px;margin:0 auto;padding:40px 24px 80px;}
.dash-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;flex-wrap:wrap;gap:16px;}
.dash-header h2{font-size:1.3rem;font-weight:700;}
.header-btns{display:flex;gap:10px;flex-wrap:wrap;}
.add-btn{display:inline-flex;align-items:center;gap:8px;padding:11px 22px;background:linear-gradient(135deg,#BC9F8B,#a08070);color:white;border-radius:10px;text-decoration:none;font-weight:600;font-size:0.9rem;transition:var(--trans);}
.add-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(188,159,139,0.40);}
.alt-btn{background:#0f2b5e;}
.companies-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(380px,1fr));gap:24px;}
.c-card{background:white;border-radius:16px;overflow:hidden;box-shadow:var(--shadow);}
.c-logo{width:100%;height:160px;object-fit:cover;}
.c-logo-ph{width:100%;height:160px;background:linear-gradient(135deg,var(--linen,#E7E8D8),var(--mint,#CADABF));display:flex;align-items:center;justify-content:center;font-size:3.5rem;}
.c-body{padding:20px;}
.c-name{font-size:1.1rem;font-weight:700;margin-bottom:6px;}
.c-meta{display:flex;flex-direction:column;gap:4px;margin-bottom:14px;}
.c-meta-item{font-size:0.82rem;color:var(--muted);display:flex;align-items:center;gap:6px;}
.c-meta-item i{color:#BC9F8B;width:14px;}
.c-desc{font-size:0.85rem;color:var(--muted);line-height:1.6;margin-bottom:14px;}
.loc-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px;}
.loc-tag{padding:3px 10px;background:rgba(202,218,191,0.25);color:#3a6b3c;border-radius:50px;font-size:0.75rem;font-weight:600;}
.svc-section{border-top:1px solid #f1f5f9;padding-top:14px;margin-top:14px;}
.svc-title{font-size:0.82rem;font-weight:700;color:var(--text);margin-bottom:10px;}
.svc-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f8fafc;font-size:0.82rem;}
.svc-row:last-child{border-bottom:none;}
.svc-row span{color:var(--muted);}
.svc-row strong{color:var(--text);}
.requests-section{border-top:1px solid #f1f5f9;padding-top:14px;margin-top:14px;}
.req-row{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f8fafc;font-size:0.8rem;align-items:flex-start;}
.req-row:last-child{border-bottom:none;}
.status-pill{padding:3px 10px;border-radius:50px;font-size:0.72rem;font-weight:700;display:inline-block;}
.status-pill.pending{background:rgba(188,159,139,0.18);color:#7a5a40;}
.status-pill.assigned{background:rgba(202,218,191,0.30);color:#3a6b3c;}
.status-pill.completed{background:rgba(181,207,183,0.40);color:#1e3a22;}
.status-pill.cancelled{background:rgba(231,232,216,0.80);color:#7a7060;}
.act-btns{display:flex;gap:5px;margin-top:6px;flex-wrap:wrap;}
.act-btn{padding:4px 9px;border:none;border-radius:6px;font-size:0.70rem;font-weight:700;cursor:pointer;font-family:inherit;}
.act-btn.ok{background:#dcfce7;color:#166534;}
.act-btn.done{background:#dbeafe;color:#1e40af;}
.act-btn.no{background:#fee2e2;color:#991b1b;}
.open-box{margin-top:36px;background:white;border-radius:16px;padding:24px;box-shadow:var(--shadow);}
.open-box h3{font-size:1.05rem;font-weight:700;margin-bottom:14px;}
.empty-state{text-align:center;padding:80px 24px;background:white;border-radius:16px;box-shadow:var(--shadow);}
.empty-state .icon{font-size:4rem;margin-bottom:16px;}
.empty-state h3{font-size:1.4rem;font-weight:700;margin-bottom:8px;}
.empty-state p{color:var(--muted);margin-bottom:24px;}
</style>
</head>
<body>
<div class="page-hero">
  <h1>🚛 My Packers & Movers Companies</h1>
  <p>Manage your registered companies and handle relocation requests</p>
</div>
<div class="wrap">
  <div class="dash-header">
    <h2>Your Companies (<?= count($companies) ?>)
      <?php if ($pendingCount > 0): ?>
        <span style="background:rgba(188,159,139,0.18);color:#7a5a40;padding:3px 10px;border-radius:50px;font-size:0.75rem;margin-left:8px;"><?= $pendingCount ?> pending</span>
      <?php endif; ?>
    </h2>
    <div class="header-btns">
      <a href="<?= BASE ?>/courier/company_info.php" class="add-btn alt-btn"><i class="fas fa-box"></i> Courier Dashboard</a>
      <a href="add_company.php" class="add-btn"><i class="fas fa-plus"></i> Add Company</a>
    </div>
  </div>

  <?php if (empty($companies)): ?>
    <div class="empty-state">
      <div class="icon">🚛</div>
      <h3>No Companies Yet</h3>
      <p>Register your packers &amp; movers company to start receiving relocation requests.</p>
      <a href="add_company.php" class="add-btn"><i class="fas fa-plus"></i> Register Company</a>
    </div>
  <?php else: ?>
    <div class="companies-grid">
      <?php foreach ($companies as $c):
        $svcStmt = $pdo->prepare("SELECT * FROM $tServices WHERE company_id=?");
        $svcStmt->execute([$c['id']]);
        $svcs = $svcStmt->fetchAll(PDO::FETCH_ASSOC);

        $reqStmt2 = $pdo->prepare("SELECT * FROM $tRequests WHERE company_id=? ORDER BY created_at DESC LIMIT 10");
        $reqStmt2->execute([$c['id']]);
        $requests = $reqStmt2->fetchAll(PDO::FETCH_ASSOC);
      ?>
      <div class="c-card">
        <?php if ($c['logo_path']): ?>
          <img src="<?= BASE ?>/move/<?= htmlspecialchars($c['logo_path']) ?>" class="c-logo" alt="Logo">
        <?php else: ?>
          <div class="c-logo-ph">🚛</div>
        <?php endif; ?>
        <div class="c-body">
          <div class="c-name"><?= htmlspecialchars($c['name']) ?></div>
          <div class="c-meta">
            <div class="c-meta-item"><i class="fas fa-envelope"></i><?= htmlspecialchars($c['email']) ?></div>
            <div class="c-meta-item"><i class="fas fa-phone"></i><?= htmlspecialchars($c['phone']) ?></div>
            <div class="c-meta-item"><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars($c['address']) ?></div>
          </div>
          <div class="c-desc"><?= htmlspecialchars($c['description']) ?></div>
          <div class="loc-tags">
            <?php foreach (array_filter(array_map('trim', explode(',', $c['service_locations']))) as $loc): ?>
              <span class="loc-tag"><?= htmlspecialchars($loc) ?></span>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($svcs)): ?>
          <div class="svc-section">
            <div class="svc-title"><i class="fas fa-tags"></i> Pricing</div>
            <?php foreach ($svcs as $s): ?>
            <div class="svc-row">
              <span><?= ($typeLabels[$s['service_type']] ?? $s['service_type']) . ' · ' . ($propLabels[$s['property_type']] ?? '') ?></span>
              <strong>₹<?= number_format($s['min_price']) ?> – ₹<?= number_format($s['max_price']) ?></strong>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="requests-section">
            <div class="svc-title"><i class="fas fa-inbox"></i> Direct Requests (<?= count($requests) ?>)</div>
            <?php if (empty($requests)): ?>
              <p style="font-size:0.82rem;color:var(--muted);">No direct requests assigned yet.</p>
            <?php else: foreach ($requests as $r): ?>
            <div class="req-row" id="mreq-<?= (int)$r['id'] ?>">
              <div>
                <strong><?= htmlspecialchars($r['customer_name'] ?? 'Customer') ?></strong><br>
                <span style="color:var(--muted)"><?= htmlspecialchars($r['current_address']) ?> → <?= htmlspecialchars($r['new_address']) ?></span><br>
                <span style="color:var(--muted)"><?= date('d M', strtotime($r['moving_date'])) ?> · <?= $propLabels[$r['property_type']] ?? '' ?> · <?= $typeLabels[$r['work_type']] ?? '' ?></span>
              </div>
              <div style="text-align:right;">
                <span class="status-pill <?= strtolower($r['status']) ?>"><?= $r['status'] ?></span>
                <?php if ($r['status'] === 'Pending'): ?>
                <div class="act-btns">
                  <button class="act-btn ok" onclick="updReq(<?= (int)$r['id'] ?>,'assign',<?= (int)$c['id'] ?>,this)">Accept</button>
                  <button class="act-btn no" onclick="updReq(<?= (int)$r['id'] ?>,'cancel',<?= (int)$c['id'] ?>,this)">Cancel</button>
                </div>
                <?php elseif ($r['status'] === 'Assigned'): ?>
                <div class="act-btns">
                  <button class="act-btn done" onclick="updReq(<?= (int)$r['id'] ?>,'complete',<?= (int)$c['id'] ?>,this)">Mark Completed</button>
                </div>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($openRequests)): ?>
    <div class="open-box">
      <h3><i class="fas fa-bullhorn" style="color:#f97316;"></i> Open Relocation Requests</h3>
      <?php foreach ($openRequests as $or): ?>
      <div class="req-row" id="mreq-<?= (int)$or['id'] ?>">
        <div>
          <strong><?= htmlspecialchars($or['customer_name'] ?? 'Customer') ?></strong><br>
          <span style="color:var(--muted)"><?= htmlspecialchars($or['current_address']) ?> → <?= htmlspecialchars($or['new_address']) ?></span><br>
          <span style="color:var(--muted)">Date: <?= date('d M Y', strtotime($or['moving_date'])) ?> · <?= $propLabels[$or['property_type']] ?? '' ?> · <?= $typeLabels[$or['work_type']] ?? '' ?><?= $or['special_items'] ? ' · Items: '.htmlspecialchars($or['special_items']) : '' ?></span>
        </div>
        <div style="text-align:right;">
          <span class="status-pill pending">Open</span>
          <div class="act-btns">
            <button class="act-btn ok" onclick="updReq(<?= (int)$or['id'] ?>,'assign',<?= (int)$companies[0]['id'] ?>,this)">Accept for <?= htmlspecialchars($companies[0]['name']) ?></button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>
<script>
function updReq(id, action, cid, btn) {
  btn.disabled = true;
  fetch('update_request.php', {
    method: 'POST',
    body: new URLSearchParams({ request_id: id, action: action, company_id: cid })
  }).then(r => r.json()).then(d => {
    if (d.success) {
      if (window.showToast) showToast('Request updated: ' + d.status, 'success');
      setTimeout(() => location.reload(), 600);
    } else {
      if (window.showToast) showToast(d.msg || 'Update failed', 'error');
      btn.disabled = false;
    }
  }).catch(() => { btn.disabled = false; });
}
</script>
</body>
</html>
