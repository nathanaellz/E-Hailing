<?php
/**
 * Forgot password — for passengers and drivers (see includes/password_reset.php).
 *  Step 1  email + mobile number on the account
 *  Step 2  6-digit code "sent by SMS" (shown on screen as a phone notification — a school-project simulation)
 *  Step 3  new password → back to sign in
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
    redirect('forgot-password.php' . (isset($_GET['email']) ? '?email=' . rawurlencode((string)$_GET['email']) : ''));
}

$st = $_SESSION['pw_reset'] ?? null;
$email = trim((string)($_POST['email'] ?? $_GET['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$errors = [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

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
                reset_set_password($st['role'], (int)$st['id'], (string)$_POST['password']);
                unset($_SESSION['pw_reset'], $_SESSION['login_tries']);
                flash('success', 'Your password has been changed. Sign in with your new password.');
                redirect('login.php');
            }
        }
    }
}

$st = $_SESSION['pw_reset'] ?? null;
$step = !$st ? 'details' : (isset($st['choose']) ? 'choose' : (!empty($st['verified']) ? 'password' : 'code'));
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
            <p>Confirm the email and mobile number on your account, enter the code we text you, and choose a new password.</p>
            <ul class="home-points">
                <li><?= icon('check', 18) ?> The code works for <?= RESET_CODE_MINUTES ?> minutes</li>
                <li><?= icon('check', 18) ?> Works for passenger and driver accounts</li>
                <li><?= icon('check', 18) ?> Crab will never ask you for the code</li>
            </ul>
        </div>
    </div>

    <main class="login-panel">
        <?= theme_toggle('floating') ?>
        <div class="login-card reset-card">
            <a class="back-home" href="<?= e(url('login.php')) ?>">&larr; Back to sign in</a>
            <div class="login-brand"><?= crab_logo(36) ?><span class="brand-name"><?= e(strtolower(APP_NAME)) ?></span></div>
            <ol class="reset-steps" aria-label="Progress">
                <?php foreach (['details' => 'Your details', 'code' => 'Code', 'password' => 'New password'] as $k => $label):
                    $order = ['details' => 0, 'choose' => 0, 'code' => 1, 'password' => 2];
                    $cls = $order[$k] < $order[$step] ? 'done' : ($order[$k] === $order[$step] ? 'now' : ''); ?>
                    <li class="<?= $cls ?>"<?= $cls === 'now' ? ' aria-current="step"' : '' ?>><span><?= $order[$k] + 1 ?></span><?= e($label) ?></li>
                <?php endforeach; ?>
            </ol>

            <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>

            <?php if ($step === 'details'): ?>
                <form method="post" class="reset-form" novalidate>
                    <h1>Forgot your password?</h1>
                    <p class="muted">Enter the email you sign in with and the mobile number on your account. We'll text you a code.</p>
                    <?= csrf_field() ?><input type="hidden" name="action" value="request">
                    <?= form_field('email', 'Email', $email, $errors, ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'attrs' => 'autofocus']) ?>
                    <?= form_field('phone', 'Mobile number', $phone, $errors, ['type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'placeholder' => '012-3456789']) ?>
                    <button type="submit" class="btn btn-primary btn-block">Text me a code</button>
                    <p class="small muted">Admin account? Ask the system administrator to reset it for you.</p>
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
                    <p class="login-alt"><a class="link" href="<?= e(url('forgot-password.php?restart=1')) ?>">Use different details</a></p>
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
                    <a class="link small" href="<?= e(url('forgot-password.php?restart=1')) ?>">Use different details</a>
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
