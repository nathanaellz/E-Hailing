<?php
/**
 * CrabPay wallet top-ups through a payment page — SIMULATED, no real money moves.
 *
 *   wallet.php   choose amount + how to pay:
 *                  - Online banking (FPX): bank + bank account number
 *                  - E-wallet: Touch 'n Go eWallet / Boost / ShopeePay / MAE + its mobile number
 *                  - a saved card
 *                → a "pending" top-up is created and the passenger is sent to …
 *   topup.php    the secure payment page: review the payment, then enter the 6-digit
 *                TAC / OTP from the (simulated) SMS to confirm — or cancel.
 *                Only a confirmed top-up adds money to the wallet.
 *
 * Rules: a pending top-up expires after TOPUP_EXPIRE_MINUTES; TOPUP_CODE_TRIES wrong codes
 * fail it; a new code can be requested every TOPUP_RESEND_SECONDS. Starting a new top-up
 * cancels an unfinished one. Only the last 4 digits of a bank account (or a masked phone
 * number) are stored. The one-time code lives in the passenger's session, never in the database.
 */

require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/validation.php';

const TOPUP_EXPIRE_MINUTES = 10;
const TOPUP_CODE_TRIES = 3;
const TOPUP_RESEND_SECONDS = 30;

const TOPUP_METHODS = ['fpx' => 'Online banking (FPX)', 'ewallet' => 'E-wallet', 'card' => 'Card'];
const FPX_BANKS = [
    'maybank' => 'Maybank', 'cimb' => 'CIMB Bank', 'public' => 'Public Bank', 'rhb' => 'RHB Bank',
    'hongleong' => 'Hong Leong Bank', 'ambank' => 'AmBank', 'bankislam' => 'Bank Islam', 'bsn' => 'BSN',
    'affin' => 'Affin Bank', 'alliance' => 'Alliance Bank', 'muamalat' => 'Bank Muamalat', 'rakyat' => 'Bank Rakyat',
    'hsbc' => 'HSBC Bank', 'ocbc' => 'OCBC Bank', 'uob' => 'UOB', 'scb' => 'Standard Chartered',
];
const EWALLETS = ['tng' => "Touch 'n Go eWallet", 'boost' => 'Boost', 'shopeepay' => 'ShopeePay', 'mae' => 'MAE'];

/** "•••• 4321" */
function mask_account(string $digits): string
{
    return '•••• ' . substr($digits, -4);
}

/** "012-3456789" → "012-•••6789" */
function mask_phone(?string $phone): string
{
    if (!$phone) return 'your registered mobile number';
    return substr($phone, 0, 4) . '•••' . substr($phone, -4);
}

/**
 * Check the wallet page's top-up form.
 * @return array [clean values, errors] — clean has amount, method, provider, account_masked, card_id
 */
function topup_validate(array $in, int $passengerId): array
{
    $errors = [];
    $custom = trim((string)($in['amount_custom'] ?? ''));
    $raw = $custom !== '' ? $custom : trim((string)($in['amount'] ?? ''));
    $amount = is_numeric($raw) ? round((float)$raw, 2) : 0;
    if ($amount < WALLET_TOPUP_MIN || $amount > WALLET_TOPUP_MAX) {
        $errors['amount_custom'] = 'Top up between ' . money(WALLET_TOPUP_MIN) . ' and ' . money(WALLET_TOPUP_MAX) . '.';
    }

    $clean = ['amount' => $amount, 'method' => (string)($in['method'] ?? ''), 'provider' => '', 'account_masked' => '', 'card_id' => null];
    switch ($clean['method']) {
        case 'fpx':
            $bank = (string)($in['bank'] ?? '');
            $account = preg_replace('/[\s-]/', '', (string)($in['account_no'] ?? ''));
            if (!isset(FPX_BANKS[$bank])) $errors['bank'] = 'Choose your bank.';
            if (!preg_match('/^\d{10,16}$/', $account)) $errors['account_no'] = 'Enter your bank account number (10–16 digits).';
            if (!$errors) { $clean['provider'] = FPX_BANKS[$bank]; $clean['account_masked'] = mask_account($account); }
            break;
        case 'ewallet':
            $wallet = (string)($in['ewallet'] ?? '');
            $phone = normalize_phone((string)($in['wallet_phone'] ?? ''));
            if (!isset(EWALLETS[$wallet])) $errors['ewallet'] = 'Choose your e-wallet.';
            if (!$phone) $errors['wallet_phone'] = 'Enter the mobile number registered with your e-wallet, e.g. 012-345 6789.';
            if (!$errors) { $clean['provider'] = EWALLETS[$wallet]; $clean['account_masked'] = mask_phone($phone); }
            break;
        case 'card':
            $card = find_card((int)($in['card_id'] ?? 0), $passengerId);
            if (!$card || card_expired($card)) {
                $errors['card_id'] = 'Choose one of your saved cards.';
            } else {
                $clean['provider'] = $card['brand'];
                $clean['account_masked'] = card_label($card);
                $clean['card_id'] = (int)$card['id'];
            }
            break;
        default:
            $errors['method'] = 'Choose how to pay for the top-up.';
    }
    return [$clean, $errors];
}

