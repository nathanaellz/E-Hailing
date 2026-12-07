<?php
/**
 * Crab's commission: the share of each trip's fare that Crab keeps (default 10%).
 *
 *  - Admins set the rate on admin/earnings.php (stored in app_settings.commission_rate).
 *  - When a trip is completed, the current rate and the amount are saved on the ride
 *    (rides.commission_rate, rides.commission), so a later change never rewrites past earnings.
 *  - The driver earns fare - commission. Promo discounts are paid by Crab (see includes/vouchers.php),
 *    so Crab's net = commission - discounts.
 */

const COMMISSION_DEFAULT = 10.0;   // % used until an admin changes it
const COMMISSION_MAX = 50.0;       // highest rate an admin can set

/** A setting from app_settings (or $default). */
function app_setting(string $name, ?string $default = null): ?string
{
    $s = db()->prepare('SELECT value FROM app_settings WHERE name = ?');
    $s->execute([$name]);
    $v = $s->fetchColumn();
    return $v === false ? $default : (string)$v;
}

/** The commission rate in % for trips completed now. */
function commission_rate(): float
{
    static $rate = null;   // read once per page
    return $rate ??= (float)app_setting('commission_rate', (string)COMMISSION_DEFAULT);
}

/** Crab's cut of a fare at a rate (%), rounded to the sen. */
function commission_for(float $fare, float $rate): float
{
    return round($fare * $rate / 100, 2);
}

/** "10%" / "12.5%" */
function format_rate(float $rate): string
{
    return rtrim(rtrim(number_format($rate, 2), '0'), '.') . '%';
}

/** Change the rate (admin). Returns an error message, or null when saved. */
function commission_set_rate(string $input, int $adminId): ?string
{
    $input = trim(str_replace('%', '', $input));
    if (!is_numeric($input)) return 'Enter the commission as a number, e.g. 10.';
    $rate = round((float)$input, 2);
    if ($rate < 0 || $rate > COMMISSION_MAX) return 'The commission must be between 0% and ' . format_rate(COMMISSION_MAX) . '.';
    db()->prepare("INSERT INTO app_settings (name, value, updated_by) VALUES ('commission_rate', ?, ?)
                   ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by), updated_at = NOW()")
        ->execute([(string)$rate, $adminId]);
    return null;
}

/** SQL for what a driver earns from a ride row (alias r): the fare minus Crab's commission. */
const DRIVER_NET_SQL = '(r.fare - COALESCE(r.commission, 0))';
