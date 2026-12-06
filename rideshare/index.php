<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requireLogin();
require_once dirname(__DIR__) . '/includes/db.php';

$conn = db();
$username = $_SESSION['username'];

$notice = '';
$noticeType = 'ok';
if (isset($_GET['offered'])) { $notice = 'Your ride offer has been published!'; }
elseif (isset($_GET['booked'])) { $notice = 'Seat(s) booked successfully! Driver contact details are shown below.'; }
elseif (isset($_GET['cancelled'])) { $notice = 'Cancellation completed and seats updated.'; }
elseif (isset($_GET['updated'])) { $notice = 'Ride status updated successfully.'; }
elseif (!empty($_GET['error'])) {
    $noticeType = 'bad';
    $errMap = [
        'invalid'       => 'Please check your ride details (source, destination, seats 1–8, price >= 0).',
        'past'          => 'Departure date and time must be in the future.',
        'unavailable'   => 'This ride is no longer available or does not have enough seats.',
        'duplicate'     => 'You already have an active booking for this ride.',
        'cannot_cancel' => 'This booking cannot be cancelled (already departed or cancelled).',
    ];
    $notice = $errMap[$_GET['error']] ?? 'Could not complete your request. Please try again.';
}

$source = trim($_GET['source'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$date = trim($_GET['date'] ?? '');

$sql = "SELECT r.*,
        (SELECT COUNT(*) FROM shared_ride_bookings b WHERE b.ride_id=r.id AND b.status='Booked') AS booking_count
        FROM shared_rides r
        WHERE r.status IN ('Available','Full') AND r.ride_date >= CURDATE()";
$params = [];
$types = '';
if ($source !== '') { $sql .= " AND r.source LIKE ?"; $params[] = "%$source%"; $types .= 's'; }
if ($destination !== '') { $sql .= " AND r.destination LIKE ?"; $params[] = "%$destination%"; $types .= 's'; }
if ($date !== '') { $sql .= " AND r.ride_date = ?"; $params[] = $date; $types .= 's'; }
$sql .= " ORDER BY r.ride_date ASC, r.departure_time ASC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rides = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$mine = $conn->prepare("SELECT r.*,
    COALESCE(SUM(CASE WHEN b.status='Booked' THEN b.seats_booked ELSE 0 END),0) AS booked_seats
    FROM shared_rides r LEFT JOIN shared_ride_bookings b ON b.ride_id=r.id
    WHERE r.driver_username=? GROUP BY r.id ORDER BY r.created_at DESC LIMIT 20");
$mine->bind_param('s',$username); $mine->execute();
$myOffers = $mine->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch passengers for my offered rides
$passengersByRide = [];
if ($myOffers) {
    $offerIds = array_map(fn($x) => (int)$x['id'], $myOffers);
    $in = implode(',', $offerIds);
    $pRes = $conn->query("SELECT b.ride_id, b.passenger_username, b.seats_booked, b.status, s.phone
        FROM shared_ride_bookings b
        LEFT JOIN signup s ON s.username = b.passenger_username
        WHERE b.ride_id IN ($in) AND b.status IN ('Booked','Completed')");
    if ($pRes) {
        while ($pr = $pRes->fetch_assoc()) {
            $passengersByRide[(int)$pr['ride_id']][] = $pr;
        }
    }
}

$booked = $conn->prepare("SELECT b.*, r.source, r.destination, r.ride_date, r.departure_time, r.vehicle_name, r.vehicle_number, r.driver_username, r.status AS ride_status, s.phone AS driver_phone
    FROM shared_ride_bookings b
    JOIN shared_rides r ON r.id=b.ride_id
    LEFT JOIN signup s ON s.username = r.driver_username
    WHERE b.passenger_username=? ORDER BY b.created_at DESC LIMIT 20");
$booked->bind_param('s',$username); $booked->execute();
$myBookings = $booked->get_result()->fetch_all(MYSQLI_ASSOC);

$navActive = 'services';
include dirname(__DIR__) . '/includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ride Sharing — Drifter</title>
<style>
body{background:#f8fafc}.rs-wrap{max-width:1180px;margin:0 auto;padding:40px 20px 60px}.hero-rs{background:linear-gradient(135deg,#172554,#1d4ed8);color:white;border-radius:24px;padding:34px;margin-bottom:24px}.hero-rs h1{margin:0 0 8px;font-size:2rem}.hero-rs p{margin:0;color:#dbeafe}.grid{display:grid;grid-template-columns:1fr 1fr;gap:22px}.card{background:white;border-radius:18px;padding:22px;box-shadow:0 4px 20px rgba(15,23,42,.07);margin-bottom:20px}.card h2{font-size:1.1rem;margin:0 0 16px}.form-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}.field{display:flex;flex-direction:column;gap:6px}.field.full{grid-column:1/-1}.field label{font-size:.78rem;font-weight:700;color:#475569}.field input,.field select{padding:11px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit}.btn{border:0;border-radius:10px;padding:11px 16px;font-weight:700;cursor:pointer;background:#2563eb;color:white}.btn.alt{background:#0f172a}.btn.danger{background:#dc2626}.btn.ok{background:#16a34a}.btn.sm{padding:7px 12px;font-size:.8rem}.ride{border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin-bottom:12px}.ride-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.route{font-weight:800;color:#0f172a}.meta{font-size:.82rem;color:#64748b;margin-top:6px;line-height:1.6}.price{font-weight:800;color:#166534}.seat{font-size:.78rem;background:#eff6ff;color:#1d4ed8;padding:5px 9px;border-radius:999px;white-space:nowrap}.actions{display:flex;gap:8px;align-items:center;margin-top:12px;flex-wrap:wrap}.actions input{width:70px;padding:9px;border:1px solid #cbd5e1;border-radius:9px}.empty{color:#64748b;font-size:.9rem;padding:12px 0}.badge{display:inline-block;padding:4px 8px;border-radius:999px;background:#f1f5f9;font-size:.74rem;font-weight:700}.ok{background:#dcfce7;color:#166534}.warn{background:#fef3c7;color:#92400e}.bad{background:#fee2e2;color:#991b1b}.notice{padding:14px 18px;border-radius:12px;margin-bottom:20px;font-weight:600;display:flex;align-items:center;gap:10px}.notice.ok{background:#dcfce7;color:#166534;border:1px solid #86efac}.notice.bad{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}.plist{margin-top:8px;padding:8px 10px;background:#f8fafc;border-radius:9px;font-size:.78rem;color:#334155}@media(max-width:800px){.grid{grid-template-columns:1fr}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}}
</style></head><body>
<div class="rs-wrap">
  <section class="hero-rs"><h1><i class="fas fa-car-side"></i> Drifter Ride Sharing</h1><p>Use empty seats efficiently: offer a ride, find a route, and book seats directly with verified drivers.</p></section>

  <?php if ($notice): ?>
    <div class="notice <?= $noticeType ?>"><i class="fas fa-<?= $noticeType==='ok'?'check-circle':'exclamation-circle' ?>"></i> <?= htmlspecialchars($notice) ?></div>
  <?php endif; ?>

  <div class="grid">
    <div>
      <section class="card">
        <h2>Find a Ride</h2>
        <form method="get" class="form-grid">
          <div class="field"><label>From</label><input name="source" value="<?= htmlspecialchars($source) ?>" placeholder="e.g. Satara"></div>
          <div class="field"><label>To</label><input name="destination" value="<?= htmlspecialchars($destination) ?>" placeholder="e.g. Pune"></div>
          <div class="field"><label>Date</label><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($date) ?>"></div>
          <div class="field" style="justify-content:end"><button class="btn" type="submit"><i class="fas fa-search"></i> Search</button></div>
        </form>
      </section>

      <section class="card">
        <h2>Available Rides</h2>
        <?php if (!$rides): ?><div class="empty">No rides match your search yet. Publish one on the right or clear filters!</div><?php endif; ?>
        <?php foreach($rides as $r): ?>
          <div class="ride">
            <div class="ride-top">
              <div><div class="route"><?= htmlspecialchars($r['source']) ?> <i class="fas fa-arrow-right"></i> <?= htmlspecialchars($r['destination']) ?></div>
              <div class="meta"><?= date('d M Y',strtotime($r['ride_date'])) ?> at <?= date('h:i A',strtotime($r['departure_time'])) ?><br><?= htmlspecialchars($r['vehicle_name']) ?><?= $r['vehicle_number']?' • '.htmlspecialchars($r['vehicle_number']):'' ?> • Driver: <?= htmlspecialchars($r['driver_username']) ?></div></div>
              <span class="seat"><?= (int)$r['available_seats'] ?> seat(s) left</span>
            </div>
            <div class="actions">
              <span class="price">₹<?= number_format((float)$r['price_per_seat'],2) ?>/seat</span>
              <?php if ($r['driver_username'] !== $username && (int)$r['available_seats'] > 0): ?>
              <form method="post" action="book.php" style="display:flex;gap:8px;margin-left:auto">
                <input type="hidden" name="ride_id" value="<?= (int)$r['id'] ?>"><input type="number" name="seats" min="1" max="<?= (int)$r['available_seats'] ?>" value="1" aria-label="Seats"><button class="btn" type="submit">Book</button>
              </form>
              <?php elseif($r['driver_username']===$username): ?><span class="badge">Your ride</span><?php else: ?><span class="badge bad">Full</span><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </section>
    </div>

    <div>
      <section class="card">
        <h2>Offer a Ride</h2>
        <form method="post" action="offer.php" class="form-grid">
          <div class="field"><label>From</label><input name="source" placeholder="e.g. Satara" required maxlength="150"></div>
          <div class="field"><label>To</label><input name="destination" placeholder="e.g. Pune" required maxlength="150"></div>
          <div class="field"><label>Date</label><input type="date" name="ride_date" min="<?= date('Y-m-d') ?>" required></div>
          <div class="field"><label>Departure</label><input type="time" name="departure_time" required></div>
          <div class="field"><label>Vehicle</label><input name="vehicle_name" placeholder="Swift / Ertiga" required maxlength="100"></div>
          <div class="field"><label>Vehicle Number</label><input name="vehicle_number" placeholder="MH11 AB 1234" maxlength="30"></div>
          <div class="field"><label>Available Seats</label><input type="number" name="total_seats" min="1" max="8" value="1" required></div>
          <div class="field"><label>Price / Seat (₹)</label><input type="number" name="price_per_seat" min="0" step="0.01" placeholder="e.g. 250" required></div>
          <div class="field full"><button class="btn alt" type="submit"><i class="fas fa-plus"></i> Publish Ride</button></div>
        </form>
      </section>

      <section class="card"><h2>My Offered Rides</h2>
        <?php if(!$myOffers): ?><div class="empty">You have not offered a ride yet.</div><?php endif; ?>
        <?php foreach($myOffers as $r):
          $pList = $passengersByRide[(int)$r['id']] ?? [];
        ?>
        <div class="ride">
          <div class="route"><?= htmlspecialchars($r['source']) ?> → <?= htmlspecialchars($r['destination']) ?></div>
          <div class="meta"><?= date('d M Y',strtotime($r['ride_date'])) ?> • <?= date('h:i A',strtotime($r['departure_time'])) ?> • <?= (int)$r['available_seats'] ?>/<?= (int)$r['total_seats'] ?> seats left</div>
          <?php if ($pList): ?>
            <div class="plist"><strong>Passengers:</strong>
              <?php foreach ($pList as $px): ?>
                <div>• <?= htmlspecialchars($px['passenger_username']) ?> (<?= (int)$px['seats_booked'] ?> seat<?= $px['seats_booked']>1?'s':'' ?>)<?= $px['phone'] ? ' · 📞 '.htmlspecialchars($px['phone']) : '' ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="actions">
            <span class="badge <?= in_array($r['status'],['Available','Completed'])?'ok':($r['status']==='Cancelled'?'bad':'warn') ?>"><?= htmlspecialchars($r['status']) ?></span>
            <div style="display:flex;gap:6px;margin-left:auto;">
              <?php if(in_array($r['status'],['Available','Full'])): ?>
                <form method="post" action="update_status.php"><input type="hidden" name="ride_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="Started"><button class="btn ok sm" type="submit">Start Ride</button></form>
                <form method="post" action="cancel_offer.php"><input type="hidden" name="ride_id" value="<?= (int)$r['id'] ?>"><button class="btn danger sm" type="submit">Cancel</button></form>
              <?php elseif($r['status']==='Started'): ?>
                <form method="post" action="update_status.php"><input type="hidden" name="ride_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="Completed"><button class="btn ok sm" type="submit">Complete Ride</button></form>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </section>

      <section class="card"><h2>My Shared-Ride Bookings</h2>
        <?php if(!$myBookings): ?><div class="empty">You have no shared-ride bookings yet.</div><?php endif; ?>
        <?php foreach($myBookings as $b): ?>
        <div class="ride">
          <div class="route"><?= htmlspecialchars($b['source']) ?> → <?= htmlspecialchars($b['destination']) ?></div>
          <div class="meta">
            <?= date('d M Y',strtotime($b['ride_date'])) ?> at <?= date('h:i A',strtotime($b['departure_time'])) ?> • <?= (int)$b['seats_booked'] ?> seat(s) • ₹<?= number_format((float)$b['amount'],2) ?><br>
            Driver: <?= htmlspecialchars($b['driver_username']) ?><?= !empty($b['driver_phone']) ? ' • 📞 '.htmlspecialchars($b['driver_phone']) : '' ?> • Ride Status: <?= htmlspecialchars($b['ride_status']) ?>
          </div>
          <div class="actions">
            <span class="badge <?= $b['status']==='Booked' || $b['status']==='Completed'?'ok':'bad' ?>"><?= htmlspecialchars($b['status']) ?></span>
            <?php if($b['status']==='Booked' && in_array($b['ride_status'],['Available','Full'])): ?>
              <form method="post" action="cancel_booking.php" style="margin-left:auto"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button class="btn danger sm" type="submit">Cancel Booking</button></form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </section>
    </div>
  </div>
</div>
<?php include dirname(__DIR__).'/includes/footer.php'; ?>
</body></html>
