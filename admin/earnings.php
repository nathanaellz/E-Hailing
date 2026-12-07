<?php
/**
 * Admin → Earnings: what Crab makes from its commission on drivers' fares.
 *  - Commission earned, promo discounts Crab paid, and Crab's net, for a period (vs the one before).
 *  - Commission per day / month, and per driver.
 *  - The commission rate (applies to trips completed from now on; past trips keep their rate).
 */
require __DIR__ . '/../includes/admin_auth.php';
require __DIR__ . '/../includes/admin_layout.php';
require __DIR__ . '/../includes/charts.php';
require_once __DIR__ . '/../includes/commission.php';
$admin = require_admin();
$pdo = db();

/* ---------- Change the rate ---------- */
$rateError = '';
$rateInput = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'rate') {
    verify_csrf();
    $rateInput = (string)($_POST['rate'] ?? '');
    $old = commission_rate();
    $rateError = commission_set_rate($rateInput, (int)$admin['id']) ?? '';
    if (!$rateError) {
        $new = (float)app_setting('commission_rate');
        flash('success', $new == $old ? 'The commission stays at ' . format_rate($new) . '.'
            : 'Commission changed from ' . format_rate($old) . ' to ' . format_rate($new) . '. It applies to trips completed from now on.');
        redirect('admin/earnings.php' . (isset($_GET['period']) ? '?period=' . rawurlencode((string)$_GET['period']) : ''));
    }
}
$rate = commission_rate();
$s = $pdo->query("SELECT s.updated_at, a.name FROM app_settings s LEFT JOIN admins a ON a.id = s.updated_by WHERE s.name = 'commission_rate'");
$rateInfo = $s->fetch() ?: null;

/* ---------- Period ---------- */
$periods = [
    '7d'  => ['label' => '7 days',    'days' => 7,  'unit' => 'day'],
    '30d' => ['label' => '30 days',   'days' => 30, 'unit' => 'day'],
    '12m' => ['label' => '12 months', 'days' => 0,  'unit' => 'month'],
];
$period = $_GET['period'] ?? '30d';
if (!isset($periods[$period])) $period = '30d';
$P = $periods[$period];
if ($P['unit'] === 'day') {
    $start     = date('Y-m-d', strtotime('-' . ($P['days'] - 1) . ' days'));
    $prevStart = date('Y-m-d', strtotime($start . ' -' . $P['days'] . ' days'));
    $prevLabel = 'previous ' . $P['label'];
} else {
    $start     = date('Y-m-01', strtotime('-11 months'));
    $prevStart = date('Y-m-01', strtotime($start . ' -12 months'));
    $prevLabel = 'previous 12 months';
}
$end = date('Y-m-d', strtotime('+1 day'));

