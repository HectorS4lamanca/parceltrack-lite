<?php
/** M1 – Logout (POST + CSRF only, so a link or image cannot log users out). SR03: session destroyed. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

require_post();
$u = current_user();
if ($u) {
    audit_log((int)$u['id'], 'logout', 'success');
}
logout_session();
flash('success', 'You have been logged out.');
redirect('login.php');
