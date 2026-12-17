<?php
/**
 * Recovery code — the first way back in when a passenger or driver forgets their password
 * (forgot-password.php). It needs no email or SMS service.
 *
 *  - Each account has one 12-character code, e.g. "K7QM-4XWP-9RTD". It is shown once: at sign-up,
 *    when a new one is made in Settings > Password, and after a password reset.
 *  - Only a hash is stored (recovery_code_hash), so nobody can look the code up later, not even an admin.
 *  - A code works once. Resetting the password always replaces it with a new one.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

const RECOVERY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no I, O, 0 or 1: easy to misread
const RECOVERY_LENGTH = 12;
const RECOVERY_TABLES = ['passenger' => 'passengers', 'driver' => 'drivers'];

/** A new random code, formatted for reading: "K7QM-4XWP-9RTD". */
function recovery_code_generate(): string
{
    $s = '';
    for ($i = 0; $i < RECOVERY_LENGTH; $i++) $s .= RECOVERY_ALPHABET[random_int(0, strlen(RECOVERY_ALPHABET) - 1)];
    return implode('-', str_split($s, 4));
}

/** What someone typed → "K7QM4XWP9RTD" (capitals, no dashes or spaces). Null if it can't be a code. */
function recovery_code_normalize(string $raw): ?string
{
    $s = strtoupper(preg_replace('/[\s\-]+/', '', $raw));
    return strlen($s) === RECOVERY_LENGTH && strspn($s, RECOVERY_ALPHABET) === RECOVERY_LENGTH ? $s : null;
}

function recovery_code_hash(string $code): string
{
    return password_hash((string)recovery_code_normalize($code), PASSWORD_DEFAULT);
}

/** Give an account a new code (the old one stops working). Returns it, to be shown once. */
function recovery_code_issue(string $role, int $id): string
{
    $code = recovery_code_generate();
    $table = RECOVERY_TABLES[$role];   // whitelisted
    db()->prepare("UPDATE $table SET recovery_code_hash = ?, recovery_code_at = NOW() WHERE id = ?")
        ->execute([recovery_code_hash($code), $id]);
    return $code;
}

/** The account this email and code belong to: ['role', 'id'], or null. */
function recovery_code_find(string $email, string $code): ?array
{
    $code = (string)recovery_code_normalize($code);
    $found = null;
    foreach (RECOVERY_TABLES as $role => $table) {
        $s = db()->prepare("SELECT id, recovery_code_hash FROM $table WHERE email = ?");
        $s->execute([strtolower(trim($email))]);
        $row = $s->fetch();
        // Always check a hash, so the reply takes as long whether or not the email is registered
        $ok = password_verify($code, $row['recovery_code_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        if ($ok && $code !== '' && $row && $row['recovery_code_hash']) $found = ['role' => $role, 'id' => (int)$row['id']];
    }
    return $found;
}

/** The code with its Copy button (assets/js/admin.js handles data-copy). */
function recovery_code_box(string $code): string
{
    return '<div class="recovery-box"><code>' . e($code) . '</code>'
        . '<button type="button" class="btn btn-ghost btn-sm" data-copy="' . e($code) . '">Copy</button></div>'
        . '<ul class="recovery-tips"><li>Write it down, or take a screenshot. <strong>Crab won\'t show it again.</strong></li>'
        . '<li>It works once. After you use it, you get a new one.</li>'
        . '<li>Keep it private: anyone with this code and your email can change your password.</li></ul>';
}

/* ---------- Showing a new code once: {passenger,driver}/recovery-code.php ---------- */

/** Make a new code and open the page that shows it. $next and $message are used after "I've saved it". */
function recovery_code_show(string $role, int $id, string $next, string $message): never
{
    $_SESSION['recovery_show'] = ['id' => $id, 'code' => recovery_code_issue($role, $id), 'next' => $next, 'message' => $message];
    redirect("$role/recovery-code.php");
}

/** Run the recovery-code page for the signed-in account. Returns the code to show. */
function recovery_code_page(string $role, int $id): string
{
    $show = $_SESSION['recovery_show'] ?? null;
    if (!$show || $show['id'] !== $id) {
        unset($_SESSION['recovery_show']);
        redirect("$role/password.php");
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        unset($_SESSION['recovery_show']);
        flash('success', $show['message']);
        redirect($show['next']);
    }
    return $show['code'];
}

/** The card on recovery-code.php. */
function recovery_code_page_card(string $code): string
{
    return '<section class="grid-main"><form class="card narrow" method="post">' . csrf_field()
        . '<header class="card-head"><div><h2>Save your recovery code</h2>'
        . '<p class="muted">If you forget your password, this code gets you back in.</p></div>' . icon('lock') . '</header>'
        . recovery_code_box($code)
        . '<div class="form-actions"><button class="btn btn-primary">I\'ve saved it</button></div></form></section>';
}

/** Settings > Password: make a new code (needs the current password). Returns an error, or doesn't return. */
function recovery_code_settings_post(string $role, array $account): ?string
{
    $s = db()->prepare('SELECT password_hash FROM ' . RECOVERY_TABLES[$role] . ' WHERE id = ?');
    $s->execute([$account['id']]);
    if (!password_verify((string)($_POST['recovery_password'] ?? ''), (string)$s->fetchColumn())) return 'That isn\'t your current password.';
    recovery_code_show($role, (int)$account['id'], "$role/password.php", 'Your new recovery code is ready to use.');
}

/** Settings > Password: the recovery code card. */
function recovery_code_settings_card(array $account, array $errors): string
{
    $at = $account['recovery_code_at'] ?? null;
    return '<form class="card narrow" method="post" novalidate>' . csrf_field() . '<input type="hidden" name="form" value="recovery">'
        . '<header class="card-head"><div><h2>Recovery code</h2><p class="muted">Gets you back in if you forget your password.</p></div></header>'
        . '<p class="small recovery-status">' . ($at
            ? 'You have a code, made on <strong>' . e(fmt_datetime($at, 'd M Y, g:i A')) . '</strong>. Lost it? Make a new one and the old one stops working.'
            : '<strong>You don\'t have a code yet.</strong> Make one now, in case you ever forget your password.') . '</p>'
        . '<div class="form-grid one">' . form_field('recovery_password', 'Current password', '', $errors, ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) . '</div>'
        . '<div class="form-actions"><button class="btn btn-primary">' . ($at ? 'Make a new code' : 'Get my code') . '</button></div></form>';
}
