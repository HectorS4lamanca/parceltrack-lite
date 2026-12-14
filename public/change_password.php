<?php
/** M1 – Change password (any role). Requires current password; new one follows P2; session ID regenerated. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    $s = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $s->execute([$user['id']]);
    $hash = (string)$s->fetchColumn();

    if (!password_verify($current, $hash)) {
        $errors[] = 'Current password is incorrect.';
    }
    if ($err = password_policy_error($new)) {
        $errors[] = $err;
    }
    if ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    }
    if ($new !== '' && $new === $current) {
        $errors[] = 'New password must be different from the current one.';
    }

    if (!$errors) {
        $u = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $u->execute([password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]), $user['id']]);
        session_regenerate_id(true);
        audit_log((int)$user['id'], 'password_change', 'success');
        flash('success', 'Password changed.');
        redirect(home_for_role($user['role']));
    }
    audit_log((int)$user['id'], 'password_change', 'failure');
}

layout_header('Change password', $user);
?>
<section class="auth-card">
  <h1>Change password</h1>
  <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" action="change_password.php" novalidate>
    <?= csrf_field() ?>
    <label for="current_password">Current password</label>
    <input id="current_password" name="current_password" type="password" maxlength="128" required>
    <label for="new_password">New password <span class="muted">(min 10, letters and numbers)</span></label>
    <input id="new_password" name="new_password" type="password" minlength="10" maxlength="128" required>
    <label for="confirm_password">Confirm new password</label>
    <input id="confirm_password" name="confirm_password" type="password" minlength="10" maxlength="128" required>
    <button type="submit" class="btn btn-primary btn-block">Change password</button>
  </form>
</section>
<?php layout_footer();
