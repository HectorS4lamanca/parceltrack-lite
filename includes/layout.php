<?php
/** Shared page layout (all members). Menus are convenience only – access is enforced server-side. */
declare(strict_types=1);

function layout_header(string $title, ?array $user = null): void
{
    $links = [];
    if ($user) {
        $links = match ($user['role']) {
            'seller' => ['seller_parcels.php' => 'My Parcels', 'seller_new_parcel.php' => 'Register Parcel'],
            'admin'  => ['admin_parcels.php' => 'Assign Riders', 'admin_users.php' => 'Users'],
            'rider'  => ['rider_parcels.php' => 'My Deliveries'],
            default  => [],
        };
    }
    $current = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · ParcelTrack Lite</title>
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php"><span class="logo">RX</span> ParcelTrack Lite</a>
  <nav>
    <?php foreach ($links as $href => $label): ?>
      <a href="<?= e($href) ?>" class="<?= $current === $href ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="track.php" class="<?= $current === 'track.php' ? 'active' : '' ?>">Track Parcel</a>
  </nav>
  <div class="who">
    <?php if ($user): ?>
      <span><?= e($user['fullname']) ?> <span class="role role-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span></span>
      <a href="change_password.php" class="small">Password</a>
      <form method="post" action="logout.php" class="inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost">Log out</button>
      </form>
    <?php else: ?>
      <a href="login.php" class="btn btn-ghost">Sign in</a>
    <?php endif; ?>
  </div>
</header>
<main class="container">
  <?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
<?php
}

function layout_footer(): void
{
    ?>
</main>
<footer class="foot">RapidExpress Sdn. Bhd. · STTCK3033 Group 1 · test data only</footer>
</body>
</html>
<?php
}
