<?php
/**
 * Promotional vouchers — created by admins (admin/vouchers.php, admin/voucher_edit.php),
 * used by passengers when booking (passenger/book.php → booking_create()).
 *
 *  - Type:  'percent' (e.g. 20% off, optionally capped at max_discount) or 'amount' (e.g. RM 5 off).
 *  - When:  available from starts_at until ends_at (admins pick the period); admins can pause one.
 *  - Rules: optional minimum fare, one ride type only, total uses, uses per passenger.
 *  - A "use" is a trip booked with the voucher that wasn't cancelled — cancelling gives it back.
 *  - The discount is paid by Crab: rides.fare stays the full fare (the driver earns it, minus Crab's commission) and the
 *    passenger pays fare - discount. The discount is never more than the fare.
 * All date checks use MySQL's NOW() (kept in the app's timezone by includes/db.php).
 */

const VOUCHER_TYPES = ['percent' => 'Percentage off', 'amount' => 'Fixed amount off (RM)'];
const VOUCHER_STATUSES = ['active' => 'Active', 'scheduled' => 'Scheduled', 'expired' => 'Ended', 'paused' => 'Paused', 'used_up' => 'Fully used'];

/** Base query: vouchers with their use counts and timing flags. */
function voucher_select_sql(): string
{
    return "SELECT v.*,
                   (SELECT COUNT(*) FROM rides r WHERE r.voucher_id = v.id AND r.status <> 'cancelled') AS uses,
                   (SELECT COALESCE(SUM(r.discount), 0) FROM rides r WHERE r.voucher_id = v.id AND r.status = 'completed') AS discount_given,
                   (NOW() < v.starts_at) AS not_started,
                   (NOW() >= v.ends_at)  AS ended,
                   TIMESTAMPDIFF(SECOND, NOW(), v.starts_at) AS starts_in,
                   TIMESTAMPDIFF(SECOND, NOW(), v.ends_at)   AS ends_in
            FROM vouchers v";
}

