<?php
/**
 * M1 – Seller self-registration.
 * SR04: role is hard-coded to 'seller' on the server – never taken from the form.
 * SR02: min 10-char password, bcrypt hash. SR01: prepared statements.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';

if (current_user()) {
    redirect(home_for_role(current_user()['role']));
}

$errors = [];
$fullname = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw       = (string)($_POST['password'] ?? '');
    $pw2      = (string)($_POST['password_confirm'] ?? '');

    if (!preg_match("/^[\\p{L} .'\\-]{3,100}$/u", $fullname)) {
        $errors[] = 'Full name must be 3–100 letters (spaces, dots, apostrophes and hyphens allowed).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($err = password_policy_error($pw)) {
        $errors[] = $err;
    }
    if ($pw !== $pw2) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $stmt = db()->prepare(
                "INSERT INTO users (fullname, email, password_hash, role, is_active) VALUES (?, ?, ?, 'seller', 1)"
            );
            $stmt->execute([$fullname, $email, password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12])]);
            audit_log((int)db()->lastInsertId(), 'seller_register', 'success');
            flash('success', 'Seller account created. Please sign in.');
            redirect('login.php');
        }
    }
}

layout_header('Create seller account');
?>
<section class="auth-card">
  <h1>Create seller account</h1>
  <p class="muted">Self-registration creates <strong>Seller</strong> accounts only. Rider accounts are created by Admin.</p>
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
  <?php endforeach; ?>
  <form method="post" action="register.php" novalidate>
    <?= csrf_field() ?>
    <label for="fullname">Full name</label>
    <input id="fullname" name="fullname" maxlength="100" value="<?= e($fullname) ?>" required>
    <label for="email">Email</label>
    <input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required>
    <label for="password">Password <span class="muted">(min 10 characters, letters and numbers)</span></label>
    <input id="password" name="password" type="password" minlength="10" maxlength="128" required>
    <label for="password_confirm">Confirm password</label>
    <input id="password_confirm" name="password_confirm" type="password" minlength="10" maxlength="128" required>
    <button type="submit" class="btn btn-primary btn-block">Create account</button>
  </form>
  <p class="small">Already registered? <a href="login.php">Sign in</a></p>
</section>
<?php layout_footer();