/* ---------- Totals ---------- */
$sum = $pdo->prepare("
    SELECT COUNT(*) AS trips, COALESCE(SUM(fare), 0) AS fares, COALESCE(SUM(commission), 0) AS commission,
           COALESCE(SUM(discount), 0) AS discounts, COALESCE(SUM(fare - COALESCE(commission, 0)), 0) AS drivers
    FROM rides WHERE status = 'completed' AND completed_at >= ? AND completed_at < ?");
$sum->execute([$start, $end]);
$now = $sum->fetch();
$sum->execute([$prevStart, $start]);
$prev = $sum->fetch();
$net = (float)$now['commission'] - (float)$now['discounts'];
$netPrev = (float)$prev['commission'] - (float)$prev['discounts'];
$allTime = $pdo->query("SELECT COALESCE(SUM(commission), 0) - COALESCE(SUM(discount), 0) FROM rides WHERE status = 'completed'")->fetchColumn();

function change_chip(float $now, float $before, string $label): string
{
    if ($before == 0) return $now != 0 ? '<span class="delta up">New this period</span>' : '<span class="delta">No earlier data</span>';
    $pct = ($now - $before) / abs($before) * 100;
    return '<span class="delta ' . ($pct >= 0 ? 'up' : 'down') . '">' . ($pct >= 0 ? '▲' : '▼') . ' ' . abs(round($pct)) . '% <span class="muted">vs ' . e($label) . '</span></span>';
}

/* ---------- Commission per day / month ---------- */
$fmtKey = $P['unit'] === 'day' ? '%Y-%m-%d' : '%Y-%m';
$s = $pdo->prepare("SELECT DATE_FORMAT(completed_at, '$fmtKey') AS k, SUM(commission) AS c, COUNT(*) AS trips
                    FROM rides WHERE status = 'completed' AND completed_at >= ? GROUP BY k");
$s->execute([$start]);
$byKey = array_column($s->fetchAll(), null, 'k');
$series = [];
$steps = $P['unit'] === 'day' ? $P['days'] : 12;
for ($i = $steps - 1; $i >= 0; $i--) {
    $ts = $P['unit'] === 'day' ? strtotime("-$i day") : strtotime(date('Y-m-01') . " -$i month");
    $k = date($P['unit'] === 'day' ? 'Y-m-d' : 'Y-m', $ts);
    $t = (int)($byKey[$k]['trips'] ?? 0);
    $series[] = ['label' => $P['unit'] === 'day' ? ($i === 0 ? 'Today' : date('j M', $ts)) : date('M', $ts),
                 'full'  => date($P['unit'] === 'day' ? 'l, j M' : 'F Y', $ts) . " · $t trip" . ($t === 1 ? '' : 's'),
                 'value' => (float)($byKey[$k]['c'] ?? 0)];
}

/* ---------- Per driver ---------- */
$s = $pdo->prepare("
    SELECT d.id, d.name, d.profile_photo, d.plate_no, COUNT(r.id) AS trips, SUM(r.fare) AS fares,
           COALESCE(SUM(r.commission), 0) AS commission, SUM(r.fare - COALESCE(r.commission, 0)) AS earned
    FROM rides r JOIN drivers d ON d.id = r.driver_id
    WHERE r.status = 'completed' AND r.completed_at >= ? AND r.completed_at < ?
    GROUP BY d.id ORDER BY commission DESC LIMIT 20");
$s->execute([$start, $end]);
$byDriver = $s->fetchAll();

admin_header('Earnings', 'earnings');
?>

<div class="toolbar">
    <nav class="tabs" aria-label="Period">
        <?php foreach ($periods as $key => $p): ?>
            <a href="<?= e(query_with(['period' => $key === '30d' ? null : $key])) ?>" class="tab<?= $period === $key ? ' active' : '' ?>"><?= e($p['label']) ?></a>
        <?php endforeach; ?>
    </nav>
    <span class="muted small"><?= e(date('j M Y', strtotime($start))) ?> – today</span>
</div>

<section class="kpis">
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Commission earned</span><span class="kpi-icon"><?= icon('money') ?></span></div>
        <div class="kpi-value"><?= e(money($now['commission'])) ?></div>
        <?= change_chip((float)$now['commission'], (float)$prev['commission'], $prevLabel) ?>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Promo discounts paid</span><span class="kpi-icon"><?= icon('tag') ?></span></div>
        <div class="kpi-value"><?= e(money($now['discounts'])) ?></div>
        <span class="delta">Vouchers Crab covered for passengers</span>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Crab's net</span><span class="kpi-icon"><?= icon('flag') ?></span></div>
        <div class="kpi-value<?= $net < 0 ? ' negative' : '' ?>"><?= e(($net < 0 ? '− ' : '') . money(abs($net))) ?></div>
        <?= change_chip($net, $netPrev, $prevLabel) ?>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Trip fares</span><span class="kpi-icon"><?= icon('rides') ?></span></div>
        <div class="kpi-value"><?= e(money($now['fares'])) ?></div>
        <span class="delta"><?= (int)$now['trips'] ?> trips · drivers earned <?= e(money($now['drivers'])) ?></span>
    </article>
</section>

<section class="grid-main">
    <article class="card chart-card">
        <header class="card-head">
            <div>
                <h2>Commission per <?= $P['unit'] ?></h2>
                <p class="muted"><?= e(money($now['commission'])) ?> from <?= (int)$now['trips'] ?> completed trips in the last <?= e($P['label']) ?> · <?= e(money($allTime)) ?> net all time</p>
            </div>
        </header>
        <?php if ((float)$now['commission'] > 0): ?>
            <div class="chart-wrap"><?= bar_chart($series, fn($v) => money($v), 'Commission per ' . $P['unit'] . ', last ' . $P['label'], fn($v) => number_format($v)) ?></div>
            <div class="tooltip" role="tooltip" hidden></div>
        <?php else: ?>
            <div class="empty-state tall">
                <span class="empty-icon"><?= icon('money', 22) ?></span>
                <strong>No commission in the last <?= e($P['label']) ?></strong>
                <p class="muted">Crab earns its commission when drivers complete trips.</p>
            </div>
        <?php endif; ?>
    </article>

    <article class="card">
        <header class="card-head"><div><h2>Commission rate</h2><p class="muted">Crab's share of every completed trip's fare</p></div></header>
        <div class="rate-now"><?= e(format_rate($rate)) ?></div>
        <p class="small muted rate-example">On a <?= e(money(20)) ?> fare, Crab keeps <?= e(money(commission_for(20, $rate))) ?> and the driver earns <?= e(money(20 - commission_for(20, $rate))) ?>.</p>
        <form method="post" class="commission-form" novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="rate">
            <label class="field<?= $rateError ? ' has-error' : '' ?>"><span>New rate</span>
                <span class="rate-input"><input type="number" name="rate" min="0" max="<?= COMMISSION_MAX ?>" step="0.5" value="<?= e($rateInput !== '' ? $rateInput : rtrim(rtrim(number_format($rate, 2), '0'), '.')) ?>" required><b>%</b></span>
                <?php if ($rateError): ?><small class="field-error"><?= e($rateError) ?></small><?php endif; ?>
            </label>
            <button class="btn btn-primary">Save rate</button>
        </form>
        <p class="small muted">Applies to trips completed from now on — past trips keep the rate they were charged.
            <?php if ($rateInfo && $rateInfo['name']): ?>Last changed by <?= e($rateInfo['name']) ?>, <?= e(time_ago($rateInfo['updated_at'])) ?>.<?php endif; ?></p>
    </article>
</section>

<article class="card flush">
    <header class="card-head padded"><div><h2>By driver</h2><p class="muted">Top 20 by commission, last <?= e($P['label']) ?></p></div></header>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Driver</th><th class="num">Trips</th><th class="num">Fares</th><th class="num">Crab commission</th><th class="num">Driver earned</th></tr></thead>
            <tbody>
            <?php foreach ($byDriver as $d): ?>
                <tr class="clickable" data-href="<?= e(url('admin/driver.php?id=' . $d['id'])) ?>">
                    <td><div class="person"><?= avatar($d['name'], $d['profile_photo']) ?><div><a class="strong-link" href="<?= e(url('admin/driver.php?id=' . $d['id'])) ?>"><?= e($d['name']) ?></a><small class="muted block"><span class="plate"><?= e($d['plate_no']) ?></span></small></div></div></td>
                    <td class="num"><?= (int)$d['trips'] ?></td>
                    <td class="num"><?= e(money($d['fares'])) ?></td>
                    <td class="num"><strong><?= e(money($d['commission'])) ?></strong></td>
                    <td class="num"><?= e(money($d['earned'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$byDriver): ?>
                <tr><td colspan="5" class="empty">No completed trips in the last <?= e($P['label']) ?>.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</article>

<?php admin_footer(); ?>
