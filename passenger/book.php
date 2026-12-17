<?php
/**
 * Passenger → Book a ride.
 *  - No live trip: booking form (places, ride type, payment) with live fare estimates.
 *  - Live trip:    status tracker (finding driver → on the way → on trip) that refreshes itself.
 *  ?pickup=…&dropoff=…  pre-fills the form ("Book again" from ride history)
 *  ?poll=1              JSON {status, driver} used by the tracker to know when to refresh
 */
require __DIR__ . '/../includes/passenger_auth.php';
require __DIR__ . '/../includes/passenger_layout.php';
require __DIR__ . '/../includes/booking.php';
require __DIR__ . '/../includes/trip_road.php';
$p = require_passenger();
$pid = (int)$p['id'];

booking_expire_stale();
$live = passenger_live_ride($pid);

if (isset($_GET['poll'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    // last = what happened to the trip shown on the page (e.g. "completed"), so its trip road can show 100% before reloading
    $last = null;
    if ($rideId = (int)($_GET['ride'] ?? 0)) {
        $s = db()->prepare('SELECT status FROM rides WHERE id = ? AND passenger_id = ?');
        $s->execute([$rideId, $pid]);
        $last = $s->fetchColumn() ?: null;
    }
    echo json_encode(['status' => $live['status'] ?? 'none', 'driver' => (int)($live['driver_id'] ?? 0), 'ride' => (int)($live['id'] ?? 0), 'last' => $last]);
    exit;
}

// ?voucher=CODE — JSON check for the promo code box (the server checks it again when booking)
if (isset($_GET['voucher'])) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    $vc = voucher_find_code((string)$_GET['voucher']);
    $problem = voucher_problem($vc, $pid);
    echo json_encode($problem ? ['ok' => false, 'error' => $problem] : ['ok' => true, 'voucher' => voucher_public($vc, $pid)]);
    exit;
}

$errors = [];
$v = [
    'pickup'         => '',
    'dropoff'        => '',
    'pickup_lat' => '', 'pickup_lng' => '', 'pickup_address' => '',
    'dropoff_lat' => '', 'dropoff_lng' => '', 'dropoff_address' => '',
    'pickup_note'    => '',
    'service_type'   => 'car',
    'payment_method' => $p['preferred_payment'],
    'card_id'        => '',
    'voucher_code'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'book') {
        [$rideId, $errors] = booking_create($p, $_POST);
        if ($rideId) {
            flash('success', 'Trip booked! We\'re finding you a driver.');
            redirect('passenger/book.php');
        }
        if (isset($errors['form'])) {   // e.g. a trip is already live — the form isn't shown then, so use a notice
            flash('error', $errors['form']);
            redirect('passenger/book.php');
        }
        $v = array_merge($v, array_intersect_key($_POST, $v));
    } elseif ($action === 'sos_dismiss') {   // "OK" on the "Trip ended because of an emergency" card
        emergency_dismiss('passenger', $pid, (int)($_POST['ride_id'] ?? 0));
        redirect('passenger/book.php');
    } elseif ($action === 'cancel') {
        $reason = $_POST['cancel_reason'] ?? '';
        $note = $_POST['cancel_note'] ?? '';
        [$ok, $msg] = booking_cancel_by_passenger($pid, (int)($_POST['ride_id'] ?? 0), is_string($reason) ? $reason : '', is_string($note) ? $note : '');
        flash($ok ? 'success' : 'error', $msg);
        redirect('passenger/book.php');
    }
}

