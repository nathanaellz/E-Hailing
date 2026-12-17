<?php
/**
 * Ride booking — the life of a trip, shared by the passenger, driver and admin portals.
 *
 *   requested ──(driver accepts)──► accepted ──(start)──► ongoing ──(complete)──► completed
 *       │                              │                                   (payment settled)
 *       └──── cancelled ◄──────────────┘  (passenger before pickup, admin, or no driver in 10 min)
 *
 * A driver can also hand an accepted trip back; it then goes back to "requested" for other drivers.
 */

require_once __DIR__ . '/locations.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/vouchers.php';
require_once __DIR__ . '/commission.php';

const REQUEST_TIMEOUT_MINUTES = 10;   // unaccepted requests are cancelled after this
const PICKUP_NOTE_MAX = 120;
const CANCEL_NOTE_MAX = 150;

/** Why a passenger cancels (rides.cancel_reason => label). The ones in CANCEL_REASONS_DRIVER need a driver on the trip. */
const CANCEL_REASONS = [
    'changed_plans'  => 'My plans changed',
    'wait_too_long'  => 'The wait is too long',
    'wrong_details'  => 'Wrong pick-up, destination or ride type',
    'driver_not_coming' => 'My driver isn\'t coming to the pick-up point',
    'driver_asked'   => 'My driver asked me to cancel',
    'other_transport' => 'I found another way to travel',
    'other'          => 'Something else',
];
const CANCEL_REASONS_DRIVER = ['driver_not_coming', 'driver_asked'];

/** The reasons to offer for a trip. */
function cancel_reasons_for(bool $hasDriver): array
{
    return $hasDriver ? CANCEL_REASONS : array_diff_key(CANCEL_REASONS, array_flip(CANCEL_REASONS_DRIVER));
}

/** "My plans changed — exam moved" for a cancelled ride, or '' if no reason was given. */
function cancel_reason_text(array $ride): string
{
    $label = CANCEL_REASONS[$ride['cancel_reason'] ?? ''] ?? '';
    if ($label === '') return '';
    return $label . (($ride['cancel_note'] ?? '') !== '' && $ride['cancel_note'] !== null ? ' — “' . $ride['cancel_note'] . '”' : '');
}

