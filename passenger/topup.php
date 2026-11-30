<?php
/**
 * Passenger → secure payment page for a CrabPay wallet top-up (SIMULATED payment gateway).
 * Reached from Wallet → "Proceed to payment"; works like being sent to your bank / e-wallet:
 *
 *   GET  ?ref=…            pending: review the payment, then enter the 6-digit TAC / code / OTP
 *                          from the (simulated) SMS. Otherwise: the result (paid, declined, cancelled, expired).
 *   POST action=confirm    check the code → money added, or "x attempts left", or declined
 *   POST action=resend     a new code (at most every TOPUP_RESEND_SECONDS)
 *   POST action=cancel     leave without paying
 *
 * No real money moves and nothing is sent to a real bank. See includes/topups.php.
 */
require __DIR__ . '/../includes/passenger_auth.php';
require __DIR__ . '/../includes/ui.php';
require __DIR__ . '/../includes/topups.php';
$p = require_passenger();
$pid = (int)$p['id'];

$ref = (string)($_GET['ref'] ?? '');
$t = preg_match('/^CTU[0-9A-Z]{12}$/', $ref) ? topup_find($ref, $pid) : null;
if (!$t) {
    flash('error', 'That payment was not found.');
    redirect('passenger/wallet.php');
}
$self = 'passenger/topup.php?ref=' . $ref;
$codeName = topup_code_name($t);
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $t['status'] === 'pending') {
    verify_csrf();
    switch ($_POST['action'] ?? '') {
        case 'confirm':
            $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
            if (strlen($code) !== 6) {
                $error = 'Enter the 6-digit ' . $codeName . '.';
                break;
            }
            [$ok, $msg] = topup_confirm($ref, $pid, $code);
            if ($ok) {
                flash('success', $msg . ' (Ref ' . $ref . ')');   // shown when they're back in the wallet
                redirect($self);
            }
            $error = $msg;
            break;
        case 'resend':
            $sent = topup_current_code($t);
            $wait = TOPUP_RESEND_SECONDS - (time() - $sent['sent_at']);
            if ($wait > 0) {
                $error = 'You can request a new ' . $codeName . ' in ' . $wait . ' seconds.';
            } else {
                topup_issue_code($t);
                $notice = 'A new ' . $codeName . ' has been sent. The old one no longer works.';
            }
            break;
        case 'cancel':
            topup_cancel($ref, $pid);
            redirect($self);
    }
    $t = topup_find($ref, $pid);   // attempts / status may have changed
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    redirect($self);   // already finished: just show the result
}

$pending = $t['status'] === 'pending';
$sms = $pending ? topup_current_code($t) : null;
$amount = money($t['amount']);
$methodLabel = ['fpx' => 'Online banking (FPX)', 'ewallet' => 'E-wallet', 'card' => 'Card · 3-D Secure'][$t['method']];
$from = $t['method'] === 'card' ? $t['account_masked'] : $t['provider'] . ' · ' . $t['account_masked'];
$smsTo = $t['method'] === 'ewallet' ? $t['account_masked'] : mask_phone($p['phone'] ?? null);
$smsText = [
    'fpx'     => $t['provider'] . ': Your TAC for the FPX payment of ' . $amount . ' to CRAB (Ref ' . $ref . ') is %s. Valid for ' . TOPUP_EXPIRE_MINUTES . ' minutes. Never share your TAC with anyone.',
    'ewallet' => $t['provider'] . ': %s is your verification code to pay ' . $amount . ' to Crab. Do not share this code with anyone.',
    'card'    => $t['provider'] . ' 3-D Secure: Your OTP for ' . $amount . ' at CRAB is %s. Do not share it with anyone.',
][$t['method']];

// Neutral badge (initials + a colour picked from the name) — no real bank branding
$words = array_values(array_filter(preg_split('/\s+/', $t['provider']), fn($w) => preg_match('/^[A-Za-z]/', $w)));
$initials = strtoupper(count($words) > 1 ? $words[0][0] . $words[1][0] : substr($words[0] ?? 'C', 0, 2));
$badge = ['#2563EB', '#0F766E', '#7C3AED', '#B45309', '#0369A1', '#BE185D'][crc32($t['provider']) % 6];

$result = [
    'success'   => ['ok',  'check', 'Payment successful', $amount . ' has been added to your CrabPay wallet.'],
    'failed'    => ['bad', 'x',     'Payment declined', 'Too many incorrect ' . $codeName . 's were entered. You were not charged.'],
    'cancelled' => ['bad', 'x',     'Payment cancelled', 'You cancelled this payment. You were not charged.'],
    'expired'   => ['bad', 'clock', 'Payment session expired', 'The payment wasn\'t confirmed within ' . TOPUP_EXPIRE_MINUTES . ' minutes. You were not charged.'],
][$t['status']] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pending ? 'Confirm payment' : e($result[2]) ?> · Crab Secure Pay</title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <?= theme_head() ?>
</head>
<body class="gateway-page">
<div class="gw-topbar">
    <span class="gw-brand"><?= crab_logo(26) ?> <strong>Crab Secure Pay</strong></span>
    <span class="gw-secure"><?= icon('lock', 14) ?> Secure checkout</span>
    <span class="gw-demo">Simulated — no real money</span>
</div>

