<?php
/**
 * M2 – Public tracking (no login).
 * SR07: format check, rate limit per IP, response shows status + date/time ONLY
 * (no recipient name, phone, address, seller or rider).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/parcels.php';

const TRACK_LIMIT   = 20;   // lookups
const TRACK_WINDOW  = 10;   // minutes

$tn = strtoupper(trim((string)($_GET['tn'] ?? '')));
$history = null;
$error = null;

if ($tn !== '') {
    if (rate_count('track_lookup', 'ip', client_ip(), TRACK_WINDOW) >= TRACK_LIMIT) {
        http_response_code(429);
        $error = 'Too many lookups. Please try again in a few minutes.';
    } else {
        rate_record('track_lookup', client_ip());
        if (!preg_match('/^RX[A-Z0-9]{12}$/', $tn)) {
            $error = 'Tracking numbers look like RX followed by 12 letters/numbers.';
        } else {
            $stmt = db()->prepare('SELECT id, current_status FROM parcels WHERE tracking_number = ?');
            $stmt->execute([$tn]);
            $p = $stmt->fetch();
            if ($p) {
                $history = parcel_history((int)$p['id']);
                $current = $p['current_status'];
            } else {
                $error = 'No parcel found with that tracking number.';
            }
        }
    }
}

layout_header('Track parcel', current_user());
?>
<section class="card narrow">
  <h1>Track a parcel</h1>
  <form method="get" action="track.php" class="search">
    <input name="tn" maxlength="14" placeholder="e.g. RX7F3K9Q2M8B4D" value="<?= e($tn) ?>" required>
    <button class="btn btn-primary" type="submit">Track</button>
  </form>
  <?php if ($error): ?>
    <div class="alert alert-warning"><?= e($error) ?></div>
  <?php elseif ($history !== null): ?>
    <p>Current status: <?= status_badge($current) ?></p>
    <ol class="timeline">
      <?php foreach ($history as $h): ?>
        <li><?= status_badge($h['status']) ?> <span class="muted"><?= e(date('d M Y, H:i', strtotime($h['changed_at']))) ?></span></li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
<?php layout_footer();
