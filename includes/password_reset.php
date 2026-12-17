<?php
/**
 * Forgot password. Used by forgot-password.php. There are two ways in:
 *
 * A. Email + recovery code (includes/recovery_code.php). Right code → choose a new password.
 * B. "Send SMS", for people who lost their recovery code:
 *  1. The person enters the email AND mobile number on their account (passengers and drivers;
 *     admins have no phone number on file, so another admin resets theirs).
 *  2. A 6-digit code is "sent by SMS" — for this school project it appears on screen as a phone
 *     notification, like the bank OTP on the wallet top-up page. Only a hash of it is kept, in the
 *     session, for RESET_CODE_MINUTES, with RESET_MAX_TRIES attempts.
 *  3. With the right code they choose a new password (same rules as registration).
 * Either way the account then gets a new recovery code, and the old one stops working.
 * The answer to step 1 is the same whether or not the details match, so the page can't be used to
 * find out which emails are registered.
 */

require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/recovery_code.php';

const RESET_CODE_MINUTES = 10;     // the code works for this long
const RESET_MAX_TRIES = 5;         // wrong codes before starting again
const RESET_RESEND_SECONDS = 30;   // wait before "Send a new code"
const RESET_REQUEST_LIMIT = 5;     // codes per browser …
const RESET_REQUEST_WINDOW = 900;  // … every 15 minutes

const RESET_ROLES = [
    'passenger' => ['table' => 'passengers', 'label' => 'Passenger', 'desc' => 'Book rides and manage your trips'],
    'driver'    => ['table' => 'drivers',    'label' => 'Driver',    'desc' => 'Take ride requests and see your earnings'],
];

/** Accounts whose email AND mobile number both match: [['role','id','name','phone'], …]. */
function reset_find_accounts(string $email, string $phone): array
{
    $found = [];
    foreach (RESET_ROLES as $role => $r) {
        $s = db()->prepare("SELECT id, name, phone FROM {$r['table']} WHERE email = ? AND phone = ?");
        $s->execute([strtolower(trim($email)), $phone]);
        if ($row = $s->fetch()) $found[] = ['role' => $role, 'id' => (int)$row['id'], 'name' => $row['name'], 'phone' => $row['phone']];
    }
    return $found;
}

/** "012-3456789" → "012-***6789" */
function mask_phone(string $phone): string
{
    return preg_replace('/^(\d{3})-?\d+(\d{4})$/', '$1-***$2', $phone) ?: $phone;
}

/** Start (or restart) the code step for one account. Returns the new code (to "send"). */
function reset_send_code(array $account): string
{
    $code = (string)random_int(100000, 999999);
    $_SESSION['pw_reset'] = [
        'role' => $account['role'], 'id' => $account['id'], 'phone' => mask_phone($account['phone']),
        'hash' => password_hash($code, PASSWORD_DEFAULT), 'expires' => time() + RESET_CODE_MINUTES * 60,
        'tries' => 0, 'sent_at' => time(), 'sms' => $code, 'verified' => false,
    ];
    return $code;
}

/** Change the password of the account that was verified. Returns its new recovery code. */
function reset_set_password(string $role, int $id, string $password): string
{
    $table = RESET_ROLES[$role]['table'];   // whitelisted
    db()->prepare("UPDATE $table SET password_hash = ?, updated_at = NOW() WHERE id = ?")
        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    return recovery_code_issue($role, $id);
}
