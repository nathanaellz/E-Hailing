<?php
require __DIR__ . '/../includes/admin_auth.php';
require __DIR__ . '/../includes/admin_layout.php';
require_admin();

$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

require_once __DIR__ . '/../includes/booking.php';

/* Refund a paid trip to the passenger's CrabPay wallet. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refund') {
    verify_csrf();
    [$ok, $msg] = payment_refund($id, (int)current_admin()['id'], mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200));
    flash($ok ? 'success' : 'error', $msg);
    redirect('admin/ride.php?id=' . $id);
}

/* Cancel a live ride (e.g. passenger called support). Nothing is charged. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verify_csrf();
    $upd = $pdo->prepare("UPDATE rides SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = 'admin' WHERE id = ? AND status IN ('requested','accepted','ongoing')");
    $upd->execute([$id]);
    if ($upd->rowCount()) payment_cancel($id);
    $upd->rowCount()
        ? flash('success', "Ride #$id has been cancelled.")
        : flash('error', "Ride #$id can't be cancelled — it is no longer live.");
    redirect('admin/ride.php?id=' . $id);
}

$stmt = $pdo->prepare("
    SELECT r.*,
           p.name AS p_name, p.phone AS p_phone, p.email AS p_email, p.profile_photo AS p_photo,
           d.name AS d_name, d.phone AS d_phone, d.vehicle_model, d.plate_no, d.rating AS d_rating, d.profile_photo AS d_photo
    FROM rides r
    JOIN passengers p ON p.id = r.passenger_id
    LEFT JOIN drivers d ON d.id = r.driver_id
    WHERE r.id = ?
");
$stmt->execute([$id]);
$ride = $stmt->fetch();

if (!$ride) {
    http_response_code(404);
    admin_header('Ride not found', 'rides');
    echo '<article class="card"><p class="empty">Ride #' . (int)$id . ' does not exist. <a class="link" href="' . e(url('admin/rides.php')) . '">Back to rides</a></p></article>';
    admin_footer();
    exit;
}

$isLive = in_array($ride['status'], ['requested', 'accepted', 'ongoing'], true);
$payLabels = ['cash' => 'Cash', 'card' => 'Card', 'wallet' => 'CrabPay wallet'];

// Google Maps directions link (opens in a new tab; no API key needed)
$mapsUrl = null;
if ($ride['pickup_lat'] && $ride['dropoff_lat']) {
    $mapsUrl = 'https://www.google.com/maps/dir/?api=1&origin=' . $ride['pickup_lat'] . ',' . $ride['pickup_lng']
        . '&destination=' . $ride['dropoff_lat'] . ',' . $ride['dropoff_lng'];
}

admin_header('Ride #' . $ride['id'], 'rides');
?>

<a class="back-link" href="<?= e(url('admin/rides.php')) ?>">← All rides</a>

<section class="grid-main">
    <article class="card">
        <header class="card-head">
            <div>
                <h2>Trip details</h2>
                <p class="muted">Requested <?= e(fmt_datetime($ride['requested_at'])) ?></p>
            </div>
            <?= ride_badge($ride) ?>
        </header>

        <ol class="route-line">
            <li><span class="dot start"></span><div><small class="muted">Pick-up</small><strong><?= e($ride['pickup_address']) ?></strong></div></li>
            <li><span class="dot end"></span><div><small class="muted">Drop-off</small><strong><?= e($ride['dropoff_address']) ?></strong></div></li>
        </ol>

        <dl class="facts">
            <div><dt>Fare</dt><dd><?= e(money($ride['fare'])) ?><?php if ((float)$ride['discount'] > 0): ?><small class="muted block">Passenger paid <?= e(money((float)$ride['fare'] - (float)$ride['discount'])) ?></small><?php endif; ?></dd></div>
            <?php if ($ride['voucher_code']): ?><div><dt>Promo voucher</dt><dd><?php if ($ride['voucher_id']): ?><a class="link mono" href="<?= e(url('admin/voucher_edit.php?id=' . $ride['voucher_id'])) ?>"><?= e($ride['voucher_code']) ?></a><?php else: ?><span class="mono"><?= e($ride['voucher_code']) ?></span><?php endif; ?> · −<?= e(money($ride['discount'])) ?><small class="muted block">paid by Crab</small></dd></div><?php endif; ?>
            <?php if ($ride['commission'] !== null): ?><div><dt>Crab commission</dt><dd><?= e(money($ride['commission'])) ?> <span class="muted">(<?= e(rtrim(rtrim(number_format((float)$ride['commission_rate'], 2), '0'), '.')) ?>%)</span><small class="muted block">Driver earned <?= e(money((float)$ride['fare'] - (float)$ride['commission'])) ?></small></dd></div><?php endif; ?>
            <div><dt>Distance</dt><dd><?= e(number_format($ride['distance_km'], 1)) ?> km</dd></div>
            <div><dt>Ride type</dt><dd><?= e(FARES[$ride['service_type']]['label'] ?? $ride['service_type']) ?> · <?= e(state_label($ride['state'])) ?></dd></div>
            <div><dt>Completed</dt><dd><?= e(fmt_datetime($ride['completed_at'])) ?></dd></div>
            <?php if ($ride['cancelled_by']): ?><div><dt><?= $ride['cancelled_by'] === 'emergency' ? 'Ended' : 'Cancelled' ?></dt><dd><?= e(fmt_datetime($ride['cancelled_at'])) ?><small class="muted block"><?= e($ride['cancelled_by'] === 'emergency' ? 'by the emergency (SOS) button — no charge' : 'by ' . ($ride['cancelled_by'] === 'system' ? 'system (no driver found)' : $ride['cancelled_by'])) ?></small></dd></div><?php endif; ?>
            <?php if ($ride['cancelled_by'] === 'passenger'): ?><div><dt>Cancellation reason</dt><dd class="wrap"><?= e(cancel_reason_text($ride) ?: 'Not given') ?></dd></div><?php endif; ?>
            <?php if ($ride['pickup_note']): ?><div><dt>Pick-up note</dt><dd>“<?= e($ride['pickup_note']) ?>”</dd></div><?php endif; ?>
            <div><dt>Passenger's rating of the driver</dt><dd><?= $ride['rating'] ? str_repeat('★', (int)$ride['rating']) . '<span class="muted">' . str_repeat('★', 5 - (int)$ride['rating']) . '</span>' : '<span class="muted">Not rated</span>' ?><?php if ($ride['rating_comment']): ?><small class="muted block">“<?= e($ride['rating_comment']) ?>”</small><?php endif; ?></dd></div>
            <div><dt>Driver's rating of the passenger</dt><dd><?= $ride['passenger_rating'] ? str_repeat('★', (int)$ride['passenger_rating']) . '<span class="muted">' . str_repeat('★', 5 - (int)$ride['passenger_rating']) . '</span>' : '<span class="muted">Not rated</span>' ?><?php if ($ride['passenger_rating_comment']): ?><small class="muted block">“<?= e($ride['passenger_rating_comment']) ?>”</small><?php endif; ?></dd></div>
        </dl>

        <div class="card-actions">
            <?php if ($mapsUrl): ?>
                <a class="btn btn-outline" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= icon('pin', 16) ?> View route on map</a>
            <?php endif; ?>
            <?php if ($isLive): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$ride['id'] ?>">
                    <button class="btn btn-primary" name="action" value="cancel" data-confirm="Cancel ride #<?= (int)$ride['id'] ?>? The passenger and driver will see it as cancelled.">Cancel ride</button>
                </form>
            <?php endif; ?>
        </div>
    </article>

    <div class="stack">
        <article class="card">
            <header class="card-head"><h2>Passenger</h2></header>
            <div class="person big">
                <?= avatar($ride['p_name'], $ride['p_photo'], 'lg') ?>
                <div><a class="strong-link" href="<?= e(url('admin/passenger.php?id=' . $ride['passenger_id'])) ?>"><?= e($ride['p_name']) ?></a><small class="muted block"><?= e($ride['p_phone']) ?></small><small class="muted block"><?= e($ride['p_email']) ?></small></div>
            </div>
            <a class="link" href="<?= e(url('admin/passenger.php?id=' . $ride['passenger_id'])) ?>">View passenger profile <?= icon('arrow', 16) ?></a>
        </article>

        <article class="card">
            <header class="card-head"><h2>Driver</h2></header>
            <?php if ($ride['d_name']): ?>
                <div class="person big">
                    <?= avatar($ride['d_name'], $ride['d_photo'], 'lg') ?>
                    <div>
                        <a class="strong-link" href="<?= e(url('admin/driver.php?id=' . $ride['driver_id'])) ?>"><?= e($ride['d_name']) ?></a>
                        <small class="muted block"><?= e($ride['d_phone']) ?></small>
                        <small class="muted block"><?= e($ride['vehicle_model']) ?> · <span class="plate"><?= e($ride['plate_no']) ?></span></small>
                    </div>
                </div>
                <?php if ($ride['d_rating']): ?><span class="rating"><?= icon('star', 14) ?> <?= e($ride['d_rating']) ?> overall rating</span><?php endif; ?>
            <?php else: ?>
                <p class="empty">No driver assigned<?= $ride['status'] === 'requested' ? ' yet — searching nearby drivers.' : '.' ?></p>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php
$chat = db()->prepare("SELECT m.sender_role, m.body, m.created_at, m.edited_at, m.deleted_at FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id WHERE c.ride_id = ? ORDER BY m.id");
$chat->execute([$ride['id']]);
$chatMsgs = $chat->fetchAll();
?>
<?php $pay = payment_for_ride((int)$ride['id']); ?>
<article class="card">
    <header class="card-head"><div><h2>Payment</h2><p class="muted"><?= $pay ? 'Receipt ' . e($pay['reference']) : 'No payment record' ?></p></div><?= payment_badge($pay) ?></header>
    <?php if ($pay): ?>
        <dl class="facts">
            <div><dt>Amount</dt><dd><?= e(money($pay['amount'])) ?></dd></div>
            <div><dt>Method</dt><dd><?= e(payment_method_label($pay)) ?></dd></div>
            <div><dt>Paid</dt><dd><?= e(fmt_datetime($pay['paid_at'])) ?></dd></div>
            <?php if ($pay['status'] === 'refunded'): ?><div><dt>Refunded</dt><dd><?= e(fmt_datetime($pay['refunded_at'])) ?><small class="muted block">by <?= e($pay['refunded_by_name'] ?? 'admin') ?>, to CrabPay wallet</small></dd></div><?php endif; ?>
        </dl>
        <?php if ($pay['note']): ?><p class="small muted"><?= e($pay['note']) ?></p><?php endif; ?>
        <?php if ($pay['status'] === 'paid'): ?>
            <form method="post" class="decision">
                <?= csrf_field() ?>
                <input type="text" name="reason" maxlength="200" placeholder="Reason (shown to the passenger)" aria-label="Refund reason">
                <button class="btn btn-outline" name="action" value="refund" data-confirm="Refund <?= e(money($pay['amount'])) ?> to the passenger's CrabPay wallet?">Refund to wallet</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</article>

<article class="card">
    <header class="card-head"><div><h2>Passenger ↔ driver chat</h2><p class="muted">Read-only record of in-app messages for this trip</p></div></header>
    <?php if ($chatMsgs): ?>
        <div class="transcript">
            <?php foreach ($chatMsgs as $m): ?>
                <div class="transcript-row role-<?= e($m['sender_role']) ?>"><span class="transcript-who"><?= e($m['sender_role'] === 'driver' ? $ride['d_name'] : $ride['p_name']) ?></span><span class="transcript-body"><?= $m['deleted_at'] ? '<em class="muted">This message was deleted</em>' : nl2br(e($m['body'])) ?></span><small class="muted"><?= e(fmt_datetime($m['created_at'], 'j M, g:i A')) ?><?= $m['edited_at'] && !$m['deleted_at'] ? ' · edited' : '' ?></small></div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="empty">No messages were exchanged on this trip.</p>
    <?php endif; ?>
</article>

<?php admin_footer(); ?>
