<?php
/**
 * Admin → create or edit a promotional voucher (?id=… to edit).
 * The admin chooses the discount type (percentage or RM), the amount, the period it is available
 * (start and end, with quick 1 day / 1 week / 1 month buttons) and optional limits.
 * Rules: includes/vouchers.php. Live preview: assets/js/vouchers.js.
 */
require __DIR__ . '/../includes/admin_auth.php';
require __DIR__ . '/../includes/admin_layout.php';
require __DIR__ . '/../includes/locations.php';
require __DIR__ . '/../includes/vouchers.php';
$admin = require_admin();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$existing = $id ? voucher_find($id) : null;
if ($id && !$existing) {
    flash('error', 'That voucher was not found.');
    redirect('admin/vouchers.php');
}

$local = fn(?string $dt) => $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
$num = fn($n) => $n === null ? '' : rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
if ($existing) {
    $v = [
        'code' => $existing['code'], 'title' => $existing['title'], 'description' => (string)$existing['description'],
        'discount_type' => $existing['discount_type'], 'discount_value' => $num($existing['discount_value']),
        'max_discount' => $num($existing['max_discount']), 'min_fare' => (float)$existing['min_fare'] > 0 ? $num($existing['min_fare']) : '',
        'service_type' => (string)$existing['service_type'],
        'starts_at' => $local($existing['starts_at']), 'ends_at' => $local($existing['ends_at']),
        'usage_limit' => $existing['usage_limit'] === null ? '' : (string)$existing['usage_limit'],
        'per_passenger_limit' => (string)$existing['per_passenger_limit'],
        'is_public' => (int)$existing['is_public'], 'is_active' => (int)$existing['is_active'],
    ];
} else {
    $start = (new DateTime())->setTime((int)date('G'), (int)date('i'));
    $v = [
        'code' => '', 'title' => '', 'description' => '', 'discount_type' => 'percent', 'discount_value' => '10',
        'max_discount' => '5', 'min_fare' => '', 'service_type' => '',
        'starts_at' => $start->format('Y-m-d\TH:i'), 'ends_at' => (clone $start)->modify('+7 days')->format('Y-m-d\TH:i'),
        'usage_limit' => '', 'per_passenger_limit' => '1', 'is_public' => 1, 'is_active' => 1,
    ];
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$clean, $errors] = voucher_validate($_POST, $existing);
    $v = array_merge($v, array_map(fn($x) => is_string($x) ? trim($x) : $x, array_intersect_key($_POST, $v)));
    $v['is_public'] = !empty($_POST['is_public']) ? 1 : 0;
    $v['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
    if (!$errors) {
        $cols = ['code', 'title', 'description', 'discount_type', 'discount_value', 'max_discount', 'min_fare', 'service_type',
                 'starts_at', 'ends_at', 'usage_limit', 'per_passenger_limit', 'is_public', 'is_active'];
        $vals = array_map(fn($c) => $clean[$c], $cols);
        if ($existing) {
            $pdo->prepare('UPDATE vouchers SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?')->execute([...$vals, $existing['id']]);
            flash('success', $clean['code'] . ' saved.');
        } else {
            $pdo->prepare('INSERT INTO vouchers (' . implode(', ', $cols) . ', created_by) VALUES (' . str_repeat('?, ', count($cols)) . '?)')
                ->execute([...$vals, $admin['id']]);
            flash('success', $clean['code'] . ' created — available ' . fmt_datetime($clean['starts_at'], 'j M Y, g:i A') . ' to ' . fmt_datetime($clean['ends_at'], 'j M Y, g:i A') . '.');
        }
        redirect('admin/vouchers.php');
    }
}

$creator = null;
if ($existing && $existing['created_by']) {
    $s = $pdo->prepare('SELECT name FROM admins WHERE id = ?');
    $s->execute([$existing['created_by']]);
    $creator = $s->fetchColumn() ?: null;
}

admin_header($existing ? 'Edit voucher ' . $existing['code'] : 'New voucher', 'vouchers');
?>

