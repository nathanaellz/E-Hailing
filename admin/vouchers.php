<?php
/**
 * Admin → Vouchers: every promotional voucher with its availability period, uses and status.
 * Create / edit on admin/voucher_edit.php. Actions (posted here): pause / resume from the list;
 * end now and delete (only if never used) from the voucher's own page.
 * Rules and wording live in includes/vouchers.php.
 */
require __DIR__ . '/../includes/admin_auth.php';
require __DIR__ . '/../includes/admin_layout.php';
require __DIR__ . '/../includes/locations.php';
require __DIR__ . '/../includes/vouchers.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $v = voucher_find((int)($_POST['id'] ?? 0));
    $back = 'admin/vouchers.php' . safe_qs($_POST['qs'] ?? '');
    if (($_POST['from'] ?? '') === 'edit' && ($_POST['action'] ?? '') === 'end') $back = 'admin/voucher_edit.php?id=' . (int)($_POST['id'] ?? 0);
    if (!$v) {
        flash('error', 'That voucher was not found.');
        redirect($back);
    }
    switch ($_POST['action'] ?? '') {
        case 'toggle':
            $pdo->prepare('UPDATE vouchers SET is_active = 1 - is_active WHERE id = ?')->execute([$v['id']]);
            flash('success', $v['code'] . ($v['is_active'] ? ' paused — passengers can\'t use it until you resume it.' : ' resumed.'));
            break;
        case 'end':
            // Ends now (a scheduled voucher that never started ends too)
            $pdo->prepare('UPDATE vouchers SET starts_at = LEAST(starts_at, NOW()), ends_at = NOW() WHERE id = ? AND ends_at > NOW()')->execute([$v['id']]);
            flash('success', $v['code'] . ' has ended. Trips already booked with it keep their discount.');
            break;
        case 'delete':
            // Cancelled trips keep their own copy of the code, so only real uses block deleting
            $s = $pdo->prepare("SELECT COUNT(*) FROM rides WHERE voucher_id = ? AND status <> 'cancelled'");
            $s->execute([$v['id']]);
            if ($n = (int)$s->fetchColumn()) {
                flash('error', $v['code'] . ' was used on ' . $n . ' trip' . ($n === 1 ? '' : 's') . ', so it can\'t be deleted — end it instead.');
            } else {
                $pdo->prepare('DELETE FROM vouchers WHERE id = ?')->execute([$v['id']]);
                flash('success', $v['code'] . ' deleted.');
            }
            break;
    }
    redirect($back);
}

$tabs = ['all' => 'All'] + VOUCHER_STATUSES;
$tab = $_GET['status'] ?? 'all';
if (!isset($tabs[$tab])) $tab = 'all';
$q = trim((string)($_GET['q'] ?? ''));

$all = $pdo->query(voucher_select_sql() . ' ORDER BY v.ends_at DESC')->fetchAll();
$counts = ['all' => count($all)] + array_fill_keys(array_keys(VOUCHER_STATUSES), 0);
foreach ($all as &$v) { $v['status'] = voucher_status($v); $counts[$v['status']]++; }
unset($v);

$rows = array_filter($all, function ($v) use ($tab, $q) {
    if ($tab !== 'all' && $v['status'] !== $tab) return false;
    return $q === '' || stripos($v['code'], $q) !== false || stripos($v['title'], $q) !== false;
});
// Active first (ending soonest), then scheduled (starting soonest), then the rest (most recent first)
$order = ['active' => 0, 'scheduled' => 1, 'paused' => 2, 'used_up' => 3, 'expired' => 4];
usort($rows, function ($a, $b) use ($order) {
    $c = $order[$a['status']] <=> $order[$b['status']];
    if ($c) return $c;
    if ($a['status'] === 'active') return strcmp($a['ends_at'], $b['ends_at']);
    if ($a['status'] === 'scheduled') return strcmp($a['starts_at'], $b['starts_at']);
    return strcmp($b['ends_at'], $a['ends_at']);
});

