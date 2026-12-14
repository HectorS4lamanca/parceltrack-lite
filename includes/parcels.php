<?php
/**
 * M2 – Parcel helpers: validation (SR05), secure tracking numbers (SR07), ownership-checked fetch (SR06).
 */
declare(strict_types=1);

const TRACKING_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';   // no 0/O/1/I/L confusion
const MAX_WEIGHT_KG     = 30.00;

/** "RX" + 12 characters chosen with random_int() (CSPRNG). 31^12 ≈ 7.9 × 10^17 combinations. */
function generate_tracking_number(): string
{
    $out = 'RX';
    $max = strlen(TRACKING_ALPHABET) - 1;
    for ($i = 0; $i < 12; $i++) {
        $out .= TRACKING_ALPHABET[random_int(0, $max)];
    }
    return $out;
}

/** Validate a parcel form server-side. Returns [cleanData, errors]. */
function validate_parcel_input(array $in): array
{
    $errors = [];
    $name    = trim((string)($in['recipient_name'] ?? ''));
    $phone   = preg_replace('/[\s\-]/', '', (string)($in['recipient_phone'] ?? ''));
    $address = trim((string)($in['recipient_address'] ?? ''));
    $weight  = trim((string)($in['weight'] ?? ''));

    if (!preg_match("/^[\\p{L} .'\\-]{2,100}$/u", $name)) {
        $errors[] = 'Recipient name must be 2–100 letters (no symbols such as < > or quotes).';
    }
    if (str_starts_with($phone, '+60')) {
        $phone = '0' . substr($phone, 3);
    }
    if (!preg_match('/^0(1\d{8,9}|[3-9]\d{7,8})$/', $phone)) {
        $errors[] = 'Enter a valid Malaysian phone number, e.g. 0123456789.';
    }
    $addrLen = mb_strlen($address);
    if ($addrLen < 10 || $addrLen > 255) {
        $errors[] = 'Address must be 10–255 characters.';
    }
    if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $weight) || (float)$weight <= 0 || (float)$weight > MAX_WEIGHT_KG) {
        $errors[] = 'Weight must be a positive number up to ' . MAX_WEIGHT_KG . ' kg (max 2 decimal places).';
    }

    return [[
        'recipient_name'    => $name,
        'recipient_phone'   => $phone,
        'recipient_address' => $address,
        'weight'            => $weight,
    ], $errors];
}

/** Insert parcel + initial "Registered" history in ONE transaction. Returns tracking number. */
function create_parcel(int $sellerId, array $d): string
{
    $pdo = db();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $tn = generate_tracking_number();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO parcels (tracking_number, seller_id, recipient_name, recipient_phone, recipient_address, weight)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$tn, $sellerId, $d['recipient_name'], $d['recipient_phone'], $d['recipient_address'], $d['weight']]);
            $pid = (int)$pdo->lastInsertId();
            $h = $pdo->prepare("INSERT INTO status_history (parcel_id, status, changed_by) VALUES (?, 'Registered', ?)");
            $h->execute([$pid, $sellerId]);
            $pdo->commit();
            return $tn;
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if ($ex->getCode() !== '23000') {   // only retry on duplicate tracking number
                throw $ex;
            }
        }
    }
    throw new RuntimeException('Could not generate a unique tracking number.');
}

/** Fetch a parcel ONLY if it belongs to this seller (prevents IDOR – SR06). */
function find_seller_parcel(int $parcelId, int $sellerId): ?array
{
    $stmt = db()->prepare(
        'SELECT p.*, r.fullname AS rider_name
         FROM parcels p LEFT JOIN users r ON r.id = p.assigned_rider_id
         WHERE p.id = ? AND p.seller_id = ?'
    );
    $stmt->execute([$parcelId, $sellerId]);
    return $stmt->fetch() ?: null;
}

function parcel_history(int $parcelId): array
{
    $stmt = db()->prepare('SELECT status, changed_at FROM status_history WHERE parcel_id = ? ORDER BY changed_at, id');
    $stmt->execute([$parcelId]);
    return $stmt->fetchAll();
}
