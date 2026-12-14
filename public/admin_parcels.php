<?php
/**
 * M3 – Admin: status summary + assign Rider to parcel.
 * SR08: Admin-only (server-side), rider must be an ACTIVE user with role 'rider',
 * parcel must still be assignable. Update + history saved in one transaction. SR10: logged.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
const ASSIGNABLE = ['Registered', 'Assigned'];   // cannot reassign once picked up

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $parcelId = filter_var($_POST['parcel_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $riderId  = filter_var($_POST['rider_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    $pdo = db();
    $rs = $pdo->prepare("SELECT id, fullname FROM users WHERE id = ? AND role = 'rider' AND is_active = 1");
    $rs->execute([$riderId ?: 0]);
    $rider = $rs->fetch();

    if (!$parcelId || !$rider) {
        audit_log((int)$user['id'], 'assign_rider', 'failure', 'invalid parcel or rider');
        flash('danger', 'Please choose a valid parcel and an active rider.');
        redirect('admin_parcels.php');
    }

    $pdo->beginTransaction();
    $ps = $pdo->prepare('SELECT id, tracking_number, current_status, assigned_rider_id FROM parcels WHERE id = ? FOR UPDATE');
    $ps->execute([$parcelId]);
    $parcel = $ps->fetch();

    if (!$parcel || !in_array($parcel['current_status'], ASSIGNABLE, true)) {
        $pdo->rollBack();
        audit_log((int)$user['id'], 'assign_rider', 'failure', 'parcel not assignable id ' . $parcelId);
        flash('danger', 'This parcel can no longer be assigned.');
        redirect('admin_parcels.php');
    }

    $up = $pdo->prepare("UPDATE parcels SET assigned_rider_id = ?, current_status = 'Assigned' WHERE id = ?");
    $up->execute([$rider['id'], $parcel['id']]);
    $h = $pdo->prepare("INSERT INTO status_history (parcel_id, status, changed_by) VALUES (?, 'Assigned', ?)");
    $h->execute([$parcel['id'], $user['id']]);
    $pdo->commit();

    audit_log((int)$user['id'], 'assign_rider', 'success', $parcel['tracking_number'] . ' -> rider ' . $rider['id']);
    flash('success', $parcel['tracking_number'] . ' assigned to ' . $rider['fullname'] . '.');
    redirect('admin_parcels.php');
}

// ---- Summary by status (dashboard) ----
$counts = array_fill_keys(PARCEL_STATUSES, 0);
foreach (db()->query('SELECT current_status, COUNT(*) AS n FROM parcels GROUP BY current_status') as $row) {
    $counts[$row['current_status']] = (int)$row['n'];
}

$riders  = db()->query("SELECT id, fullname FROM users WHERE role = 'rider' AND is_active = 1 ORDER BY fullname")->fetchAll();
$parcels = db()->query(
    'SELECT p.id, p.tracking_number, p.weight, p.current_status, p.created_at, p.assigned_rider_id,
            s.fullname AS seller_name, r.fullname AS rider_name
     FROM parcels p
     JOIN users s ON s.id = p.seller_id
     LEFT JOIN users r ON r.id = p.assigned_rider_id
     ORDER BY (p.current_status = \'Registered\') DESC, p.created_at DESC'
)->fetchAll();

layout_header('Assign riders', $user);
?>
<div class="page-head">
  <h1>Parcels &amp; rider assignment</h1>
  <p class="muted">Recipient phone and address are hidden here – Admin only needs what is required to assign (least privilege, P3).</p>
</div>

<section class="stats">
  <?php foreach ($counts as $status => $n): ?>
    <div class="stat"><span class="num"><?= $n ?></span><span class="lbl"><?= e($status) ?></span></div>
  <?php endforeach; ?>
</section>

<section class="card flush">
  <table>
    <thead><tr><th>Tracking no.</th><th>Seller</th><th>Weight</th><th>Status</th><th>Rider</th><th>Assign</th></tr></thead>
    <tbody>
    <?php if (!$parcels): ?><tr><td colspan="6" class="empty">No parcels registered yet.</td></tr><?php endif; ?>
    <?php foreach ($parcels as $p): ?>
      <tr>
        <td class="mono"><?= e($p['tracking_number']) ?></td>
        <td><?= e($p['seller_name']) ?></td>
        <td><?= e($p['weight']) ?> kg</td>
        <td><?= status_badge($p['current_status']) ?></td>
        <td><?= e($p['rider_name'] ?? '—') ?></td>
        <td>
          <?php if (in_array($p['current_status'], ASSIGNABLE, true)): ?>
            <form method="post" action="admin_parcels.php" class="assign">
              <?= csrf_field() ?>
              <input type="hidden" name="parcel_id" value="<?= (int)$p['id'] ?>">
              <select name="rider_id" required aria-label="Rider for <?= e($p['tracking_number']) ?>">
                <option value="">Select rider…</option>
                <?php foreach ($riders as $r): ?>
                  <option value="<?= (int)$r['id'] ?>" <?= (int)$p['assigned_rider_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e($r['fullname']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-primary btn-sm"><?= $p['assigned_rider_id'] ? 'Reassign' : 'Assign' ?></button>
            </form>
          <?php else: ?>
            <span class="muted small">In delivery</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php layout_footer();
