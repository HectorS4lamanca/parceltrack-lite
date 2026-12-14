<?php
/**
 * M2 – Parcel registration interface (Seller only).
 * seller_id comes from the SESSION, never from the form (SR06). Server-side validation (SR05).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/parcels.php';

$user = require_role('seller');
$errors = [];
$data = ['recipient_name' => '', 'recipient_phone' => '', 'recipient_address' => '', 'weight' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$data, $errors] = validate_parcel_input($_POST);
    if (!$errors) {
        $tn = create_parcel((int)$user['id'], $data);
        audit_log((int)$user['id'], 'parcel_register', 'success', 'tracking ' . $tn);
        flash('success', 'Parcel registered. Tracking number: ' . $tn);
        redirect('seller_parcels.php?new=' . urlencode($tn));
    }
}

layout_header('Register parcel', $user);
?>
<div class="page-head">
  <h1>Register a parcel</h1>
  <p class="muted">A unique random tracking number is generated after you submit.</p>
</div>
<section class="card narrow">
  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <strong>Please fix the following:</strong>
      <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>
  <form method="post" action="seller_new_parcel.php" novalidate>
    <?= csrf_field() ?>
    <label for="recipient_name">Recipient name</label>
    <input id="recipient_name" name="recipient_name" maxlength="100" value="<?= e($data['recipient_name']) ?>" required>

    <label for="recipient_phone">Recipient phone</label>
    <input id="recipient_phone" name="recipient_phone" maxlength="15" placeholder="0123456789" value="<?= e($data['recipient_phone']) ?>" required>

    <label for="recipient_address">Recipient address</label>
    <textarea id="recipient_address" name="recipient_address" maxlength="255" rows="3" required><?= e($data['recipient_address']) ?></textarea>

    <label for="weight">Weight (kg)</label>
    <input id="weight" name="weight" inputmode="decimal" maxlength="5" placeholder="1.50" value="<?= e($data['weight']) ?>" required>

    <button type="submit" class="btn btn-primary">Register parcel</button>
    <a href="seller_parcels.php" class="btn btn-ghost">Cancel</a>
  </form>
</section>
<?php layout_footer();