<a class="back-link" href="<?= e(url('admin/vouchers.php')) ?>">← All vouchers</a>
<?php if ($errors): ?><div class="flash flash-error" role="alert">Please fix the highlighted fields below.</div><?php endif; ?>

<form method="post" novalidate class="grid-main voucher-form" data-voucher-form>
    <?= csrf_field() ?>
    <div class="stack">
        <article class="card">
            <header class="card-head"><div><h2>Voucher</h2><p class="muted">What passengers see and type</p></div></header>
            <div class="form-grid">
                <label class="field<?= isset($errors['code']) ? ' has-error' : '' ?>" for="f_code">
                    <span>Promo code</span>
                    <span class="code-row">
                        <input id="f_code" name="code" value="<?= e($v['code']) ?>" maxlength="20" placeholder="e.g. RAYA2027" autocomplete="off" spellcheck="false" required data-v="code">
                        <button type="button" class="btn btn-outline btn-sm" data-generate-code>Generate</button>
                    </span>
                    <?php if (isset($errors['code'])): ?><small class="field-error"><?= e($errors['code']) ?></small><?php else: ?><small class="field-help">4–20 letters and numbers. Passengers type it when booking.</small><?php endif; ?>
                </label>
                <?= form_field('title', 'Title', $v['title'], $errors, ['required' => true, 'placeholder' => 'e.g. RM 5 off your Raya rides', 'attrs' => 'maxlength="80" data-v="title"']) ?>
                <?= form_field('description', 'Description', $v['description'], $errors, ['type' => 'textarea', 'class' => 'span-2', 'placeholder' => 'Shown to admins and on the voucher. e.g. Celebrate Hari Raya with RM 5 off rides of RM 15 or more.', 'attrs' => 'maxlength="255"']) ?>
            </div>
        </article>

        <article class="card">
            <header class="card-head"><div><h2>Discount</h2><p class="muted">Percentage of the fare, or a fixed amount in RM</p></div></header>
            <div class="pay-options voucher-types<?= isset($errors['discount_type']) ? ' has-error' : '' ?>" role="radiogroup" aria-label="Discount type">
                <label class="pay-option">
                    <input type="radio" name="discount_type" value="percent"<?= $v['discount_type'] === 'percent' ? ' checked' : '' ?> data-v="type">
                    <span><span class="type-glyph">%</span> <strong>Percentage off</strong><small class="muted">e.g. 20% off the fare, with an optional maximum</small></span>
                </label>
                <label class="pay-option">
                    <input type="radio" name="discount_type" value="amount"<?= $v['discount_type'] === 'amount' ? ' checked' : '' ?> data-v="type">
                    <span><span class="type-glyph">RM</span> <strong>Fixed amount off</strong><small class="muted">e.g. RM 5 off the fare</small></span>
                </label>
            </div>
            <?php if (isset($errors['discount_type'])): ?><small class="field-error"><?= e($errors['discount_type']) ?></small><?php endif; ?>
            <div class="form-grid voucher-amounts">
                <label class="field<?= isset($errors['discount_value']) ? ' has-error' : '' ?>" for="f_discount_value">
                    <span>Discount</span>
                    <span class="affix" data-affix>
                        <span class="affix-pre" data-affix-pre>RM</span>
                        <input id="f_discount_value" type="number" name="discount_value" value="<?= e($v['discount_value']) ?>" min="0" step="0.01" inputmode="decimal" required data-v="value">
                        <span class="affix-post" data-affix-post>%</span>
                    </span>
                    <?php if (isset($errors['discount_value'])): ?><small class="field-error"><?= e($errors['discount_value']) ?></small><?php endif; ?>
                </label>
                <div data-percent-only>
                    <?= form_field('max_discount', 'Maximum discount (RM)', $v['max_discount'], $errors, ['type' => 'number', 'placeholder' => 'No maximum', 'attrs' => 'min="0" step="0.01" inputmode="decimal" data-v="max"', 'help' => 'Caps a percentage discount, e.g. 20% off up to RM 10.']) ?>
                </div>
                <?= form_field('min_fare', 'Minimum fare (RM)', $v['min_fare'], $errors, ['type' => 'number', 'placeholder' => 'Any fare', 'attrs' => 'min="0" step="0.01" inputmode="decimal" data-v="min"', 'help' => 'Only for trips costing at least this much.']) ?>
                <?= form_field('service_type', 'Ride type', $v['service_type'], $errors, ['type' => 'select', 'options' => ['' => 'All ride types'] + array_map(fn($f) => $f['label'] . ' only', FARES), 'attrs' => 'data-v="service"']) ?>
            </div>
        </article>

        <article class="card">
            <header class="card-head"><div><h2>Availability</h2><p class="muted">When passengers can use the voucher (Malaysia time)</p></div></header>
            <div class="form-grid">
                <label class="field<?= isset($errors['starts_at']) ? ' has-error' : '' ?>" for="f_starts_at">
                    <span>Starts</span>
                    <input id="f_starts_at" type="datetime-local" name="starts_at" value="<?= e($v['starts_at']) ?>" required data-v="start">
                    <?php if (isset($errors['starts_at'])): ?><small class="field-error"><?= e($errors['starts_at']) ?></small><?php else: ?><button type="button" class="link-btn small" data-start-now>Start now</button><?php endif; ?>
                </label>
                <label class="field<?= isset($errors['ends_at']) ? ' has-error' : '' ?>" for="f_ends_at">
                    <span>Ends</span>
                    <input id="f_ends_at" type="datetime-local" name="ends_at" value="<?= e($v['ends_at']) ?>" required data-v="end">
                    <?php if (isset($errors['ends_at'])): ?><small class="field-error"><?= e($errors['ends_at']) ?></small><?php endif; ?>
                </label>
            </div>
            <div class="duration-picker" role="group" aria-label="Quick duration">
                <span class="muted small">Run for</span>
                <?php foreach (['1 day' => 1, '3 days' => 3, '1 week' => 7, '2 weeks' => 14, '1 month' => 30, '3 months' => 90] as $label => $days): ?>
                    <button type="button" class="pp-chip" data-days="<?= $days ?>"><?= e($label) ?></button>
                <?php endforeach; ?>
            </div>
            <p class="duration-readout" data-duration aria-live="polite">
                <?php if ($v['starts_at'] && $v['ends_at'] && strtotime($v['ends_at']) > strtotime($v['starts_at'])): ?>
                    Available for <strong><?= e(voucher_duration($v['starts_at'], $v['ends_at'])) ?></strong>
                <?php endif; ?>
            </p>
        </article>

        <article class="card">
            <header class="card-head"><div><h2>Limits &amp; visibility</h2></div></header>
            <div class="form-grid">
                <?= form_field('usage_limit', 'Total uses', $v['usage_limit'], $errors, ['type' => 'number', 'placeholder' => 'Unlimited', 'attrs' => 'min="1" step="1" inputmode="numeric"', 'help' => 'Across all passengers. Cancelled trips don\'t count.']) ?>
                <?= form_field('per_passenger_limit', 'Uses per passenger', $v['per_passenger_limit'], $errors, ['type' => 'number', 'required' => true, 'attrs' => 'min="1" max="100" step="1" inputmode="numeric"']) ?>
                <label class="check span-2"><input type="checkbox" name="is_public" value="1"<?= $v['is_public'] ? ' checked' : '' ?>>
                    <span><strong>Show in “Offers for you”</strong><small class="muted block">Listed on the booking page. Untick for a hidden code you share yourself (e.g. on social media).</small></span></label>
                <label class="check span-2"><input type="checkbox" name="is_active" value="1"<?= $v['is_active'] ? ' checked' : '' ?>>
                    <span><strong>Active</strong><small class="muted block">Untick to pause the voucher without changing its dates.</small></span></label>
            </div>
        </article>
    </div>

    <div class="stack">
        <article class="card">
            <header class="card-head"><div><h2>Preview</h2><p class="muted">How passengers see it when booking</p></div></header>
            <div class="voucher-ticket">
                <span class="voucher-ticket-icon"><?= icon('tag', 20) ?></span>
                <div>
                    <strong data-p="label"><?= $existing ? e(voucher_label($existing)) : '' ?></strong>
                    <small data-p="title"><?= e($v['title']) ?></small>
                    <small class="muted"><span class="mono" data-p="code"><?= e($v['code']) ?></span><span data-p="conditions"></span></small>
                </div>
            </div>
            <dl class="summary-list voucher-example">
                <div><dt>Example trip fare</dt><dd><input type="number" class="example-fare" value="20" min="1" step="0.5" aria-label="Example fare in RM" data-example> RM</dd></div>
                <div><dt>Discount</dt><dd class="promo-minus" data-p="discount">—</dd></div>
                <div class="total"><dt>Passenger pays</dt><dd data-p="pays">—</dd></div>
            </dl>
            <p class="small muted" data-p="note"></p>
            <p class="small muted">The discount is paid by Crab — the driver's earnings aren't reduced by it.</p>
        </article>

        <?php if ($existing): ?>
            <article class="card">
                <header class="card-head"><div><h2>Usage</h2></div><?= voucher_badge($existing) ?></header>
                <dl class="facts one-col">
                    <div><dt>Used</dt><dd><?= (int)$existing['uses'] ?> time<?= (int)$existing['uses'] === 1 ? '' : 's' ?><?= $existing['usage_limit'] !== null ? ' of ' . (int)$existing['usage_limit'] : '' ?></dd></div>
                    <div><dt>Discounts given</dt><dd><?= e(money($existing['discount_given'])) ?> <small class="muted">on completed trips</small></dd></div>
                    <div><dt>Created</dt><dd><?= e(fmt_datetime($existing['created_at'], 'j M Y, g:i A')) ?><?= $creator ? ' by ' . e($creator) : '' ?></dd></div>
                </dl>
                <?php if ((int)$existing['uses'] > 0): ?><p class="small muted">Changes apply to new bookings only — trips already booked keep the discount they got.</p><?php endif; ?>
            </article>
        <?php endif; ?>

        <?php if ($existing && (voucher_status($existing) !== 'expired' || (int)$existing['uses'] === 0)): ?>
            <article class="card">
                <header class="card-head"><div><h2>Manage</h2></div></header>
                <div class="form-actions">
                    <?php if (voucher_status($existing) !== 'expired'): ?>
                        <button class="btn btn-outline" form="voucher-manage" name="action" value="end" data-confirm="End <?= e($existing['code']) ?> now? Passengers won't be able to use it any more.">End now</button>
                    <?php endif; ?>
                    <?php if ((int)$existing['uses'] === 0): ?>
                        <button class="btn btn-ghost danger-text" form="voucher-manage" name="action" value="delete" data-confirm="Delete <?= e($existing['code']) ?>? This can't be undone.">Delete voucher</button>
                    <?php endif; ?>
                </div>
                <p class="small muted">Ending keeps the voucher in the list (and on receipts). Only vouchers that were never used can be deleted.</p>
            </article>
        <?php endif; ?>

        <article class="card">
            <div class="form-actions">
                <button class="btn btn-primary" type="submit"><?= $existing ? 'Save changes' : 'Create voucher' ?></button>
                <a class="btn btn-ghost" href="<?= e(url('admin/vouchers.php')) ?>">Cancel</a>
            </div>
        </article>
    </div>
</form>
<?php if ($existing): ?>
    <?php /* End now / Delete (buttons above use form="voucher-manage", so they don't submit the edit form) */ ?>
    <form id="voucher-manage" method="post" action="<?= e(url('admin/vouchers.php')) ?>" hidden>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$existing['id'] ?>"><input type="hidden" name="from" value="edit">
    </form>
<?php endif; ?>
<script src="<?= e(asset('assets/js/vouchers.js')) ?>" defer></script>

<?php admin_footer(); ?>