// "Book again" links: ?pickup=Name&plat=..&plng=..&dropoff=Name&dlat=..&dlng=.. (coordinates optional for list places)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    foreach (['pickup' => 'p', 'dropoff' => 'd'] as $field => $k) {
        $name = clean_address((string)($_GET[$field] ?? ''));
        $lat = $_GET[$k . 'lat'] ?? null; $lng = $_GET[$k . 'lng'] ?? null;
        if (is_numeric($lat) && is_numeric($lng) && state_for_point((float)$lat, (float)$lng)) {
            $v[$field . '_lat'] = (string)(float)$lat; $v[$field . '_lng'] = (string)(float)$lng; $v[$field . '_address'] = $name;
        } elseif ($place = find_location($name)) {
            $v[$field . '_lat'] = (string)$place[1]; $v[$field . '_lng'] = (string)$place[2]; $v[$field . '_address'] = $name;
        }
    }
}
// Open the map on the passenger's state (from their profile)
$defaultState = isset(STATES[$p['state'] ?? '']) ? $p['state'] : 'kuala_lumpur';

$cards = passenger_cards($pid);
$usableCards = array_values(array_filter($cards, fn($c) => !card_expired($c)));
if ($v['card_id'] === '' && $usableCards) $v['card_id'] = (string)$usableCards[0]['id'];
if ($v['payment_method'] === 'card' && !$usableCards) $v['payment_method'] = 'cash';
$balance = wallet_balance($pid);
$savedPlaces = saved_places($pid);   // quick destinations on the booking map
$offers = $live ? [] : vouchers_for_passenger($pid);   // promo vouchers this passenger can use now