/** Cancel requests nobody accepted in time (nothing is charged). Cheap to call on every page load. */
function booking_expire_stale(): void
{
    $pdo = db();
    $ids = $pdo->query("SELECT id FROM rides WHERE status = 'requested' AND driver_id IS NULL
                        AND requested_at < NOW() - INTERVAL " . REQUEST_TIMEOUT_MINUTES . " MINUTE")->fetchAll(PDO::FETCH_COLUMN);
    if (!$ids) return;
    $in = implode(',', array_map('intval', $ids));
    $pdo->exec("UPDATE rides SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = 'system' WHERE id IN ($in) AND status = 'requested'");
    $pdo->exec("UPDATE payments SET status = 'cancelled', note = 'No driver was available' WHERE ride_id IN ($in) AND status = 'pending'");
}

/** The passenger's current trip (requested / accepted / ongoing), with driver details. */
function passenger_live_ride(int $passengerId): ?array
{
    $s = db()->prepare("
        SELECT r.*, d.name AS driver_name, d.profile_photo AS driver_photo, d.phone AS driver_phone, d.vehicle_model, d.vehicle_color,
               d.plate_no, d.rating AS driver_rating, d.vehicle_type
        FROM rides r LEFT JOIN drivers d ON d.id = r.driver_id
        WHERE r.passenger_id = ? AND r.status IN ('requested','accepted','ongoing')
        ORDER BY r.id DESC LIMIT 1");
    $s->execute([$passengerId]);
    return $s->fetch() ?: null;
}

/* ---------------------------------------------------------------------------
 * Passenger side
 * ------------------------------------------------------------------------- */

/**
 * Validate and create a booking. Returns [rideId|null, errors].
 * Nothing is charged now — card and wallet payments are taken when the trip ends.
 * An optional promo voucher (voucher_code) lowers what the passenger pays; rides.fare stays the full fare.
 */
function booking_create(array $passenger, array $in): array
{
    $errors = [];
    $pid = (int)$passenger['id'];
    if ($passenger['status'] !== 'active') return [null, ['form' => 'Your account is suspended, so you can\'t book rides right now. Please contact Crab Support.']];
    if (passenger_live_ride($pid)) return [null, ['form' => 'You already have a trip in progress. Finish or cancel it before booking another.']];

    $type    = (string)($in['service_type'] ?? '');
    $method  = (string)($in['payment_method'] ?? '');
    $note    = preg_replace('/\s+/', ' ', trim((string)($in['pickup_note'] ?? '')));

    // Pick-up / destination: a point chosen on the map, or a place from the list (fallback when the map can't load)
    [$pickup, $from, $errors['pickup']] = booking_point($in, 'pickup');
    [$dropoff, $to, $errors['dropoff']] = booking_point($in, 'dropoff');
    $errors = array_filter($errors);
    if ($from && $to && $why = trip_route_problem($from, $to)) $errors['dropoff'] = $why;
    if (!isset(FARES[$type])) $errors['service_type'] = 'Choose a ride type.';
    if (mb_strlen($note) > PICKUP_NOTE_MAX) $errors['pickup_note'] = 'Keep the note under ' . PICKUP_NOTE_MAX . ' characters.';
    if (!isset(PAYMENT_LABELS[$method])) $errors['payment_method'] = 'Choose how you\'ll pay.';
    if ($errors) return [null, $errors];

    $km = trip_distance_km($from[1], $from[2], $to[1], $to[2]);
    $fare = trip_fare($type, $km)['total'];

    // Promo voucher (optional): checked here, and again with the voucher locked when the trip is saved
    $code = strtoupper(preg_replace('/\s+/', '', (string)($in['voucher_code'] ?? '')));
    $voucher = null;
    $discount = 0.0;
    if ($code !== '') {
        $voucher = voucher_find_code($code);
        if ($problem = voucher_problem($voucher, $pid, $type, $fare)) $errors['voucher_code'] = $problem;
        else $discount = voucher_discount($voucher, $fare);
    }
    $payable = round($fare - $discount, 2);   // what the passenger pays

    $cardId = null;
    if ($method === 'card') {
        $card = find_card((int)($in['card_id'] ?? 0), $pid);
        if (!$card) $errors['payment_method'] = 'Choose one of your saved cards, or add a card in Wallet.';
        elseif (card_expired($card)) $errors['payment_method'] = 'That card has expired. Choose another card.';
        else $cardId = (int)$card['id'];
    }
    if ($method === 'wallet' && wallet_balance($pid) < $payable) {
        $errors['payment_method'] = 'Your CrabPay balance (' . money(wallet_balance($pid)) . ') is less than the fare (' . money($payable) . '). Top up or choose another method.';
    }
    if ($errors) return [null, $errors];

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($voucher) {
            // Lock the voucher so two bookings can't both take its last use, then check it again
            $pdo->prepare('SELECT id FROM vouchers WHERE id = ? FOR UPDATE')->execute([$voucher['id']]);
            if ($problem = voucher_problem(voucher_find((int)$voucher['id']), $pid, $type, $fare)) {
                $pdo->rollBack();
                return [null, ['voucher_code' => $problem]];
            }
        }
        $pdo->prepare("INSERT INTO rides (passenger_id, pickup_address, dropoff_address, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng,
                         distance_km, fare, voucher_id, voucher_code, discount, payment_method, status, service_type, state, pickup_note)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'requested', ?, ?, ?)")
            ->execute([$pid, $pickup, $dropoff, $from[1], $from[2], $to[1], $to[2], $km, $fare,
                       $voucher['id'] ?? null, $voucher['code'] ?? null, $discount, $method, $type, $from[0], $note === '' ? null : $note]);
        $rideId = (int)$pdo->lastInsertId();
        payment_create($rideId, $pid, $method, $payable, $cardId);   // the passenger pays the discounted fare
        $pdo->commit();
        return [$rideId, []];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Read one trip point from the booking form.
 *  Map:      {field}_lat, {field}_lng, {field}_address  (from the map picker)
 *  Fallback: {field} = a place name from LOCATIONS       (when the map can't load)
 * The state is always worked out on the server from the coordinates (includes/states.php).
 *
 * @return array{0: string, 1: ?array, 2: ?string} [address, [state, lat, lng] or null, error or null]
 */
function booking_point(array $in, string $field): array
{
    $what = $field === 'pickup' ? 'pick-up point' : 'destination';
    $lat = $in[$field . '_lat'] ?? '';
    $lng = $in[$field . '_lng'] ?? '';
    if ($lat !== '' || $lng !== '') {
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) {
            return ['', null, "Choose your $what on the map."];
        }
        $lat = round((float)$lat, 7);
        $lng = round((float)$lng, 7);
        $state = state_for_point($lat, $lng);
        if (!$state) return ['', null, 'Crab only operates in Malaysia — choose a place in Malaysia.'];
        $address = clean_address((string)($in[$field . '_address'] ?? ''));
        if ($address === '') $address = 'Pinned location (' . number_format($lat, 5) . ', ' . number_format($lng, 5) . ')';
        return [$address, [$state, $lat, $lng], null];
    }
    $name = (string)($in[$field] ?? '');
    $place = find_location($name);
    return $place ? [$name, $place, null] : ['', null, "Choose your $what on the map."];
}

/**
 * Why a trip between two points can't be booked, or null if it can.
 * Points are [state, lat, lng]. Trips may cross state borders, but not the sea, and are at most MAX_TRIP_KM.
 */
function trip_route_problem(array $from, array $to): ?string
{
    if (land_for_point($from[1], $from[2]) !== land_for_point($to[1], $to[2])) {
        return 'Your destination is across the sea from your pick-up point, so it can\'t be reached by car.';
    }
    if (straight_km($from[1], $from[2], $to[1], $to[2]) < 0.2) return 'Your destination is too close to the pick-up point. Move the pin further away.';
    if (trip_distance_km($from[1], $from[2], $to[1], $to[2]) > MAX_TRIP_KM) {
        return 'Crab trips can be up to ' . MAX_TRIP_KM . ' km. Choose a destination closer to your pick-up point.';
    }
    return null;
}

/** Passenger cancels before pick-up (requested or accepted), with a reason. Returns [ok, message]. */
function booking_cancel_by_passenger(int $passengerId, int $rideId, string $reason, string $note = ''): array
{
    if (!isset(CANCEL_REASONS[$reason])) return [false, 'Choose a reason to cancel your trip.'];
    $note = trim(preg_replace('/\s+/u', ' ', $note) ?? '');
    if (mb_strlen($note) > CANCEL_NOTE_MAX) return [false, 'Keep the details under ' . CANCEL_NOTE_MAX . ' characters.'];

    $s = db()->prepare("UPDATE rides SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = 'passenger', cancel_reason = ?, cancel_note = ?
                        WHERE id = ? AND passenger_id = ? AND status IN ('requested','accepted')");
    $s->execute([$reason, $note === '' ? null : $note, $rideId, $passengerId]);
    if (!$s->rowCount()) return [false, 'This trip can\'t be cancelled any more — it has already started or ended.'];
    payment_cancel($rideId);
    return [true, 'Trip cancelled. You have not been charged. Thanks for telling us why.'];
}

/* ---------------------------------------------------------------------------
 * Driver side
 * ------------------------------------------------------------------------- */

/** Why this driver can't take requests right now, or null if they can. */
function driver_block_reason(array $d): ?string
{
    if ($d['status'] !== 'approved') return 'Only approved drivers can take ride requests.';
    $days = license_days_left($d['license_expiry']);
    if ($days !== null && $days < 0) return 'Your driving licence has expired. Update it under Licence & vehicle.';
    if (!$d['is_online']) return 'You\'re offline. Go online to see ride requests.';
    return null;
}

/** The driver's current trip (accepted / ongoing) with passenger details. */
function driver_active_trip(int $driverId): ?array
{
    $s = db()->prepare("
        SELECT r.*, p.name AS passenger_name, p.profile_photo AS passenger_photo, p.phone AS passenger_phone, p.rating AS passenger_avg_rating, pay.status AS payment_status, pay.note AS payment_note
        FROM rides r JOIN passengers p ON p.id = r.passenger_id LEFT JOIN payments pay ON pay.ride_id = r.id
        WHERE r.driver_id = ? AND r.status IN ('accepted','ongoing') ORDER BY r.id DESC LIMIT 1");
    $s->execute([$driverId]);
    return $s->fetch() ?: null;
}

/** Open requests this driver could take: starting in their state (or area, e.g. the Klang Valley), same service type, oldest first. */
function driver_open_requests(array $d): array
{
    $states = driver_service_states($d['state']);
    $in = implode(',', array_fill(0, count($states), '?'));
    $s = db()->prepare("
        SELECT r.*, p.name AS passenger_name, p.profile_photo AS passenger_photo, p.rating AS passenger_avg_rating
        FROM rides r JOIN passengers p ON p.id = r.passenger_id
        WHERE r.status = 'requested' AND r.driver_id IS NULL AND r.state IN ($in) AND r.service_type = ?
          AND NOT EXISTS (SELECT 1 FROM ride_rejections x WHERE x.ride_id = r.id AND x.driver_id = ?)   -- ones this driver rejected
        ORDER BY r.requested_at ASC LIMIT 20");
    $s->execute([...$states, $d['vehicle_type'], $d['id']]);
    return $s->fetchAll();
}

/**
 * Reject an open request: it's hidden for this driver only — other drivers in the area still see it,
 * and the passenger keeps waiting for one of them.
 */
function driver_reject(array $d, int $rideId): array
{
    $states = driver_service_states($d['state']);
    $in = implode(',', array_fill(0, count($states), '?'));
    $s = db()->prepare("INSERT IGNORE INTO ride_rejections (ride_id, driver_id)
                        SELECT id, ? FROM rides
                        WHERE id = ? AND status = 'requested' AND driver_id IS NULL AND state IN ($in) AND service_type = ?");
    $s->execute([$d['id'], $rideId, ...$states, $d['vehicle_type']]);
    return $s->rowCount()
        ? [true, 'Request rejected. You won\'t see it again — another driver can take it.']
        : [false, 'This request is no longer open.'];
}

/** Accept a request. Only one driver can win it (the UPDATE checks it's still unassigned). */
function driver_accept(array $d, int $rideId): array
{
    if ($why = driver_block_reason($d)) return [false, $why];
    if (driver_active_trip((int)$d['id'])) return [false, 'Finish your current trip before accepting another.'];

    $states = driver_service_states($d['state']);
    $in = implode(',', array_fill(0, count($states), '?'));
    $s = db()->prepare("UPDATE rides SET driver_id = ?, status = 'accepted', accepted_at = NOW()
                        WHERE id = ? AND status = 'requested' AND driver_id IS NULL AND state IN ($in) AND service_type = ?");
    $s->execute([$d['id'], $rideId, ...$states, $d['vehicle_type']]);
    if (!$s->rowCount()) return [false, 'Sorry — another driver took this trip, or it was cancelled.'];
    // If the passenger already had a chat for this trip (e.g. a previous driver handed it back), it moves to you.
    db()->prepare('UPDATE chat_conversations SET driver_id = ? WHERE ride_id = ?')->execute([$d['id'], $rideId]);
    return [true, 'Trip accepted. Head to the pick-up point — the passenger can see you\'re on the way.'];
}

function driver_start_trip(array $d, int $rideId): array
{
    $s = db()->prepare("UPDATE rides SET status = 'ongoing', started_at = NOW() WHERE id = ? AND driver_id = ? AND status = 'accepted'");
    $s->execute([$rideId, $d['id']]);
    return $s->rowCount() ? [true, 'Trip started. Drive safely!'] : [false, 'This trip can\'t be started.'];
}

/** Hand an accepted trip back (before pick-up). It returns to the queue for other drivers. */
function driver_release_trip(array $d, int $rideId): array
{
    $s = db()->prepare("UPDATE rides SET status = 'requested', driver_id = NULL, accepted_at = NULL, requested_at = NOW()
                        WHERE id = ? AND driver_id = ? AND status = 'accepted'");
    $s->execute([$rideId, $d['id']]);
    if (!$s->rowCount()) return [false, 'This trip can\'t be handed back now.'];
    // Don't offer it straight back to the driver who just handed it back
    db()->prepare('INSERT IGNORE INTO ride_rejections (ride_id, driver_id) VALUES (?, ?)')->execute([$rideId, $d['id']]);
    return [true, 'Trip handed back. We\'re finding the passenger another driver.'];
}

/** Finish the trip and settle the payment, all in one transaction. */
function driver_complete_trip(array $d, int $rideId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare("SELECT * FROM rides WHERE id = ? AND driver_id = ? AND status = 'ongoing' FOR UPDATE");
        $s->execute([$rideId, $d['id']]);
        $ride = $s->fetch();
        if (!$ride) {
            $pdo->rollBack();
            return [false, 'This trip can\'t be completed.'];
        }
        // Crab keeps its commission (today's rate, saved on the ride); the driver earns the rest
        $rate = commission_rate();
        $pdo->prepare("UPDATE rides SET status = 'completed', completed_at = NOW(), commission_rate = ?, commission = ? WHERE id = ?")
            ->execute([$rate, commission_for((float)$ride['fare'], $rate), $rideId]);
        $msg = payment_settle($ride);
        $pdo->commit();
        $net = (float)$ride['fare'] - commission_for((float)$ride['fare'], $rate);
        return [true, 'Trip completed — you earned ' . money($net) . ' (fare ' . money($ride['fare']) . ' minus the ' . format_rate($rate) . ' Crab fee). ' . $msg];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