/** Pending top-ups older than TOPUP_EXPIRE_MINUTES can no longer be paid. */
function topup_expire_stale(int $passengerId): void
{
    db()->prepare("UPDATE wallet_topups SET status = 'expired', completed_at = NOW()
                   WHERE passenger_id = ? AND status = 'pending' AND created_at < NOW() - INTERVAL " . TOPUP_EXPIRE_MINUTES . " MINUTE")
        ->execute([$passengerId]);
}

/** Create a pending top-up (cancelling any unfinished one) and return its reference. */
function topup_start(int $passengerId, array $clean): string
{
    $pdo = db();
    $pdo->prepare("UPDATE wallet_topups SET status = 'cancelled', completed_at = NOW() WHERE passenger_id = ? AND status = 'pending'")
        ->execute([$passengerId]);
    do {
        $ref = 'CTU' . date('ymd') . substr(str_shuffle(str_repeat('ABCDEFGHJKLMNPQRSTUVWXYZ23456789', 2)), 0, 6);
        $s = $pdo->prepare('SELECT 1 FROM wallet_topups WHERE reference = ?');
        $s->execute([$ref]);
    } while ($s->fetch());
    $pdo->prepare('INSERT INTO wallet_topups (reference, passenger_id, amount, method, provider, account_masked, card_id) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$ref, $passengerId, $clean['amount'], $clean['method'], $clean['provider'], $clean['account_masked'], $clean['card_id']]);
    return $ref;
}

/** A passenger's top-up by reference (or null), with seconds left to pay it. */
function topup_find(string $ref, int $passengerId): ?array
{
    topup_expire_stale($passengerId);
    $s = db()->prepare('SELECT t.*, GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), t.created_at + INTERVAL ' . TOPUP_EXPIRE_MINUTES . ' MINUTE)) AS seconds_left
                        FROM wallet_topups t WHERE t.reference = ? AND t.passenger_id = ?');
    $s->execute([$ref, $passengerId]);
    return $s->fetch() ?: null;
}

/** The passenger's unfinished top-up, if any. */
function topup_pending(int $passengerId): ?array
{
    topup_expire_stale($passengerId);
    $s = db()->prepare("SELECT reference FROM wallet_topups WHERE passenger_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
    $s->execute([$passengerId]);
    $ref = $s->fetchColumn();
    return $ref ? topup_find($ref, $passengerId) : null;
}

/** What the one-time code is called for this payment method. */
function topup_code_name(array $t): string
{
    return ['fpx' => 'TAC', 'ewallet' => 'verification code', 'card' => 'OTP'][$t['method']];
}

/** Send (simulate) a new one-time code; it is kept in the session only. */
function topup_issue_code(array $t): array
{
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['topup_codes'][$t['reference']] = ['code' => $code, 'sent_at' => time()];
    return $_SESSION['topup_codes'][$t['reference']];
}

/** The current code for a pending top-up (sending the first one if needed). */
function topup_current_code(array $t): array
{
    return $_SESSION['topup_codes'][$t['reference']] ?? topup_issue_code($t);
}

/**
 * Confirm a pending top-up with the code from the SMS.
 * @return array [ok, message]
 */
function topup_confirm(string $ref, int $passengerId, string $code): array
{
    $pdo = db();
    topup_expire_stale($passengerId);
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT * FROM wallet_topups WHERE reference = ? AND passenger_id = ? FOR UPDATE');   // one confirm at a time
    $s->execute([$ref, $passengerId]);
    $t = $s->fetch();
    if (!$t || $t['status'] !== 'pending') {
        $pdo->rollBack();
        return [false, 'This payment can no longer be confirmed.'];
    }
    $name = topup_code_name($t);
    $sent = $_SESSION['topup_codes'][$ref]['code'] ?? null;
    if ($sent === null || !hash_equals($sent, $code)) {
        $tries = (int)$t['attempts'] + 1;
        $failed = $tries >= TOPUP_CODE_TRIES;
        $pdo->prepare('UPDATE wallet_topups SET attempts = ?, status = IF(?, \'failed\', status), completed_at = IF(?, NOW(), completed_at) WHERE id = ?')
            ->execute([$tries, (int)$failed, (int)$failed, $t['id']]);
        $pdo->commit();
        if ($failed) {
            unset($_SESSION['topup_codes'][$ref]);
            return [false, 'Too many incorrect ' . $name . 's. The payment was declined — you were not charged.'];
        }
        $left = TOPUP_CODE_TRIES - $tries;
        return [false, 'Incorrect ' . $name . '. ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' left.'];
    }

    $via = $t['method'] === 'fpx' ? $t['provider'] . ' (FPX)' : ($t['method'] === 'ewallet' ? $t['provider'] : $t['account_masked']);
    wallet_apply($passengerId, (float)$t['amount'], 'topup', 'Top-up via ' . $via . ' · Ref ' . $t['reference']);
    $txnId = (int)$pdo->lastInsertId();
    $pdo->prepare("UPDATE wallet_topups SET status = 'success', completed_at = NOW(), wallet_txn_id = ? WHERE id = ?")->execute([$txnId, $t['id']]);
    $pdo->commit();
    unset($_SESSION['topup_codes'][$ref]);
    return [true, money($t['amount']) . ' added to your CrabPay wallet.'];
}

/** The passenger leaves the payment page without paying. */
function topup_cancel(string $ref, int $passengerId): bool
{
    $s = db()->prepare("UPDATE wallet_topups SET status = 'cancelled', completed_at = NOW() WHERE reference = ? AND passenger_id = ? AND status = 'pending'");
    $s->execute([$ref, $passengerId]);
    unset($_SESSION['topup_codes'][$ref]);
    return $s->rowCount() > 0;
}