// Just finished? Show the "you've arrived" summary for 30 minutes after the trip.
$justDone = null;
if (!$live) {
    $s = db()->prepare("SELECT r.*, d.name AS driver_name FROM rides r LEFT JOIN drivers d ON d.id = r.driver_id
                        WHERE r.passenger_id = ? AND r.status = 'completed' AND r.completed_at >= NOW() - INTERVAL 30 MINUTE
                        ORDER BY r.completed_at DESC LIMIT 1");
    $s->execute([$pid]);
    $justDone = $s->fetch() ?: null;
}
// Ended with the SOS button? Keep it (and the help tracker) on the page for a while
$sosRide = !$live ? emergency_recent_ride('passenger', $pid) : null;
$livePayment = $live ? payment_for_ride((int)$live['id']) : null;
$donePayment = $justDone ? payment_for_ride((int)$justDone['id']) : null;

passenger_header($live ? 'Your trip' : 'Book a ride', 'book');
?>

<?php if ($live): ?>
    <?php
    $steps = ['requested' => 'Finding a driver', 'accepted' => 'Driver on the way', 'ongoing' => 'On your way', 'completed' => 'Arrived'];
    $order = array_keys($steps);
    $now = array_search($live['status'], $order, true);
    $headline = [
        'requested' => 'Finding you a driver…',
        'accepted'  => ($live['driver_name'] ?? 'Your driver') . ' is on the way',
        'ongoing'   => 'Enjoy your ride!',
    ][$live['status']];
    $sub = [
        'requested' => 'We\'re sending your request to nearby ' . FARES[$live['service_type']]['label'] . ' drivers. If nobody accepts within ' . REQUEST_TIMEOUT_MINUTES . ' minutes it\'s cancelled automatically — you won\'t be charged.',
        'accepted'  => 'Meet your driver at ' . $live['pickup_address'] . '. Check the plate number before you get in.',
        'ongoing'   => 'Heading to ' . $live['dropoff_address'] . ' — about ' . trip_time((float)$live['distance_km']) . '.',
    ][$live['status']];
    ?>
    <?php if ($live['driver_id']): ?><?= trip_road($live, 'passenger') ?><?php endif; ?>
    <section class="grid-main" data-live-trip data-poll="<?= e(url('passenger/book.php?poll=1&ride=' . $live['id'])) ?>" data-status="<?= e($live['status']) ?>" data-driver="<?= (int)$live['driver_id'] ?>">
        <article class="card trip-live">
            <ol class="stepper" aria-label="Trip progress">
                <?php foreach ($steps as $key => $label): $i = array_search($key, $order, true); ?>
                    <li class="<?= $i < $now ? 'done' : ($i === $now ? 'current' : '') ?>"<?= $i === $now ? ' aria-current="step"' : '' ?>><span class="step-dot"></span><?= e($label) ?></li>
                <?php endforeach; ?>
            </ol>

            <div class="trip-headline">
                <?php if ($live['status'] === 'requested'): ?><span class="searching" aria-hidden="true"></span><?php endif; ?>
                <div><h2><?= e($headline) ?></h2><p class="muted"><?= e($sub) ?></p></div>
            </div>

            <?php if ($live['driver_id']): ?>
                <div class="driver-panel">
                    <?= driver_chip($live) ?>
                    <div class="driver-panel-actions">
                        <a class="btn btn-primary btn-sm" href="<?= e(url('passenger/messages.php?ride=' . $live['id'])) ?>"><?= icon('chat', 15) ?> Message</a>
                        <?php if ($live['driver_phone']): ?><span class="muted small">Call <?= e($live['driver_phone']) ?></span><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <ol class="route-line">
                <li><span class="dot start"></span><div><small class="muted">Pick-up</small><strong><?= e($live['pickup_address']) ?></strong><?php if ($live['pickup_note']): ?><small class="muted block">“<?= e($live['pickup_note']) ?>”</small><?php endif; ?></div></li>
                <li><span class="dot end"></span><div><small class="muted">Destination</small><strong><?= e($live['dropoff_address']) ?></strong></div></li>
            </ol>

            <?php if (in_array($live['status'], ['requested', 'accepted'], true)): ?>
                <details class="cancel-box">
                    <summary class="btn btn-ghost">Cancel trip</summary>
                    <form method="post" class="cancel-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="ride_id" value="<?= (int)$live['id'] ?>">
                        <fieldset>
                            <legend>Why are you cancelling?</legend>
                            <?php foreach (cancel_reasons_for((bool)$live['driver_id']) as $key => $label): ?>
                                <label class="check"><input type="radio" name="cancel_reason" value="<?= e($key) ?>" required><span><?= e($label) ?></span></label>
                            <?php endforeach; ?>
                        </fieldset>
                        <label class="field"><span>Details <em class="optional">optional</em></span>
                            <input type="text" name="cancel_note" maxlength="<?= CANCEL_NOTE_MAX ?>" placeholder="Anything we should know?"></label>
                        <button class="btn btn-primary" name="action" value="cancel">Cancel my trip</button>
                        <p class="small muted">You won't be charged.</p>
                    </form>
                </details>
            <?php endif; ?>
        </article>

        <article class="card">
            <header class="card-head"><div><h2>Trip details</h2><p class="muted">Booked <?= e(time_ago($live['requested_at'])) ?> · Trip #<?= (int)$live['id'] ?></p></div></header>
            <dl class="facts one-col">
                <div><dt>Ride type</dt><dd><?= e(FARES[$live['service_type']]['label']) ?></dd></div>
                <div><dt>Distance</dt><dd><?= e(number_format((float)$live['distance_km'], 1)) ?> km · about <?= e(trip_time((float)$live['distance_km'])) ?></dd></div>
                <?php $livePay = round((float)$live['fare'] - (float)$live['discount'], 2); ?>
                <?php if ((float)$live['discount'] > 0): ?>
                    <div><dt>Fare</dt><dd><s class="muted"><?= e(money($live['fare'])) ?></s></dd></div>
                    <div><dt>Promo <span class="promo-tag"><?= e($live['voucher_code']) ?></span></dt><dd class="promo-minus">−<?= e(money($live['discount'])) ?></dd></div>
                    <div><dt>You pay</dt><dd class="fare-big"><?= e(money($livePay)) ?></dd></div>
                <?php else: ?>
                    <div><dt>Fare</dt><dd class="fare-big"><?= e(money($live['fare'])) ?></dd></div>
                <?php endif; ?>
                <div><dt>Payment</dt><dd><?= e($livePayment ? payment_method_label($livePayment) : PAYMENT_LABELS[$live['payment_method']]) ?>
                    <small class="muted block"><?= $live['payment_method'] === 'cash' ? 'Pay your driver ' . e(money($livePay)) . ' when you arrive.' : 'Charged automatically when the trip ends.' ?></small></dd></div>
            </dl>
            <a class="link small" href="<?= e(url('passenger/messages.php?support=1&about=' . $live['id'])) ?>">Need help with this trip?</a>
        </article>
    </section>

<?php else: ?>

    <?php if ($p['status'] === 'suspended'): ?>
        <div class="flash flash-error">Your account is suspended, so booking is turned off. Contact <a class="link" href="<?= e(url('passenger/messages.php?support=1')) ?>">Crab Support</a>.</div>
    <?php endif; ?>

    <?php if ($sosRide): ?>
        <?= emergency_ended_card($sosRide, 'passenger') ?>
        <?= trip_road($sosRide, 'passenger') ?>
    <?php endif; ?>

    <?php if ($justDone): ?>
        <article class="card arrived-card">
            <div class="arrived-icon"><?= icon('check', 26) ?></div>
            <div class="arrived-text">
                <h2>You've arrived at <?= e($justDone['dropoff_address']) ?></h2>
                <p class="muted">Trip #<?= (int)$justDone['id'] ?> with <?= e($justDone['driver_name'] ?? 'your driver') ?> · <?= e(money($justDone['fare'])) ?> · <?= e($donePayment ? payment_method_label($donePayment) : '') ?> <?= payment_badge($donePayment) ?></p>
                <?php if ($donePayment && $donePayment['note']): ?><p class="small muted"><?= e($donePayment['note']) ?></p><?php endif; ?>
            </div>
            <div class="arrived-actions">
                <a class="btn btn-outline btn-sm" href="<?= e(url('passenger/receipt.php?id=' . $justDone['id'])) ?>">View receipt</a>
                <?php if (!$justDone['rating']): ?><a class="btn btn-primary btn-sm" href="<?= e(url('passenger/rides.php?status=unrated')) ?>"><?= icon('star', 15) ?> Rate trip</a><?php endif; ?>
            </div>
        </article>
    <?php endif; ?>

    <?php if (!empty($errors['form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>

    <form method="post" class="grid-main booking" novalidate data-booking
          data-locations="<?= e(json_encode(LOCATIONS)) ?>" data-fares="<?= e(json_encode(FARES)) ?>" data-balance="<?= e((string)$balance) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="book">

        <div class="stack">
            <article class="card">
                <header class="card-head"><div><h2>Where to?</h2><p class="muted">Crab is available anywhere in Malaysia</p></div></header>
                <div class="place-picker" data-place-picker
                     data-geo="<?= e(json_encode(states_for_js())) ?>" data-places="<?= e(json_encode(LOCATIONS)) ?>"
                     data-default-state="<?= e($defaultState) ?>">
                    <?php foreach (['pickup', 'dropoff'] as $field): foreach (['lat', 'lng', 'address'] as $part): ?>
                        <input type="hidden" name="<?= $field . '_' . $part ?>" value="<?= e($v[$field . '_' . $part]) ?>" data-pp-value="<?= $field . '-' . $part ?>">
                    <?php endforeach; endforeach; ?>

                    <div class="pp-points">
                        <?php foreach (['pickup' => 'Pick-up', 'dropoff' => 'Destination'] as $field => $label): $addr = $v[$field . '_address']; ?>
                            <button type="button" class="pp-point" data-pp-tab="<?= $field ?>" aria-pressed="false">
                                <span class="dot <?= $field === 'pickup' ? 'start' : 'end' ?> inline"></span>
                                <span class="pp-point-text"><small><?= e($label) ?></small>
                                    <strong data-pp-label="<?= $field ?>" class="<?= $addr === '' ? 'muted' : '' ?>"><?= e($addr !== '' ? $addr : 'Choose on the map') ?></strong></span>
                                <span class="pp-edit"><?= icon('edit', 14) ?></span>
                            </button>
                            <small class="field-error" data-pp-error="<?= $field ?>"<?= isset($errors[$field]) ? '' : ' hidden' ?>><?= e($errors[$field] ?? '') ?></small>
                        <?php endforeach; ?>
                        <button type="button" class="icon-btn pp-swap" data-pp-swap title="Swap pick-up and destination" aria-label="Swap pick-up and destination"><?= icon('arrow', 16) ?></button>
                    </div>

                    <?php /* Quick picks (shown by map-picker.js): current location → pick-up, saved places → destination */ ?>
                    <div class="pp-quick" data-pp-quick hidden>
                        <div class="pp-quick-row">
                            <span class="pp-quick-label"><span class="dot start inline"></span> Pick-up</span>
                            <button type="button" class="pp-chip pp-locate" data-pp-locate><?= icon('locate', 15) ?> <span data-pp-locate-text>Use my current location</span></button>
                        </div>
                        <div class="pp-quick-row">
                            <span class="pp-quick-label"><span class="dot end inline"></span> Go to</span>
                            <?php foreach ($savedPlaces as $sp): ?>
                                <button type="button" class="pp-chip" aria-pressed="false" title="<?= e($sp['address']) ?>"
                                        data-pp-saved="<?= e(json_encode(['label' => $sp['label'], 'address' => $sp['address'],
                                            'lat' => $sp['lat'] !== null ? (float)$sp['lat'] : null, 'lng' => $sp['lng'] !== null ? (float)$sp['lng'] : null])) ?>">
                                    <?= icon($sp['label'] === 'Home' ? 'home' : ($sp['label'] === 'Work' ? 'work' : 'star'), 15) ?> <span><?= e($sp['label']) ?></span>
                                </button>
                            <?php endforeach; ?>
                            <a class="link small" href="<?= e(url('passenger/places.php')) ?>"><?= $savedPlaces ? 'Manage' : 'Save your Home, Work and favourite places' ?></a>
                        </div>
                        <p class="pp-quick-msg small" data-pp-quick-msg role="status" aria-live="polite" hidden></p>
                    </div>

                    <div class="pp-map-wrap" data-pp-mapwrap hidden>
                        <div class="pp-map" data-pp-map aria-label="Map — drag to move the pin"></div>
                        <div class="pp-pin pp-pin-pickup" data-pp-pin aria-hidden="true">
                            <svg viewBox="0 0 32 44" width="32" height="44"><path class="pin-body" d="M16 0C7.2 0 0 7 0 15.7 0 27.5 16 44 16 44s16-16.5 16-28.3C32 7 24.8 0 16 0z"/><circle cx="16" cy="15.5" r="6" fill="#fff"/></svg>
                            <span class="pp-pin-shadow"></span>
                        </div>
                        <div class="pp-search">
                            <button type="button" class="btn btn-sm pp-search-btn" data-pp-search-open><?= icon('search', 16) ?> Search</button>
                            <div class="pp-search-box" data-pp-search-box hidden>
                                <div class="pp-search-row">
                                    <?= icon('search', 16) ?>
                                    <input type="search" data-pp-search-input placeholder="Search a place or address" aria-label="Search a place or address" autocomplete="off">
                                    <button type="button" class="btn btn-sm btn-primary" data-pp-search-go>Search</button>
                                    <button type="button" class="icon-btn" data-pp-search-close aria-label="Close search"><?= icon('x', 16) ?></button>
                                </div>
                                <ul class="pp-results" data-pp-results></ul>
                            </div>
                        </div>
                        <div class="pp-sheet">
                            <div class="pp-sheet-text"><strong data-pp-address>Drag the map to place the pin</strong><small class="muted" data-pp-note></small></div>
                            <button type="button" class="btn btn-primary btn-sm" data-pp-confirm disabled>Set pick-up here</button>
                        </div>
                    </div>
                <div class="where pp-fallback" data-pp-fallback>
                    <p class="small muted">The map couldn’t load, so choose from Crab’s popular places instead.</p>
                    <?php foreach (['pickup' => 'Pick-up point', 'dropoff' => 'Destination'] as $field => $label): ?>
                        <label class="field<?= isset($errors[$field]) ? ' has-error' : '' ?>">
                            <span><span class="dot <?= $field === 'pickup' ? 'start' : 'end' ?> inline"></span> <?= e($label) ?></span>
                            <select name="<?= $field ?>" required data-place="<?= $field ?>">
                                <option value=""><?= $field === 'pickup' ? 'Where should the driver pick you up?' : 'Where are you going?' ?></option>
                                <?php foreach (LOCATIONS as $state => $places): ?>
                                    <optgroup label="<?= e(state_label($state)) ?>" data-state="<?= e($state) ?>">
                                        <?php foreach ($places as $name => $_): ?>
                                            <option value="<?= e($name) ?>"<?= $v[$field] === $name ? ' selected' : '' ?>><?= e($name) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors[$field])): ?><small class="field-error"><?= e($errors[$field]) ?></small><?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                </div>
                <?= form_field('pickup_note', 'Note for your driver', $v['pickup_note'], $errors, ['placeholder' => 'e.g. Main entrance, I\'m wearing a red shirt', 'attrs' => 'maxlength="' . PICKUP_NOTE_MAX . '"']) ?>
            </article>

            <article class="card">
                <header class="card-head"><div><h2>Choose a ride</h2><p class="muted" data-trip-meta>Choose pick-up and destination to see prices</p></div></header>
                <div class="ride-types<?= isset($errors['service_type']) ? ' has-error' : '' ?>">
                    <?php foreach (FARES as $type => $f): ?>
                        <label class="ride-type">
                            <input type="radio" name="service_type" value="<?= e($type) ?>"<?= $v['service_type'] === $type ? ' checked' : '' ?>>
                            <span class="ride-type-body">
                                <span class="ride-type-icon"><?= icon($type === 'bike' ? 'driver' : 'rides', 22) ?></span>
                                <span class="ride-type-text"><strong><?= e($f['label']) ?></strong><small class="muted"><?= e($f['seats']) ?> · <?= e($f['desc']) ?></small></span>
                                <span class="ride-type-price" data-price="<?= e($type) ?>">from <?= e(money($f['base'])) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($errors['service_type'])): ?><small class="field-error"><?= e($errors['service_type']) ?></small><?php endif; ?>
            </article>
        </div>

        <div class="stack">
            <article class="card">
                <header class="card-head"><div><h2>Payment</h2><p class="muted">Cards and wallet are charged when the trip ends</p></div></header>
                <div class="pay-options<?= isset($errors['payment_method']) ? ' has-error' : '' ?>">
                    <label class="pay-option">
                        <input type="radio" name="payment_method" value="cash"<?= $v['payment_method'] === 'cash' ? ' checked' : '' ?>>
                        <span><?= icon('money', 18) ?> <strong>Cash</strong><small class="muted">Pay the driver at the end</small></span>
                    </label>
                    <label class="pay-option<?= $usableCards ? '' : ' disabled' ?>">
                        <input type="radio" name="payment_method" value="card"<?= $v['payment_method'] === 'card' ? ' checked' : '' ?><?= $usableCards ? '' : ' disabled' ?>>
                        <span><?= icon('id', 18) ?> <strong>Card</strong>
                            <?php if ($usableCards): ?>
                                <select name="card_id" aria-label="Which card">
                                    <?php foreach ($usableCards as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (string)$c['id'] === (string)$v['card_id'] ? ' selected' : '' ?>><?= e(card_label($c)) ?></option><?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <small class="muted">No card saved · <a class="link" href="<?= e(url('passenger/wallet.php#cards')) ?>">Add a card</a></small>
                            <?php endif; ?>
                        </span>
                    </label>
                    <label class="pay-option">
                        <input type="radio" name="payment_method" value="wallet"<?= $v['payment_method'] === 'wallet' ? ' checked' : '' ?>>
                        <span><?= icon('wallet', 18) ?> <strong>CrabPay wallet</strong><small class="muted">Balance <?= e(money($balance)) ?> · <a class="link" href="<?= e(url('passenger/wallet.php')) ?>">Top up</a></small>
                            <small class="field-error" data-wallet-warning hidden>Your balance is lower than this fare.</small></span>
                    </label>
                </div>
                <?php if (isset($errors['payment_method'])): ?><small class="field-error"><?= e($errors['payment_method']) ?></small><?php endif; ?>
            </article>

            <article class="card summary">
                <header class="card-head"><h2>Summary</h2></header>
                <dl class="summary-list">
                    <div><dt>Distance</dt><dd data-sum="distance">—</dd></div>
                    <div><dt>Estimated time</dt><dd data-sum="time">—</dd></div>
                    <div><dt>Base fare</dt><dd data-sum="base">—</dd></div>
                    <div><dt>Distance charge</dt><dd data-sum="per_km">—</dd></div>
                    <div class="promo-line" data-sum-row="discount" hidden><dt>Promo <span class="promo-tag" data-sum="code"></span></dt><dd class="promo-minus" data-sum="discount">—</dd></div>
                    <div class="total"><dt>Total</dt><dd data-sum="total">—</dd></div>
                </dl>
                <?php /* Promo code: offers list + type a code. booking.js shows the discount, the server re-checks it. */ ?>
                <div class="promo" data-promo data-offers="<?= e(json_encode($offers)) ?>" data-check="<?= e(url('passenger/book.php?voucher=')) ?>">
                    <label class="field<?= isset($errors['voucher_code']) ? ' has-error' : '' ?>" for="f_voucher">
                        <span><?= icon('tag', 14) ?> Promo code <em class="optional">optional</em></span>
                        <span class="promo-row">
                            <input id="f_voucher" name="voucher_code" value="<?= e($v['voucher_code']) ?>" placeholder="Enter code" maxlength="20" autocomplete="off" autocapitalize="characters" spellcheck="false" data-promo-input>
                            <button type="button" class="btn btn-outline btn-sm" data-promo-apply>Apply</button>
                            <button type="button" class="btn btn-ghost btn-sm" data-promo-remove hidden>Remove</button>
                        </span>
                        <small class="<?= isset($errors['voucher_code']) ? 'field-error' : 'promo-msg' ?>" data-promo-msg role="status" aria-live="polite"><?= e($errors['voucher_code'] ?? '') ?></small>
                    </label>
                    <?php if ($offers): ?>
                        <p class="promo-offers-title">Offers for you</p>
                        <ul class="promo-offers">
                            <?php foreach ($offers as $o): ?>
                                <li><button type="button" class="promo-offer" data-promo-offer="<?= e($o['code']) ?>" aria-pressed="false">
                                    <span class="promo-offer-icon"><?= icon('tag', 16) ?></span>
                                    <span class="promo-offer-text"><strong><?= e($o['label']) ?></strong><small><?= e($o['title']) ?></small>
                                        <small class="muted"><span class="mono"><?= e($o['code']) ?></span><?= $o['conditions'] !== '' ? ' · ' . e($o['conditions']) : '' ?> · <?= e($o['ends']) ?></small></span>
                                    <span class="promo-offer-use" data-promo-offer-state>Use</span>
                                </button></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <button class="btn btn-primary btn-block book-btn"<?= $p['status'] === 'suspended' ? ' disabled' : '' ?>><?= icon('rides', 18) ?> Book ride</button>
                <p class="small muted center">You can cancel for free until your driver picks you up.</p>
            </article>
        </div>
    </form>
<?php endif; ?>
<?php if (!$live): ?>
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/leaflet/leaflet.css')) ?>">
    <script src="<?= e(asset('assets/vendor/leaflet/leaflet.js')) ?>" defer></script>
    <script src="<?= e(asset('assets/js/map-picker.js')) ?>" defer></script>
<?php endif; ?>
<?php if (($live && $live['driver_id']) || $sosRide): ?>
    <script src="<?= e(asset('assets/js/trip-road.js')) ?>" defer></script>
    <script src="<?= e(asset('assets/js/emergency.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('assets/js/booking.js')) ?>" defer></script>

<?php passenger_footer(); ?>