<main class="gw">
    <ol class="gw-steps" aria-label="Payment steps">
        <li class="is-done">Details</li>
        <li class="<?= $pending ? 'is-current' : 'is-done' ?>">Verify</li>
        <li class="<?= $pending ? '' : ($t['status'] === 'success' ? 'is-done' : 'is-bad') ?>"><?= $pending || $t['status'] === 'success' ? 'Done' : 'Not paid' ?></li>
    </ol>

    <article class="gw-card">
        <header class="gw-head">
            <span class="gw-badge" style="--badge: <?= $badge ?>"><?= e($initials) ?></span>
            <div class="gw-head-text"><strong><?= e($t['provider']) ?></strong><small><?= e($methodLabel) ?></small></div>
            <?php if ($pending): ?>
                <div class="gw-timer" data-gw-timer data-seconds="<?= (int)$t['seconds_left'] ?>">Expires in <strong><?= sprintf('%d:%02d', intdiv((int)$t['seconds_left'], 60), (int)$t['seconds_left'] % 60) ?></strong></div>
            <?php endif; ?>
        </header>

        <?php if (!$pending): ?>
            <div class="gw-result gw-result-<?= $result[0] ?>">
                <span class="gw-result-icon"><?= icon($result[1], 30) ?></span>
                <h1><?= e($result[2]) ?></h1>
                <p><?= e($result[3]) ?></p>
            </div>
        <?php endif; ?>

        <div class="gw-amount"><small><?= $pending ? 'Amount to pay' : ($t['status'] === 'success' ? 'Amount paid' : 'Amount') ?></small><strong><?= e($amount) ?></strong></div>
        <dl class="gw-details">
            <div><dt>Merchant</dt><dd>Crab · CrabPay wallet top-up</dd></div>
            <div><dt>Pay from</dt><dd><?= e($from) ?></dd></div>
            <div><dt>Reference</dt><dd class="mono"><?= e($t['reference']) ?></dd></div>
            <div><dt><?= $pending ? 'Date' : 'Completed' ?></dt><dd><?= e(fmt_datetime($pending ? $t['created_at'] : $t['completed_at'], 'j M Y, g:i:s A')) ?></dd></div>
            <?php if ($t['status'] === 'success'): ?>
                <div><dt>Wallet balance now</dt><dd><strong><?= e(money(wallet_balance($pid))) ?></strong></dd></div>
            <?php endif; ?>
        </dl>

        <?php if ($pending): ?>
            <form method="post" class="gw-verify" data-gw-form novalidate>
                <?= csrf_field() ?>
                <label class="field<?= $error ? ' has-error' : '' ?>">
                    <span>Enter the 6-digit <?= e($codeName) ?> sent to <?= e($smsTo) ?></span>
                    <input class="gw-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••" required autofocus data-gw-code>
                    <?php if ($error): ?><small class="field-error" role="alert"><?= e($error) ?></small><?php endif; ?>
                    <?php if ($notice): ?><small class="gw-notice" role="status"><?= e($notice) ?></small><?php endif; ?>
                    <?php if ($t['attempts'] > 0 && !$error): ?><small class="muted"><?= TOPUP_CODE_TRIES - (int)$t['attempts'] ?> attempt(s) left</small><?php endif; ?>
                </label>
                <button class="btn btn-primary btn-block btn-lg" name="action" value="confirm" data-gw-pay><?= icon('lock', 16) ?> Confirm payment · <?= e($amount) ?></button>
                <div class="gw-links">
                    <button class="link-btn" name="action" value="resend" formnovalidate data-gw-resend data-sent-at="<?= (int)$sms['sent_at'] ?>" data-cooldown="<?= TOPUP_RESEND_SECONDS ?>" data-now="<?= time() ?>">Resend <?= e($codeName) ?></button>
                    <button class="link-btn" name="action" value="cancel" formnovalidate data-confirm="Cancel this payment? You won't be charged.">Cancel payment</button>
                </div>
            </form>
            <p class="gw-fine">By confirming, you authorise <?= e($t['provider']) ?> to pay <?= e($amount) ?> to Crab. Never share your <?= e($codeName) ?> with anyone — Crab will never ask for it.</p>
        <?php else: ?>
            <div class="gw-done-actions">
                <?php if ($t['status'] === 'success'): ?>
                    <a class="btn btn-primary btn-block" href="<?= e(url('passenger/wallet.php')) ?>" data-gw-return>Back to Crab</a>
                    <p class="gw-fine" data-gw-return-note>Returning you to Crab in <span data-gw-countdown>8</span> s…</p>
                <?php else: ?>
                    <a class="btn btn-primary btn-block" href="<?= e(url('passenger/wallet.php')) ?>">Back to wallet — try again</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </article>
    <p class="gw-foot"><?= icon('alert', 13) ?> This is a simulated payment page for a school project. No bank, e-wallet or card is charged.</p>
</main>

<?php if ($pending): ?>
    <!-- The "SMS" with the one-time code, as it would appear on the passenger's phone -->
    <div class="gw-sms" data-gw-sms role="status" aria-live="polite">
        <div class="gw-sms-head"><span><?= icon('chat', 14) ?> Messages · now</span><button type="button" class="icon-btn" data-gw-sms-close aria-label="Dismiss message"><?= icon('x', 14) ?></button></div>
        <strong><?= e($t['method'] === 'card' ? $t['provider'] . ' 3-D Secure' : $t['provider']) ?></strong>
        <p><?= e(sprintf($smsText, $sms['code'])) ?></p>
        <small>Demo SMS · on a real phone this would arrive as a text message to <?= e($smsTo) ?></small>
    </div>
    <div class="gw-processing" data-gw-processing hidden>
        <div class="gw-processing-box"><span class="gw-spinner" aria-hidden="true"></span><strong>Processing your payment…</strong><small>Please don’t close or refresh this page.</small></div>
    </div>
<?php endif; ?>
<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
<script src="<?= e(asset('assets/js/topup.js')) ?>" defer></script>
</body>
</html>