function voucher_find(int $id): ?array
{
    $s = db()->prepare(voucher_select_sql() . ' WHERE v.id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}

function voucher_find_code(string $code): ?array
{
    $s = db()->prepare(voucher_select_sql() . ' WHERE v.code = ?');
    $s->execute([strtoupper(trim($code))]);
    return $s->fetch() ?: null;
}

/** active | scheduled | expired | paused | used_up */
function voucher_status(array $v): string
{
    if ((int)$v['ended']) return 'expired';
    if (!(int)$v['is_active']) return 'paused';
    if ($v['usage_limit'] !== null && (int)$v['uses'] >= (int)$v['usage_limit']) return 'used_up';
    if ((int)$v['not_started']) return 'scheduled';
    return 'active';
}

function voucher_badge(array $v): string
{
    $st = voucher_status($v);
    $cls = ['active' => 'active', 'scheduled' => 'pending', 'expired' => 'cancelled', 'paused' => 'suspended', 'used_up' => 'cancelled'][$st];
    return '<span class="badge badge-' . $cls . '">' . e(VOUCHER_STATUSES[$st]) . '</span>';
}

/** "20% off (up to RM 10.00)" / "RM 5.00 off" */
function voucher_label(array $v): string
{
    if ($v['discount_type'] === 'percent') {
        $pct = rtrim(rtrim(number_format((float)$v['discount_value'], 2), '0'), '.');
        return $pct . '% off' . ($v['max_discount'] !== null ? ' (up to ' . money($v['max_discount']) . ')' : '');
    }
    return money($v['discount_value']) . ' off';
}

/** "Min. fare RM 15.00 · Crab Premium only" (empty when there are no conditions) */
function voucher_conditions(array $v): string
{
    $c = [];
    if ((float)$v['min_fare'] > 0) $c[] = 'Min. fare ' . money($v['min_fare']);
    if ($v['service_type']) $c[] = FARES[$v['service_type']]['label'] . ' only';
    return implode(' · ', $c);
}

/** "in 3 days", "in 5 hours", "2 days ago" — for an offset in seconds from now */
function voucher_when(int $seconds): string
{
    $abs = abs($seconds);
    if ($abs < 3600) $txt = max(1, (int)round($abs / 60)) . ' min';
    elseif ($abs < 86400 * 2) $txt = (int)round($abs / 3600) . ' hours';
    else $txt = (int)round($abs / 86400) . ' days';
    if ($txt === '1 hours') $txt = '1 hour';
    return $seconds >= 0 ? 'in ' . $txt : $txt . ' ago';
}

/** How long a voucher is available: "7 days", "1 day 12 hours", "3 hours". */
function voucher_duration(string $start, string $end): string
{
    $mins = max(0, (int)round((strtotime($end) - strtotime($start)) / 60));
    $d = intdiv($mins, 1440); $h = intdiv($mins % 1440, 60); $m = $mins % 60;
    $parts = [];
    if ($d) $parts[] = $d . ' day' . ($d === 1 ? '' : 's');
    if ($h) $parts[] = $h . ' hour' . ($h === 1 ? '' : 's');
    if ($m && !$d) $parts[] = $m . ' min';
    return $parts ? implode(' ', $parts) : '0 min';
}

/** The discount a voucher gives on a fare (no eligibility checks). Never more than the fare. */
function voucher_discount(array $v, float $fare): float
{
    $d = $v['discount_type'] === 'percent'
        ? round($fare * (float)$v['discount_value'] / 100, 2)
        : (float)$v['discount_value'];
    if ($v['discount_type'] === 'percent' && $v['max_discount'] !== null) $d = min($d, (float)$v['max_discount']);
    return round(min($d, $fare), 2);
}

/** How many trips this passenger has booked with the voucher (not counting cancelled ones). */
function voucher_passenger_uses(int $voucherId, int $passengerId): int
{
    $s = db()->prepare("SELECT COUNT(*) FROM rides WHERE voucher_id = ? AND passenger_id = ? AND status <> 'cancelled'");
    $s->execute([$voucherId, $passengerId]);
    return (int)$s->fetchColumn();
}

/**
 * Why this passenger can't use the voucher right now (or null if they can).
 * With $type / $fare, also checks the ride type and minimum fare of the trip.
 */
function voucher_problem(?array $v, int $passengerId, ?string $type = null, ?float $fare = null): ?string
{
    if (!$v) return 'That promo code doesn\'t exist. Check the spelling and try again.';
    $code = $v['code'];
    switch (voucher_status($v)) {
        case 'expired':   return $code . ' ended on ' . fmt_datetime($v['ends_at'], 'j M Y, g:i A') . '.';
        case 'paused':    return $code . ' isn\'t available at the moment.';
        case 'used_up':   return $code . ' has been fully redeemed.';
        case 'scheduled': return $code . ' starts on ' . fmt_datetime($v['starts_at'], 'j M Y, g:i A') . '.';
    }
    $mine = voucher_passenger_uses((int)$v['id'], $passengerId);
    if ($mine >= (int)$v['per_passenger_limit']) {
        return (int)$v['per_passenger_limit'] === 1 ? 'You\'ve already used ' . $code . '.' : 'You\'ve used ' . $code . ' the maximum ' . (int)$v['per_passenger_limit'] . ' times.';
    }
    if ($type !== null && $v['service_type'] && $v['service_type'] !== $type) {
        return $code . ' is only for ' . FARES[$v['service_type']]['label'] . ' rides.';
    }
    if ($fare !== null && $fare < (float)$v['min_fare']) {
        return $code . ' needs a fare of at least ' . money($v['min_fare']) . ' (this trip is ' . money($fare) . ').';
    }
    return null;
}

/** What the booking page needs to know about a voucher (also returned by the code check). */
function voucher_public(array $v, int $passengerId): array
{
    return [
        'code' => $v['code'], 'title' => $v['title'], 'label' => voucher_label($v), 'conditions' => voucher_conditions($v),
        'type' => $v['discount_type'], 'value' => (float)$v['discount_value'],
        'max' => $v['max_discount'] !== null ? (float)$v['max_discount'] : null,
        'min_fare' => (float)$v['min_fare'], 'service_type' => $v['service_type'],
        'ends' => 'Ends ' . voucher_when((int)$v['ends_in']),
        'left' => (int)$v['per_passenger_limit'] - voucher_passenger_uses((int)$v['id'], $passengerId),
    ];
}

/** Vouchers listed under "Offers for you": public, available now, and not used up by this passenger. */
function vouchers_for_passenger(int $passengerId): array
{
    $rows = db()->query(voucher_select_sql() . " WHERE v.is_public = 1 AND v.is_active = 1 AND NOW() >= v.starts_at AND NOW() < v.ends_at
                                                 ORDER BY v.ends_at")->fetchAll();
    $out = [];
    foreach ($rows as $v) {
        if (!voucher_problem($v, $passengerId)) $out[] = voucher_public($v, $passengerId);
    }
    return $out;
}

/* ---------------------------------------------------------------------------
 * Admin form
 * ------------------------------------------------------------------------- */

/** "2026-12-01T09:30" (from <input type="datetime-local">) → "2026-12-01 09:30:00", or null. */
function voucher_parse_datetime(string $raw): ?string
{
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $raw) ?: DateTime::createFromFormat('Y-m-d\TH:i:s', $raw);
    return $d ? $d->format('Y-m-d H:i:00') : null;
}

/**
 * Check the admin's voucher form. $existing = the voucher being edited (null when creating).
 * @return array [clean values for the database, errors]
 */
function voucher_validate(array $in, ?array $existing): array
{
    $e = [];
    $code = strtoupper(preg_replace('/\s+/', '', (string)($in['code'] ?? '')));
    $title = trim(preg_replace('/\s+/', ' ', (string)($in['title'] ?? '')));
    $desc = trim(preg_replace('/\s+/', ' ', (string)($in['description'] ?? '')));
    $type = (string)($in['discount_type'] ?? '');
    $num = fn($k) => trim((string)($in[$k] ?? ''));

    if (!preg_match('/^[A-Z0-9]{4,20}$/', $code)) {
        $e['code'] = 'Use 4–20 letters and numbers, no spaces (e.g. RAYA2027).';
    } else {
        $s = db()->prepare('SELECT id FROM vouchers WHERE code = ? AND id <> ?');
        $s->execute([$code, $existing['id'] ?? 0]);
        if ($s->fetch()) $e['code'] = 'Another voucher already uses this code.';
    }
    if (mb_strlen($title) < 3 || mb_strlen($title) > 80) $e['title'] = 'Give the voucher a title of 3–80 characters.';
    if (mb_strlen($desc) > 255) $e['description'] = 'Keep the description under 255 characters.';
    if (!isset(VOUCHER_TYPES[$type])) $e['discount_type'] = 'Choose a percentage or a fixed RM discount.';

    $value = $num('discount_value');
    if (!is_numeric($value) || round((float)$value, 2) != (float)$value) {
        $e['discount_value'] = 'Enter a number (up to 2 decimal places).';
    } elseif ($type === 'percent' && ((float)$value < 1 || (float)$value > 100)) {
        $e['discount_value'] = 'A percentage discount must be between 1% and 100%.';
    } elseif ($type === 'amount' && ((float)$value < 0.5 || (float)$value > 200)) {
        $e['discount_value'] = 'A fixed discount must be between RM 0.50 and RM 200.';
    }

    $max = $num('max_discount');
    if ($type === 'percent' && $max !== '' && (!is_numeric($max) || (float)$max < 0.5 || (float)$max > 200)) {
        $e['max_discount'] = 'Leave empty for no cap, or enter RM 0.50 – RM 200.';
    }
    $min = $num('min_fare');
    if ($min !== '' && (!is_numeric($min) || (float)$min < 0 || (float)$min > 1000)) $e['min_fare'] = 'Enter RM 0 – RM 1,000, or leave empty.';
    $service = (string)($in['service_type'] ?? '');
    if ($service !== '' && !isset(FARES[$service])) $e['service_type'] = 'Choose a ride type.';

    $start = voucher_parse_datetime((string)($in['starts_at'] ?? ''));
    $end = voucher_parse_datetime((string)($in['ends_at'] ?? ''));
    if (!$start) $e['starts_at'] = 'Choose when the voucher becomes available.';
    if (!$end) $e['ends_at'] = 'Choose when the voucher ends.';
    if ($start && $end) {
        if (strtotime($end) <= strtotime($start)) $e['ends_at'] = 'The end must be after the start.';
        elseif (strtotime($end) - strtotime($start) > 366 * 86400) $e['ends_at'] = 'A voucher can run for at most 1 year.';
        elseif (!$existing && strtotime($end) <= time()) $e['ends_at'] = 'This end time has already passed.';
    }

    $limit = $num('usage_limit');
    $uses = (int)($existing['uses'] ?? 0);
    if ($limit !== '' && (!ctype_digit($limit) || (int)$limit < 1 || (int)$limit > 1000000)) {
        $e['usage_limit'] = 'Enter a whole number, or leave empty for unlimited.';
    } elseif ($limit !== '' && (int)$limit < $uses) {
        $e['usage_limit'] = 'It has already been used ' . $uses . ' times — the limit can\'t be lower.';
    }
    $per = $num('per_passenger_limit');
    if (!ctype_digit($per) || (int)$per < 1 || (int)$per > 100) $e['per_passenger_limit'] = 'Enter 1 – 100.';

    $clean = [
        'code' => $code, 'title' => $title, 'description' => $desc === '' ? null : $desc,
        'discount_type' => $type, 'discount_value' => is_numeric($value) ? round((float)$value, 2) : 0,
        'max_discount' => $type === 'percent' && $max !== '' && is_numeric($max) ? round((float)$max, 2) : null,
        'min_fare' => $min !== '' && is_numeric($min) ? round((float)$min, 2) : 0,
        'service_type' => $service === '' ? null : $service,
        'starts_at' => $start, 'ends_at' => $end,
        'usage_limit' => $limit === '' ? null : (int)$limit,
        'per_passenger_limit' => ctype_digit($per) ? (int)$per : 1,
        'is_public' => !empty($in['is_public']) ? 1 : 0,
        'is_active' => !empty($in['is_active']) ? 1 : 0,
    ];
    return [$clean, $e];
}
