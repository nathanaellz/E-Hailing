<?php
/**
 * Forgot password — for passengers and drivers (see includes/password_reset.php).
 *  First choice: email + recovery code → new password.
 *  Lost the code? "Send SMS":
 *    Step 1  email + mobile number on the account
 *    Step 2  6-digit code "sent by SMS" (shown on screen as a phone notification — a school-project simulation)
 *    Step 3  new password
 *  Both end by showing the account's new recovery code, then go back to sign in.
 * Runs in the crab_site session (same as login.php), so the sign-in page can show the "password changed" message.
 */
session_name('crab_site');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/ui.php';
require __DIR__ . '/includes/password_reset.php';

if (isset($_GET['restart'])) {
    unset($_SESSION['pw_reset']);
    redirect('forgot-password.php' . (isset($_GET['sms']) ? '?sms=1' : ''));
}

$st = $_SESSION['pw_reset'] ?? null;
if (!empty($st['new_code']) && time() - $st['done_at'] > RESET_CODE_MINUTES * 60) {   // don't leave a code on screen for the next person
    unset($_SESSION['pw_reset']);
    $st = null;
}
$email = trim((string)($_POST['email'] ?? $_GET['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$recovery = trim((string)($_POST['recovery_code'] ?? ''));
$errors = [];
$error = '';
$sms = isset($_GET['sms']);   // which way in: recovery code first, SMS if they lost it

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['use_sms', 'request', 'choose', 'verify', 'resend'], true)) $sms = true;

    // Recovery code: right email + code goes straight to the new password
    if ($action === 'recovery') {
        $tries = array_filter($_SESSION['recovery_tries'] ?? [], fn($t) => $t > time() - RESET_REQUEST_WINDOW);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter the email you sign in with.';
        if ($recovery === '') $errors['recovery_code'] = 'Enter your recovery code, or choose Send SMS below.';
        elseif (recovery_code_normalize($recovery) === null) $errors['recovery_code'] = 'A recovery code has 12 letters and numbers, e.g. K7QM-4XWP-9RTD.';
        if (!$errors && count($tries) >= RESET_MAX_TRIES) {
            $error = 'Too many tries. Please wait 15 minutes, or choose Send SMS below.';
        } elseif (!$errors) {
            if ($account = recovery_code_find($email, $recovery)) {
                unset($_SESSION['recovery_tries']);
                $_SESSION['pw_reset'] = $account + ['via' => 'recovery', 'verified' => true, 'verified_at' => time()];
                redirect('forgot-password.php');
            }
            $tries[] = time();
            $_SESSION['recovery_tries'] = array_values($tries);
            $error = 'That email and recovery code don\'t match.';   // never says which one is wrong
        }
    }

    // Step 1: find the account
    if ($action === 'request') {
        $tries = array_filter($_SESSION['pw_reset_requests'] ?? [], fn($t) => $t > time() - RESET_REQUEST_WINDOW);
        $normal = normalize_phone($phone);
        if (count($tries) >= RESET_REQUEST_LIMIT) $error = 'Too many requests. Please wait 15 minutes and try again.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter the email you sign in with.';
        if ($normal === null) $errors['phone'] = 'Enter the mobile number on your account, e.g. 012-3456789.';
        if (!$error && !$errors) {
            $tries[] = time();
            $_SESSION['pw_reset_requests'] = array_values($tries);
            $accounts = reset_find_accounts($email, $normal);
            if (count($accounts) === 1) {
                reset_send_code($accounts[0]);
            } elseif (count($accounts) > 1) {
                $_SESSION['pw_reset'] = ['choose' => $accounts];
            } else {
                // No match: the page looks exactly the same, but no code ever arrives
                $_SESSION['pw_reset'] = ['decoy' => true, 'phone' => mask_phone($normal), 'expires' => time() + RESET_CODE_MINUTES * 60,
                                         'tries' => 0, 'sent_at' => time(), 'verified' => false];
            }
            redirect('forgot-password.php');
        }
    }

    // Same email + phone on a driver AND a passenger account: which one?
    if ($action === 'choose' && isset($st['choose'])) {
        foreach ($st['choose'] as $acc) {
            if ($acc['role'] === ($_POST['role'] ?? '')) { reset_send_code($acc); redirect('forgot-password.php'); }
        }
        redirect('forgot-password.php');
    }

    // Step 2: the code
    if ($action === 'verify' && $st && isset($st['expires']) && empty($st['verified'])) {
        $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
        if (time() > $st['expires']) {
            $error = 'This code has expired. Tap "Send a new code".';
        } else {
            $st['tries']++;
            $ok = empty($st['decoy']) && strlen($code) === 6 && password_verify($code, $st['hash']);
            if ($ok) {
                $st['verified'] = true;
                $st['verified_at'] = time();
                unset($st['sms'], $st['hash']);
                $_SESSION['pw_reset'] = $st;
                redirect('forgot-password.php');
            }
            if ($st['tries'] >= RESET_MAX_TRIES) {
                unset($_SESSION['pw_reset']);
                $st = null;
                $error = 'Too many wrong codes. Please start again.';
            } else {
                $_SESSION['pw_reset'] = $st;
                $left = RESET_MAX_TRIES - $st['tries'];
                $error = 'That code isn\'t right. ' . $left . ' ' . ($left === 1 ? 'try' : 'tries') . ' left.';
            }
        }
    }

    // Step 2: send a new code
    if ($action === 'resend' && $st && isset($st['expires']) && empty($st['verified'])) {
        if (time() - $st['sent_at'] >= RESET_RESEND_SECONDS) {
            if (!empty($st['decoy'])) {
                $st['sent_at'] = time(); $st['expires'] = time() + RESET_CODE_MINUTES * 60; $st['tries'] = 0;
                $_SESSION['pw_reset'] = $st;
            } else {
                reset_send_code(['role' => $st['role'], 'id' => $st['id'], 'phone' => $st['phone']]);
                $_SESSION['pw_reset']['phone'] = $st['phone'];   // already masked
            }
        }
        redirect('forgot-password.php');
    }

    // Step 3: the new password
    if ($action === 'password' && $st && !empty($st['verified'])) {
        if (time() - $st['verified_at'] > RESET_CODE_MINUTES * 60) {
            unset($_SESSION['pw_reset']);
            $st = null;
            $error = 'That took too long. Please start again.';
        } else {
            $pwError = validate_new_password((string)($_POST['password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
            if ($pwError) {
                $errors['password'] = $pwError;
            } else {
                $newCode = reset_set_password($st['role'], (int)$st['id'], (string)$_POST['password']);
                unset($_SESSION['login_tries']);
                $_SESSION['pw_reset'] = ['new_code' => $newCode, 'done_at' => time(), 'via' => $st['via'] ?? 'sms'];
                redirect('forgot-password.php');
            }
        }
    }

    // Done: they've saved the new recovery code
    if ($action === 'finish' && !empty($st['new_code'])) {
        unset($_SESSION['pw_reset']);
        flash('success', 'Your password has been changed. Sign in with your new password.');
        redirect('login.php');
    }
}

$st = $_SESSION['pw_reset'] ?? null;
$step = !$st ? ($sms ? 'details' : 'recovery') : (!empty($st['new_code']) ? 'done' : (isset($st['choose']) ? 'choose' : (!empty($st['verified']) ? 'password' : 'code')));
$steps = $step === 'recovery' || ($st['via'] ?? '') === 'recovery'
    ? ['recovery' => 'Recovery code', 'password' => 'New password']
    : ['details' => 'Your details', 'code' => 'SMS code', 'password' => 'New password'];
$now = $step === 'done' ? count($steps) : array_search($step === 'choose' ? 'details' : $step, array_keys($steps), true);
$wait = $step === 'code' ? max(0, RESET_RESEND_SECONDS - (time() - $st['sent_at'])) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot password · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <?= theme_head() ?>
</head>
<body class="login-page home-page">
    <div class="login-art">
        <div class="login-art-inner">
            <div class="home-brand"><?= crab_logo(48) ?><span>crab</span></div>
            <h2>Locked out? It happens.</h2>
            <p>Use the recovery code you saved when you joined, then choose a new password. Lost it? We can text you a code instead.</p>
            <ul class="home-points">
                <li><?= icon('check', 18) ?> Your recovery code works straight away</li>
                <li><?= icon('check', 18) ?> Works for passenger and driver accounts</li>
                <li><?= icon('check', 18) ?> Crab staff will never ask you for a code</li>
            </ul>
        </div>
    </div>

    <main class="login-panel">
        <?= theme_toggle('floating') ?>
        <div class="login-card reset-card">
            <a class="back-home" href="<?= e(url('login.php')) ?>">&larr; Back to sign in</a>
            <div class="login-brand"><?= crab_logo(36) ?><span class="brand-name"><?= e(strtolower(APP_NAME)) ?></span></div>
            <ol class="reset-steps" aria-label="Progress">
                <?php foreach (array_values($steps) as $i => $label): $cls = $i < $now ? 'done' : ($i === $now ? 'now' : ''); ?>
                    <li class="<?= $cls ?>"<?= $cls === 'now' ? ' aria-current="step"' : '' ?>><span><?= $i + 1 ?></span><?= e($label) ?></li>
                <?php endforeach; ?>
            </ol>

            <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>

            <?php if ($step === 'recovery'): ?>
                <form method="post" class="reset-form" novalidate>
                    <h1>Forgot your password?</h1>
                    <p class="muted">Enter your email and the recovery code you saved when you joined.</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="recovery">
                    <?= form_field('email', 'Email', $email, $errors, ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'attrs' => 'autofocus']) ?>
                    <?= form_field('recovery_code', 'Recovery code', $recovery, $errors, ['required' => true, 'autocomplete' => 'off', 'placeholder' => 'K7QM-4XWP-9RTD', 'attrs' => 'class="recovery-input" maxlength="20" autocapitalize="characters" spellcheck="false"']) ?>
                    <button type="submit" class="btn btn-primary btn-block">Continue</button>
                    <div class="recovery-alt">
                        <span><strong>Forgotten your recovery code?</strong><small class="muted">We'll text a code to your mobile number.</small></span>
                        <button type="submit" class="btn btn-ghost" name="action" value="use_sms" formnovalidate><?= icon('chat', 16) ?> Send SMS</button>
                    </div>
                    <p class="small muted">Admin account? Ask the system administrator to reset it for you.</p>
                </form>

            <?php elseif ($step === 'details'): ?>
                <form method="post" class="reset-form" novalidate action="<?= e(url('forgot-password.php')) ?>">
                    <h1>Get a code by SMS</h1>
                    <p class="muted">Enter the email you sign in with and the mobile number on your account. We'll text you a code.</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="request">
                    <?= form_field('email', 'Email', $email, $errors, ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'attrs' => 'autofocus']) ?>
                    <?= form_field('phone', 'Mobile number', $phone, $errors, ['type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'placeholder' => '012-3456789']) ?>
                    <button type="submit" class="btn btn-primary btn-block">Send SMS</button>
                    <p class="login-alt"><a class="link" href="<?= e(url('forgot-password.php?restart=1')) ?>">Use my recovery code instead</a></p>
                </form>

            <?php elseif ($step === 'choose'): ?>
                <form method="post" class="reset-form">
                    <h1>Which account?</h1>
                    <p class="muted">These details belong to more than one Crab account. Which password do you want to reset?</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="choose">
                    <div class="account-choices">
                        <?php foreach ($st['choose'] as $acc): $r = RESET_ROLES[$acc['role']]; ?>
                            <button class="account-choice" name="role" value="<?= e($acc['role']) ?>">
                                <span class="account-icon"><?= icon($acc['role'] === 'driver' ? 'rides' : 'user', 20) ?></span>
                                <span><strong><?= e($r['label']) ?></strong><small class="muted"><?= e($r['desc']) ?></small></span>
                                <?= icon('arrow', 16) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <p class="login-alt"><a class="link" href="<?= e(url('forgot-password.php?restart=1&sms=1')) ?>">Use different details</a></p>
                </form>

            <?php elseif ($step === 'code'): ?>
                <form method="post" class="reset-form" novalidate data-reset-code>
                    <h1>Enter the code</h1>
                    <p class="muted">If the details match an account, we've texted a 6-digit code to <strong><?= e($st['phone']) ?></strong>. It works for <?= RESET_CODE_MINUTES ?> minutes.</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="verify">
                    <label class="field"><span>6-digit code</span>
                        <input class="code-input" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required autofocus placeholder="••••••" data-code>
                    </label>
                    <button type="submit" class="btn btn-primary btn-block">Continue</button>
                </form>
                <form method="post" class="reset-resend">
                    <?= csrf_field() ?><input type="hidden" name="action" value="resend">
                    <span class="muted small">Didn't get it?</span>
                    <button type="submit" class="btn btn-ghost btn-sm" data-resend data-wait="<?= $wait ?>"<?= $wait ? ' disabled' : '' ?>>Send a new code<?= $wait ? ' (' . $wait . 's)' : '' ?></button>
                    <a class="link small" href="<?= e(url('forgot-password.php?restart=1&sms=1')) ?>">Use different details</a>
                </form>

            <?php elseif ($step === 'done'): ?>
                <form method="post" class="reset-form">
                    <h1>Password changed</h1>
                    <p class="muted">Here is your new recovery code. Your old one no longer works.</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="finish">
                    <?= recovery_code_box($st['new_code']) ?>
                    <button type="submit" class="btn btn-primary btn-block">I've saved it. Sign in</button>
                </form>

            <?php else: ?>
                <form method="post" class="reset-form" novalidate>
                    <h1>Choose a new password</h1>
                    <p class="muted">For your <strong><?= e(strtolower(RESET_ROLES[$st['role']]['label'])) ?></strong> account. Use at least 8 characters with letters and numbers.</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="password">
                    <?= form_field('password', 'New password', '', $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'attrs' => 'autofocus']) ?>
                    <?= form_field('password_confirm', 'Confirm new password', '', $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
                    <button type="submit" class="btn btn-primary btn-block">Change password</button>
                </form>
            <?php endif; ?>
        </div>
    </main>

<?php if ($step === 'code' && !empty($st['sms'])): ?>
    <!-- The "SMS" with the code, as it would appear on the person's phone (school-project simulation) -->
    <div class="gw-sms" data-gw-sms role="status" aria-live="polite">
        <div class="gw-sms-head"><span><?= icon('chat', 14) ?> Messages · now</span><button type="button" class="icon-btn" data-gw-sms-close aria-label="Dismiss message"><?= icon('x', 14) ?></button></div>
        <strong>CRAB</strong>
        <p>Crab: Your password reset code is <?= e($st['sms']) ?>. It expires in <?= RESET_CODE_MINUTES ?> minutes. Never share this code — Crab will never ask for it.</p>
        <small>Demo SMS · on a real phone this would arrive as a text message to <?= e($st['phone']) ?></small>
    </div>
<?php endif; ?>
<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
<script>
(function () {
    // Slide the "SMS" in after a moment, like a real notification
    var sms = document.querySelector('[data-gw-sms]');
    if (sms) {
        setTimeout(function () { sms.classList.add('is-shown'); }, 700);
        sms.querySelector('[data-gw-sms-close]').addEventListener('click', function () { sms.classList.remove('is-shown'); });
    }
    // Digits only; submit by itself once all six are in
    var code = document.querySelector('[data-code]');
    if (code) code.addEventListener('input', function () {
        code.value = code.value.replace(/\D/g, '').slice(0, 6);
        if (code.value.length === 6) code.form.requestSubmit ? code.form.requestSubmit() : code.form.submit();
    });
    // "Send a new code" unlocks after the wait
    var resend = document.querySelector('[data-resend]');
    if (resend) {
        var left = parseInt(resend.getAttribute('data-wait'), 10) || 0;
        var tick = function () {
            if (left <= 0) { resend.disabled = false; resend.textContent = 'Send a new code'; return; }
            resend.textContent = 'Send a new code (' + left + 's)';
            left--; setTimeout(tick, 1000);
        };
        tick();
    }
})();
</script>
</body>
</html>
