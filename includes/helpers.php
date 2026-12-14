<?php
/**
 * Shared helpers (all members).
 * Output encoding (SR06), CSRF tokens (recommended control), audit logging (SR10),
 * rate limiting (SR03 / SR07).
 */
declare(strict_types=1);

/** Encode any value before printing it into HTML (prevents stored/reflected XSS – SR06). */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $page): never
{
    header('Location: ' . $page);
    exit;
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);
}

// ------------------------------------------------------------------ CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Every state-changing POST must call this first. */
function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back and try again.');
    }
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    verify_csrf();
}

// ------------------------------------------------------------------ Flash messages
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ------------------------------------------------------------------ Audit log (SR10)
/** Never pass passwords or full addresses into $detail. */
function audit_log(?int $actorId, string $event, string $outcome, ?string $detail = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO audit_logs (actor_user_id, event_type, outcome, detail, ip_address) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$actorId, $event, $outcome, $detail ? mb_substr($detail, 0, 150) : null, client_ip()]);
}

// ------------------------------------------------------------------ Rate limiting (SR03, SR07)
function rate_count(string $action, string $column, string $value, int $minutes): int
{
    $col = $column === 'ip' ? 'ip_address' : 'subject';  // fixed allowlist, never user input
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM rate_limit_events
         WHERE action = ? AND $col = ? AND attempted_at > (NOW() - INTERVAL ? MINUTE)"
    );
    $stmt->execute([$action, $value, $minutes]);
    return (int)$stmt->fetchColumn();
}

function rate_record(string $action, string $subject): void
{
    $stmt = db()->prepare('INSERT INTO rate_limit_events (action, subject, ip_address) VALUES (?, ?, ?)');
    $stmt->execute([$action, mb_substr($subject, 0, 150), client_ip()]);
}

function rate_clear(string $action, string $subject): void
{
    $stmt = db()->prepare('DELETE FROM rate_limit_events WHERE action = ? AND subject = ?');
    $stmt->execute([$action, $subject]);
}

// ------------------------------------------------------------------ Domain constants
const PARCEL_STATUSES = ['Registered', 'Assigned', 'Picked Up', 'In Transit', 'Out for Delivery', 'Delivered', 'Failed Delivery'];
/** Statuses a Rider is allowed to set (SR08 – reject anything else). */
const RIDER_STATUSES = ['Picked Up', 'In Transit', 'Out for Delivery', 'Delivered', 'Failed Delivery'];

function status_badge(string $status): string
{
    $cls = match ($status) {
        'Registered'       => 'b-grey',
        'Assigned'         => 'b-blue',
        'Delivered'        => 'b-green',
        'Failed Delivery'  => 'b-red',
        default            => 'b-amber',
    };
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}
