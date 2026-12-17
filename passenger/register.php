<?php
/**
 * Passenger sign-up. New passengers appear in the admin's Passengers list straight away.
 */
require __DIR__ . '/../includes/passenger_auth.php';
require __DIR__ . '/../includes/ui.php';
require __DIR__ . '/../includes/recovery_code.php';

if (current_passenger()) {
    redirect('passenger/index.php');
}

$fields = ['name', 'ic_no', 'email', 'phone', 'state'];
$v = array_fill_keys($fields, '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$clean, $errors] = validate_passenger_input($_POST, $fields);
    $v = array_merge($v, $clean);

    $pwError = validate_new_password((string)($_POST['password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
    if ($pwError) $errors['password'] = $pwError;
    if (empty($_POST['agree'])) $errors['agree'] = 'Please accept the terms to continue.';

    if (!$errors) {
        try {
            // The date of birth comes from the IC number
            db()->prepare('INSERT INTO passengers (name, ic_no, date_of_birth, email, phone, state, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$clean['name'], $clean['ic_no'], ic_birth_date($clean['ic_no']), $clean['email'], $clean['phone'], $clean['state'], password_hash($_POST['password'], PASSWORD_DEFAULT)]);
            $newId = (int)db()->lastInsertId();
            login_passenger($clean['email'], $_POST['password']);
            recovery_code_show('passenger', $newId, 'passenger/index.php', 'Welcome to Crab, ' . strtok($clean['name'], ' ') . '! Add your Home and Work places to book faster.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'uq_passengers_ic')) $errors['ic_no'] = 'This IC number is already registered to another account.';
            elseif ($e->getCode() === '23000') $errors['email'] = 'This email was just registered. Try signing in instead.';
            else throw $e;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <?= theme_head() ?>
</head>
<body class="login-page">
    <div class="login-art" aria-hidden="true">
        <div class="login-art-inner">
            <?= crab_logo(56) ?>
            <h2>Your rides, your way.</h2>
            <ol class="art-steps">
                <li>Save your Home and Work addresses</li>
                <li>See your driver's photo, car and plate</li>
                <li>Rate every trip to keep Crab safe</li>
            </ol>
        </div>
    </div>

    <main class="login-panel">
        <?= theme_toggle('floating') ?>
        <form class="login-card" method="post" novalidate>
            <a class="back-home" href="<?= e(url('index.php')) ?>">&larr; Back to home</a>
            <div class="login-brand">
                <?= crab_logo(36) ?>
                <span class="brand-name"><?= e(strtolower(APP_NAME)) ?></span>
            </div>
            <h1>Create your account</h1>
            <p class="muted">Already have one? <a class="link" href="<?= e(url('passenger/login.php')) ?>">Sign in</a></p>

            <?php if ($errors): ?>
                <div class="flash flash-error" role="alert">Please fix the highlighted fields below.</div>
            <?php endif; ?>
            <?= csrf_field() ?>

            <?= form_field('name', 'Full name', $v['name'], $errors, ['required' => true, 'autocomplete' => 'name', 'help' => 'As shown on your IC']) ?>
            <?= form_field('ic_no', 'IC number (MyKad)', $v['ic_no'], $errors, ['required' => true, 'placeholder' => '900101-12-5678', 'help' => 'To confirm who you are. Drivers never see it.', 'attrs' => 'inputmode="numeric" maxlength="14"']) ?>
            <?= form_field('email', 'Email', $v['email'], $errors, ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
            <?= form_field('phone', 'Mobile number', $v['phone'], $errors, ['type' => 'tel', 'required' => true, 'placeholder' => '012-3456789', 'autocomplete' => 'tel', 'help' => 'Your driver will call this number if they can\'t find you.']) ?>
            <?= form_field('state', 'State', $v['state'], $errors, ['type' => 'select', 'required' => true, 'options' => ['' => 'Choose your state…'] + state_options(), 'autocomplete' => 'address-level1', 'help' => 'Where you live. You can book rides anywhere in Malaysia.']) ?>
            <?= form_field('password', 'Password', '', $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 8 characters, letters and numbers']) ?>
            <?= form_field('password_confirm', 'Confirm password', '', $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>

            <label class="check<?= isset($errors['agree']) ? ' has-error' : '' ?>">
                <input type="checkbox" name="agree" value="1"<?= !empty($_POST['agree']) ? ' checked' : '' ?>>
                <span>I agree to Crab's <a class="link" href="<?= e(url('terms.php')) ?>" target="_blank" rel="noopener">terms of use</a> and <a class="link" href="<?= e(url('terms.php#privacy')) ?>" target="_blank" rel="noopener">privacy policy</a>.</span>
            </label>
            <?php if (isset($errors['agree'])): ?><small class="field-error"><?= e($errors['agree']) ?></small><?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>
    </main>
<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
</body>
</html>
