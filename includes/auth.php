<?php
/**
 * M1 – Login and User Management: authentication & authorisation helpers.
 * SR03 session regeneration/destroy, SR04 role check on EVERY request,
 * disabled accounts lose access immediately (P1).
 */
declare(strict_types=1);

const MIN_PASSWORD_LENGTH = 10;     // SR02 / P2
const MAX_FAILED_LOGINS   = 5;      // per email
const LOCKOUT_MINUTES     = 15;
const MAX_FAILS_PER_IP    = 20;

/**
 * Returns the logged-in user, re-read from the database on every request,
 * so a role change or account disable takes effect immediately.
 */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $stmt = db()->prepare('SELECT id, fullname, email, role, is_active FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['uid']]);
        $row = $stmt->fetch();
        if ($row && (int)$row['is_active'] === 1) {
            $user = $row;
        } else {
            logout_session();   // disabled or deleted account -> kicked out
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $u;
}

/** Server-side role enforcement (SR04 / SR08). Hiding menus is NOT relied on. */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        audit_log((int)$u['id'], 'access_denied', 'failure', basename($_SERVER['SCRIPT_NAME']));
        http_response_code(403);
        exit('403 – You do not have permission to access this page.');
    }
    return $u;
}

/** Called after a successful password check. */
function login_session(array $user): void
{
    session_regenerate_id(true);          // prevents session fixation (SR03)
    $_SESSION = [];
    $_SESSION['uid']       = (int)$user['id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['last_seen'] = time();
}

function logout_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();                     // SR03
    session_start();
    session_regenerate_id(true);
}

function home_for_role(string $role): string
{
    return match ($role) {
        'admin'  => 'admin_parcels.php',
        'seller' => 'seller_parcels.php',
        'rider'  => 'rider_parcels.php',
        default  => 'login.php',
    };
}

/** Password policy (P2): min 10 chars, at least one letter and one digit. Returns error or null. */
function password_policy_error(string $pw): ?string
{
    if (mb_strlen($pw) < MIN_PASSWORD_LENGTH) {
        return 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters.';
    }
    if (mb_strlen($pw) > 128) {
        return 'Password is too long.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}
