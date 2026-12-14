<?php
/**
 * M2 – Parcel detail for its owner only.
 * Ownership is checked in the SQL (id AND seller_id). Changing ?id= to another seller's parcel
 * returns 404, not the record (SR06 – IDOR prevention).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/parcels.php';

$user = require_role('seller');
$id   = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$parcel = $id ? find_seller_parcel($id, (int)$user['id']) : null;

if (!$parcel) {
    if ($id) {
        audit_log((int)$user['id'], 'parcel_view', 'failure', 'not owner or missing id ' . $id);
    }
    http_response_code(404);
    layout_header('Not found', $user);
    echo '<div class="card narrow"><h1>Parcel not found</h1><p>This parcel does not exist or does not belong to your account.</p>'
       . '<a class="btn" href="seller_parcels.php">Back to my parcels</a></div>';
    layout_footer();
    exit;
}

$history = parcel_history((int)$parcel['id']);
layout_header('Parcel ' . $parcel['tracking_number'], $user);
?>
<div class="page-head row">
  <div>
    <h1 class="mono"><?= e($parcel['tracking_number']) ?></h1>
    <p><?= status_badge($parcel['current_status']) ?></p>
  </div>
  <a href="seller_parcels.php" class="btn btn-ghost">← My parcels</a>
</div>
<div class="grid2">
  <section class="card">
    <h2>Recipient</h2>
    <dl>
      <dt>Name</dt><dd><?= e($parcel['recipient_name']) ?></dd>
      <dt>Phone</dt><dd><?= e($parcel['recipient_phone']) ?></dd>
      <dt>Address</dt><dd><?= nl2br(e($parcel['recipient_address'])) ?></dd>
      <dt>Weight</dt><dd><?= e($parcel['weight']) ?> kg</dd>
      <dt>Rider</dt><dd><?= e($parcel['rider_name'] ?? 'Not assigned yet') ?></dd>
    </dl>
  </section>
  <section class="card">
    <h2>Status history</h2>
    <ol class="timeline">
      <?php foreach ($history as $h): ?>
        <li><?= status_badge($h['status']) ?> <span class="muted"><?= e(date('d M Y, H:i', strtotime($h['changed_at']))) ?></span></li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>
<?php layout_footer();