$month = $pdo->query("SELECT COUNT(*) AS trips, COALESCE(SUM(CASE WHEN status = 'completed' THEN discount END), 0) AS given
                      FROM rides WHERE voucher_id IS NOT NULL AND status <> 'cancelled' AND requested_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetch();
$qs = query_with([]) === '?' ? '' : query_with([]);

admin_header('Vouchers', 'vouchers');
?>

<section class="kpis">
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Active now</span><span class="kpi-icon"><?= icon('tag') ?></span></div>
        <div class="kpi-value"><?= (int)$counts['active'] ?></div>
        <span class="delta"><?= (int)$counts['scheduled'] ?> scheduled to start later</span>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Trips with a voucher</span><span class="kpi-icon"><?= icon('rides') ?></span></div>
        <div class="kpi-value"><?= (int)$month['trips'] ?></div>
        <span class="delta">booked in <?= e(date('F Y')) ?></span>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Discounts given</span><span class="kpi-icon"><?= icon('money') ?></span></div>
        <div class="kpi-value"><?= e(money($month['given'])) ?></div>
        <span class="delta">on completed trips this month · paid by Crab</span>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Paused or ended</span><span class="kpi-icon"><?= icon('clock') ?></span></div>
        <div class="kpi-value"><?= (int)$counts['paused'] + (int)$counts['expired'] + (int)$counts['used_up'] ?></div>
        <span class="delta"><?= (int)$counts['paused'] ?> paused · <?= (int)$counts['expired'] ?> ended · <?= (int)$counts['used_up'] ?> fully used</span>
    </article>
</section>

<div class="toolbar">
    <nav class="tabs" aria-label="Filter by status">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= e(query_with(['status' => $key === 'all' ? null : $key])) ?>" class="tab<?= $tab === $key ? ' active' : '' ?>"><?= e($label) ?> <span class="tab-count"><?= (int)$counts[$key] ?></span></a>
        <?php endforeach; ?>
    </nav>
    <div class="filters">
        <form class="search" method="get">
            <?php if ($tab !== 'all'): ?><input type="hidden" name="status" value="<?= e($tab) ?>"><?php endif; ?>
            <?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search code or title…" aria-label="Search vouchers">
        </form>
        <a class="btn btn-primary" href="<?= e(url('admin/voucher_edit.php')) ?>"><?= icon('tag', 16) ?> New voucher</a>
    </div>
</div>

<article class="card flush">
    <div class="table-wrap">
        <table class="table vouchers-table">
            <thead><tr><th>Voucher</th><th>Discount</th><th>Availability</th><th class="num">Uses</th><th class="num">Given</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $v): $st = $v['status']; ?>
                <tr>
                    <td><a class="voucher-code" href="<?= e(url('admin/voucher_edit.php?id=' . $v['id'])) ?>"><?= e($v['code']) ?></a>
                        <small class="muted block"><?= e($v['title']) ?></small>
                        <?php if (!$v['is_public']): ?><small class="hidden-tag" title="Not listed in the app — passengers need the code">Hidden code</small><?php endif; ?></td>
                    <td><strong><?= e(voucher_label($v)) ?></strong><?php if ($c = voucher_conditions($v)): ?><small class="muted block"><?= e($c) ?></small><?php endif; ?></td>
                    <td class="voucher-when">
                        <span><?= e(fmt_datetime($v['starts_at'], 'j M Y, g:i A')) ?></span> → <span><?= e(fmt_datetime($v['ends_at'], 'j M Y, g:i A')) ?></span>
                        <small class="muted block"><?= e(voucher_duration($v['starts_at'], $v['ends_at'])) ?> ·
                            <?= $st === 'expired' ? 'ended ' . e(voucher_when((int)$v['ends_in'])) : ((int)$v['not_started'] ? 'starts ' . e(voucher_when((int)$v['starts_in'])) : 'ends ' . e(voucher_when((int)$v['ends_in']))) ?></small>
                    </td>
                    <td class="num"><?= (int)$v['uses'] ?> / <?= $v['usage_limit'] === null ? '∞' : (int)$v['usage_limit'] ?>
                        <small class="muted block"><?= (int)$v['per_passenger_limit'] ?> per passenger</small></td>
                    <td class="num"><?= e(money($v['discount_given'])) ?></td>
                    <td><?= voucher_badge($v) ?></td>
                    <td>
                        <form method="post" class="row-actions">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                            <input type="hidden" name="qs" value="<?= e($qs) ?>">
                            <a class="btn btn-sm btn-outline" href="<?= e(url('admin/voucher_edit.php?id=' . $v['id'])) ?>">Edit</a>
                            <?php if ($st !== 'expired'): ?>
                                <button class="btn btn-sm btn-ghost" name="action" value="toggle"><?= $v['is_active'] ? 'Pause' : 'Resume' ?></button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="empty"><?= $all ? 'No vouchers match these filters.' : 'No vouchers yet — create your first one.' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</article>

<?php admin_footer(); ?>
