<?php
/**
 * M2 – Seller's own parcel list + search.
 * WHERE seller_id = session user (SR06). Search uses a bound LIKE parameter (SR05 – injection-safe).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('seller');
$q    = trim((string)($_GET['q'] ?? ''));
$q    = mb_substr($q, 0, 50);
$new  = (string)($_GET['new'] ?? '');

$sql    = 'SELECT p.id, p.tracking_number, p.recipient_name, p.weight, p.current_status, p.created_at, r.fullname AS rider_name
           FROM parcels p LEFT JOIN users r ON r.id = p.assigned_rider_id
           WHERE p.seller_id = ?';
$params = [(int)$user['id']];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' AND (p.tracking_number LIKE ? OR p.recipient_name LIKE ?)';
    array_push($params, $like, $like);
}
$sql .= ' ORDER BY p.created_at DESC, p.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$parcels = $stmt->fetchAll();

layout_header('My parcels', $user);
?>
<div class="page-head row">
  <div>
    <h1>My parcels</h1>
    <p class="muted">Only parcels registered by your account are shown.</p>
  </div>
  <a href="seller_new_parcel.php" class="btn btn-primary">+ Register parcel</a>
</div>

<form method="get" action="seller_parcels.php" class="search">
  <input name="q" maxlength="50" placeholder="Search tracking number or recipient" value="<?= e($q) ?>">
  <button class="btn" type="submit">Search</button>
  <?php if ($q !== ''): ?><a class="btn btn-ghost" href="seller_parcels.php">Clear</a><?php endif; ?>
</form>

<section class="card flush">
  <table>
    <thead><tr><th>Tracking no.</th><th>Recipient</th><th>Weight</th><th>Status</th><th>Rider</th><th>Registered</th><th></th></tr></thead>
    <tbody>
    <?php if (!$parcels): ?>
      <tr><td colspan="7" class="empty"><?= $q !== '' ? 'No parcels match your search.' : 'No parcels yet. Register your first parcel.' ?></td></tr>
    <?php endif; ?>
    <?php foreach ($parcels as $p): ?>
      <tr class="<?= $p['tracking_number'] === $new ? 'highlight' : '' ?>">
        <td class="mono"><?= e($p['tracking_number']) ?></td>
        <td><?= e($p['recipient_name']) ?></td>
        <td><?= e($p['weight']) ?> kg</td>
        <td><?= status_badge($p['current_status']) ?></td>
        <td><?= e($p['rider_name'] ?? '—') ?></td>
        <td><?= e(date('d M Y, H:i', strtotime($p['created_at']))) ?></td>
        <td><a href="seller_parcel.php?id=<?= (int)$p['id'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php layout_footer();
