<?php
/**
 * M3 – Rider: view ONLY assigned parcels and update their status.
 * SR08: query and UPDATE both filter on assigned_rider_id = session user;
 * only allowed next statuses are accepted. Status + history saved in one transaction.
 * (Proof-photo upload, SR09, is planned for the next milestone.)
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('rider');

/** Allowed status transitions for a rider. */
const NEXT_STATUS = [
    'Assigned'         => ['Picked Up'],
    'Picked Up'        => ['In Transit'],
    'In Transit'       => ['Out for Delivery'],
    'Out for Delivery' => ['Delivered', 'Failed Delivery'],
    'Failed Delivery'  => ['Out for Delivery'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $parcelId  = filter_var($_POST['parcel_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = (string)($_POST['status'] ?? '');

    $pdo = db();
    $pdo->beginTransaction();
    $ps = $pdo->prepare('SELECT id, tracking_number, current_status FROM parcels WHERE id = ? AND assigned_rider_id = ? FOR UPDATE');
    $ps->execute([$parcelId ?: 0, $user['id']]);
    $parcel = $ps->fetch();

    $allowed = $parcel ? (NEXT_STATUS[$parcel['current_status']] ?? []) : [];
    if (!$parcel || !in_array($newStatus, RIDER_STATUSES, true) || !in_array($newStatus, $allowed, true)) {
        $pdo->rollBack();
        audit_log((int)$user['id'], 'status_update', 'failure', 'rejected id ' . (int)$parcelId);
        flash('danger', 'That status update is not allowed.');
        redirect('rider_parcels.php');
    }

    $up = $pdo->prepare('UPDATE parcels SET current_status = ?, delivered_at = IF(? = \'Delivered\', NOW(), delivered_at) WHERE id = ?');
    $up->execute([$newStatus, $newStatus, $parcel['id']]);
    $h = $pdo->prepare('INSERT INTO status_history (parcel_id, status, changed_by) VALUES (?, ?, ?)');
    $h->execute([$parcel['id'], $newStatus, $user['id']]);
    $pdo->commit();

    audit_log((int)$user['id'], 'status_update', 'success', $parcel['tracking_number'] . ' -> ' . $newStatus);
    flash('success', $parcel['tracking_number'] . ' updated to ' . $newStatus . '.');
    redirect('rider_parcels.php');
}

$stmt = db()->prepare(
    'SELECT id, tracking_number, recipient_name, recipient_phone, recipient_address, weight, current_status
     FROM parcels WHERE assigned_rider_id = ?
     ORDER BY (current_status IN (\'Delivered\')) ASC, created_at DESC'
);
$stmt->execute([$user['id']]);
$parcels = $stmt->fetchAll();

layout_header('My deliveries', $user);
?>
<div class="page-head">
  <h1>My deliveries</h1>
  <p class="muted">Only parcels assigned to you are listed. You see recipient details because you deliver them.</p>
</div>
<section class="card flush">
  <table>
    <thead><tr><th>Tracking no.</th><th>Recipient</th><th>Address</th><th>Weight</th><th>Status</th><th>Update</th></tr></thead>
    <tbody>
    <?php if (!$parcels): ?><tr><td colspan="6" class="empty">No parcels assigned to you.</td></tr><?php endif; ?>
    <?php foreach ($parcels as $p): $next = NEXT_STATUS[$p['current_status']] ?? []; ?>
      <tr>
        <td class="mono"><?= e($p['tracking_number']) ?></td>
        <td><?= e($p['recipient_name']) ?><br><span class="muted small"><?= e($p['recipient_phone']) ?></span></td>
        <td class="addr"><?= e($p['recipient_address']) ?></td>
        <td><?= e($p['weight']) ?> kg</td>
        <td><?= status_badge($p['current_status']) ?></td>
        <td>
          <?php if ($next): ?>
            <form method="post" action="rider_parcels.php" class="assign">
              <?= csrf_field() ?>
              <input type="hidden" name="parcel_id" value="<?= (int)$p['id'] ?>">
              <select name="status" aria-label="New status">
                <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-primary btn-sm">Update</button>
            </form>
          <?php else: ?><span class="muted small">Completed</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php layout_footer();
