<?php
/**
 * M1 – Login interface.
 * SR01 prepared query, SR02 bcrypt verify, SR03 lockout + session regeneration,
 * SR04 disabled accounts rejected, SR10 success/failure logged. Generic error (no user enumeration).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user()) {
    redirect(home_for_role(current_user()['role']));
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $generic  = 'Invalid email or password.';

    $lockedEmail = rate_count('login_fail', 'subject', $email, LOCKOUT_MINUTES) >= MAX_FAILED_LOGINS;
    $lockedIp    = rate_count('login_fail', 'ip', client_ip(), LOCKOUT_MINUTES) >= MAX_FAILS_PER_IP;

    if ($lockedEmail || $lockedIp) {
        audit_log(null, 'login', 'failure', 'blocked: too many attempts');
        $error = 'Too many failed attempts. Please wait ' . LOCKOUT_MINUTES . ' minutes and try again.';
    } elseif ($email === '' || $password === '' || strlen($email) > 150 || strlen($password) > 128) {
        $error = $generic;
    } else {
        $stmt = db()->prepare('SELECT id, fullname, email, password_hash, role, is_active FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always run password_verify so response time does not reveal whether the email exists
        $hash = $user['password_hash'] ?? '$2y$12$AVVWiLhCn4PYAfnzQwkt5OedPetT/Q3dVznzwKj3dihpF6MSx..BW';
        $ok   = password_verify($password, $hash);

        if ($user && $ok && (int)$user['is_active'] === 1) {
            rate_clear('login_fail', $email);
            if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
                $up = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $up->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $user['id']]);
            }
            login_session($user);
            audit_log((int)$user['id'], 'login', 'success');
            redirect(home_for_role($user['role']));
        }

        rate_record('login_fail', $email);
        $reason = !$user ? 'unknown account' : (!$ok ? 'wrong password' : 'disabled account');
        audit_log($user ? (int)$user['id'] : null, 'login', 'failure', $reason);
        $error = $generic;   // same message for every failure reason
    }
}

layout_header('Sign in');
?>
<section class="auth-card">
  <h1>Sign in</h1>
  <p class="muted">Seller, Rider and Admin accounts</p>
  <?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" action="login.php" autocomplete="off" novalidate>
    <?= csrf_field() ?>
    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required autofocus>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" maxlength="128" required>
    <button type="submit" class="btn btn-primary btn-block">Sign in</button>
  </form>
  <p class="small">New seller? <a href="register.php">Create a seller account</a></p>
</section>
<?php layout_footer();
