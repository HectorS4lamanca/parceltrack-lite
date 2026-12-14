<?php
/**
 * M1 – Admin user management: create Rider accounts, enable/disable Riders.
 * SR04: Admin-only; role for created accounts is fixed to 'rider' on the server.
 * P1: Rider accounts can be disabled immediately (disabled users are logged out on next request).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$errors = [];
$fullname = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_rider') {
        $fullname = trim((string)($_POST['fullname'] ?? ''));
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $pw       = (string)($_POST['password'] ?? '');

        if (!preg_match("/^[\\p{L} .'\\-]{3,100}$/u", $fullname)) {
            $errors[] = 'Full name must be 3–100 letters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($err = password_policy_error($pw)) {
            $errors[] = $err;
        }
        if (!$errors) {
            $c = db()->prepare('SELECT 1 FROM users WHERE email = ?');
            $c->execute([$email]);
            if ($c->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $s = db()->prepare("INSERT INTO users (fullname, email, password_hash, role, is_active) VALUES (?, ?, ?, 'rider', 1)");
                $s->execute([$fullname, $email, password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12])]);
                audit_log((int)$user['id'], 'rider_create', 'success', 'user ' . db()->lastInsertId());
                flash('success', 'Rider account created for ' . $fullname . '.');
                redirect('admin_users.php');
            }
        }
    } elseif ($action === 'toggle') {
        $id = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        // Only rider accounts can be toggled here
        $s = db()->prepare("UPDATE users SET is_active = 1 - is_active WHERE id = ? AND role = 'rider'");
        $s->execute([$id ?: 0]);
        if ($s->rowCount() === 1) {
            audit_log((int)$user['id'], 'rider_toggle', 'success', 'user ' . $id);
            flash('success', 'Rider account status changed.');
        } else {
            audit_log((int)$user['id'], 'rider_toggle', 'failure', 'invalid user ' . (int)$id);
            flash('danger', 'Only rider accounts can be enabled or disabled here.');
        }
        redirect('admin_users.php');
    } else {
        http_response_code(400);
        exit('Unknown action.');
    }
}

$users = db()->query('SELECT id, fullname, email, role, is_active, created_at FROM users ORDER BY role, fullname')->fetchAll();
layout_header('Users', $user);
?>
<div class="page-head">
  <h1>User management</h1>
  <p class="muted">Sellers register themselves. Admin creates and disables Rider accounts.</p>
</div>
<div class="grid2 wide-left">
  <section class="card flush">
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['fullname']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="role role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
          <td><?= $u['is_active'] ? '<span class="badge b-green">Active</span>' : '<span class="badge b-red">Disabled</span>' ?></td>
          <td>
            <?php if ($u['role'] === 'rider'): ?>
              <form method="post" action="admin_users.php" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm <?= $u['is_active'] ? 'btn-ghost' : '' ?>" type="submit"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="card">
    <h2>Create rider account</h2>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" action="admin_users.php" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_rider">
      <label for="fullname">Full name</label>
      <input id="fullname" name="fullname" maxlength="100" value="<?= e($fullname) ?>" required>
      <label for="email">Email</label>
      <input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required>
      <label for="password">Temporary password <span class="muted">(min 10)</span></label>
      <input id="password" name="password" type="password" minlength="10" maxlength="128" required>
      <button type="submit" class="btn btn-primary btn-block">Create rider</button>
    </form>
  </section>
</div>
<?php layout_footer();
