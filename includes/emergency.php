<?php
/**
 * Emergency (SOS) button during a ride — for BOTH the passenger and the driver.
 *
 * !! SIMULATION ONLY !!  Nothing here contacts a real emergency service. Pressing the
 * button plays a pretend call to EMERGENCY_NUMBER and shows a made-up "help is on the way"
 * countdown, so the feature can be demonstrated.
 *
 * How it works:
 *  - Only on a live trip with a driver (accepted = driver heading to pick-up, ongoing = on the trip).
 *  - The first press on a trip leg creates a ride_emergencies row with a fake arrival time
 *    (EMERGENCY_HELP_MIN..MAX seconds away). Help is sent to where the trip road shows the car:
 *    the pick-up point before the trip starts, the destination once it has started.
 *  - Pressing it ENDS THE TRIP straight away (rides.cancelled_by = 'emergency', shown with an
 *    "Emergency" tag) and cancels the payment, so the passenger isn't charged.
 *  - The ended trip stays on both people's pages for EMERGENCY_SHOW_MINUTES so the help tracker
 *    (on the way / arrived) can still be followed — see emergency_recent_ride(). Each person can
 *    press "OK" on the ended-trip card to stop seeing it sooner (emergency_dismiss()).
 *  - If the other person presses it too, their time is recorded and the SAME help is used.
 *  - Both pages poll passenger/emergency.php or driver/emergency.php (JSON) every few seconds,
 *    so each side sees when the other one called and whether help is on the way or has arrived.
 *  - The pretend call itself (ringing, operator lines, countdown) is in assets/js/emergency.js.
 */

const EMERGENCY_NUMBER = '999';   // Malaysia's emergency number (the call is still only a simulation)
const EMERGENCY_HELP_MIN_SECONDS = 30;   // fake arrival time is picked between these two
const EMERGENCY_HELP_MAX_SECONDS = 60;   // (short, so the arrival can be seen in a demo)
const EMERGENCY_SHOW_MINUTES = 30;       // an ended emergency trip stays on the trip pages this long

require_once __DIR__ . '/payments.php';   // payment_cancel(): no charge for a trip ended by an emergency

/** A trip the emergency button can be used on: has a driver and is accepted or ongoing. */
function emergency_ride_is_live(?array $ride): bool
{
    return $ride && !empty($ride['driver_id']) && in_array($ride['status'], ['accepted', 'ongoing'], true);
}

/** Where help is sent: the point the trip road shows the car at for this part of the trip. */
function emergency_location(array $ride): string
{
    return $ride['status'] === 'ongoing' ? $ride['dropoff_address'] : $ride['pickup_address'];
}

/** The emergency for the trip's current leg (or null). Times are worked out by MySQL so clocks always agree. */
function emergency_for_ride(array $ride): ?array
{
    $s = db()->prepare('
        SELECT e.*,
               GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), e.help_arrives_at)) AS seconds_left,
               TIMESTAMPDIFF(SECOND, e.created_at, e.help_arrives_at)       AS help_seconds
        FROM ride_emergencies e
        WHERE e.ride_id = ? AND e.driver_id = ? AND e.trip_status = ?');
    $s->execute([$ride['id'], $ride['driver_id'], $ride['status']]);
    return $s->fetch() ?: null;
}

/**
 * The passenger or driver presses the button. The first press dispatches (fake) help;
 * a later press — by the other person, or the same one again — keeps the same help.
 * Safe if both press at the same moment (unique key + ON DUPLICATE KEY).
 */
function emergency_call(array $ride, string $role): array
{
    $col = $role === 'driver' ? 'driver_called_at' : 'passenger_called_at';
    db()->prepare("
        INSERT INTO ride_emergencies (ride_id, driver_id, trip_status, location, $col, help_arrives_at)
        VALUES (?, ?, ?, ?, NOW(), NOW() + INTERVAL ? SECOND)
        ON DUPLICATE KEY UPDATE $col = COALESCE($col, NOW())")
        ->execute([$ride['id'], $ride['driver_id'], $ride['status'], emergency_location($ride),
                   random_int(EMERGENCY_HELP_MIN_SECONDS, EMERGENCY_HELP_MAX_SECONDS)]);
    emergency_end_trip((int)$ride['id']);
    return emergency_for_ride($ride);
}

/** End a live trip because of an emergency: no charge, tagged "Emergency". Does nothing if it already ended. */
function emergency_end_trip(int $rideId): bool
{
    $s = db()->prepare("UPDATE rides SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = 'emergency'
                        WHERE id = ? AND status IN ('accepted','ongoing')");
    $s->execute([$rideId]);
    if (!$s->rowCount()) return false;
    payment_cancel($rideId);   // card / wallet are only charged at the end of a trip, so nothing was taken
    return true;
}

/**
 * The trip this passenger / driver ended with the SOS button in the last EMERGENCY_SHOW_MINUTES (or null),
 * with 'status' set back to the leg it was on (accepted / ongoing) so the trip road and help tracker can
 * still be drawn, and 'emergency_ended' => true.
 */
function emergency_recent_ride(string $viewer, int $userId): ?array
{
    $col = $viewer === 'driver' ? 'r.driver_id' : 'r.passenger_id';
    $s = db()->prepare("
        SELECT r.*, d.name AS driver_name, d.profile_photo AS driver_photo, d.phone AS driver_phone, d.vehicle_model, d.vehicle_color,
               d.plate_no, d.rating AS driver_rating, d.vehicle_type, p.name AS passenger_name, e.trip_status AS sos_trip_status
        FROM rides r
        JOIN ride_emergencies e ON e.ride_id = r.id AND e.driver_id = r.driver_id
        JOIN passengers p ON p.id = r.passenger_id
        LEFT JOIN drivers d ON d.id = r.driver_id
        WHERE $col = ? AND r.cancelled_by = 'emergency' AND r.cancelled_at >= NOW() - INTERVAL " . EMERGENCY_SHOW_MINUTES . " MINUTE
          AND e.{$viewer}_dismissed_at IS NULL
        ORDER BY r.cancelled_at DESC, e.id DESC LIMIT 1");
    $s->execute([$userId]);
    $r = $s->fetch();
    if (!$r) return null;
    $r['ended_status'] = $r['status'];
    $r['status'] = $r['sos_trip_status'];
    $r['emergency_ended'] = true;
    return $r;
}

/**
 * "OK" on the ended-trip card: stop showing this emergency trip to $viewer. The other person
 * still sees it until they press OK too (or EMERGENCY_SHOW_MINUTES pass).
 */
function emergency_dismiss(string $viewer, int $userId, int $rideId): bool
{
    $viewer = $viewer === 'driver' ? 'driver' : 'passenger';
    $s = db()->prepare("UPDATE ride_emergencies e JOIN rides r ON r.id = e.ride_id
                        SET e.{$viewer}_dismissed_at = NOW()
                        WHERE r.id = ? AND r.{$viewer}_id = ? AND r.cancelled_by = 'emergency' AND e.{$viewer}_dismissed_at IS NULL");
    $s->execute([$rideId, $userId]);
    return $s->rowCount() > 0;
}

/** What the page needs to show, from the point of view of $viewer ('passenger' or 'driver'). */
function emergency_view(?array $e, string $viewer): ?array
{
    if (!$e) return null;
    $other = $viewer === 'driver' ? 'passenger' : 'driver';
    $time = fn(?string $dt) => $dt ? date('g:i A', strtotime($dt)) : null;
    return [
        'id'              => (int)$e['id'],
        'location'        => $e['location'],
        'you_called_at'   => $time($e[$viewer . '_called_at']),
        'other_called_at' => $time($e[$other . '_called_at']),
        'seconds_left'    => (int)$e['seconds_left'],
        'help_seconds'    => max(1, (int)$e['help_seconds']),
        'arrives_at'      => $time($e['help_arrives_at']),
    ];
}

/** "Trip ended — emergency" notice shown above the trip road after the SOS button ended a trip. */
function emergency_ended_card(array $ride, string $viewer): string
{
    $who = $viewer === 'driver' ? 'The passenger isn\'t charged and this trip doesn\'t count towards your cancellations.'
                                 : 'You won\'t be charged for this trip.';
    return '<article class="card sos-ended-card" role="status">'
        . '<span class="sos-ended-icon">' . icon('siren', 24) . '</span>'
        . '<div><h2>Trip #' . (int)$ride['id'] . ' ended because of an emergency <span class="badge badge-emergency">Emergency</span></h2>'
        . '<p class="muted">' . e($ride['pickup_address']) . ' → ' . e($ride['dropoff_address']) . '. ' . $who
        . ' Follow the help below.' . ($viewer === 'passenger' ? ' Need anything else? Contact <a class="link" href="' . e(url('passenger/messages.php?support=1&about=' . (int)$ride['id'])) . '">Crab Support</a>.' : '') . '</p></div>'
        // OK: hide this ended trip (only for this person); posts to the page it's on
        . '<form method="post" class="sos-ended-ok">' . csrf_field()
        . '<input type="hidden" name="action" value="sos_dismiss"><input type="hidden" name="ride_id" value="' . (int)$ride['id'] . '">'
        . '<button class="btn btn-primary btn-sm" title="Stop showing this trip">' . icon('check', 15) . ' OK</button></form>'
        . '</article>';
}

/* ---------------------------------------------------------------------------
 * Markup — placed inside the trip road card by trip_road() (includes/trip_road.php)
 * ------------------------------------------------------------------------- */

/** data-* attributes for the trip road card: where to call, who is viewing, and the current state. */
function emergency_attrs(array $ride, string $viewer, ?array $view): string
{
    return ' data-sos-url="' . e(url($viewer . '/emergency.php')) . '"' . (!empty($ride['emergency_ended']) ? ' data-sos-ended' : '')
         . ' data-sos-csrf="' . e(csrf_token()) . '"'
         . ' data-sos-ride="' . (int)$ride['id'] . '"'
         . ' data-sos-viewer="' . e($viewer) . '"'
         . ' data-sos-other="' . ($viewer === 'driver' ? 'Your passenger' : 'Your driver') . '"'
         . ' data-sos-number="' . e(EMERGENCY_NUMBER) . '"'
         . ' data-sos-state="' . e(json_encode($view)) . '"'
         . ($view ? ' data-sos-active="1"' : '');
}

/** The red Emergency button (shown by JS — the pretend call needs it). */
function emergency_button(): string
{
    return '<button type="button" class="btn btn-sos" data-sos-open hidden>' . icon('siren', 17) . ' Emergency</button>';
}

/** Strip shown on the trip card while an emergency is open on this trip. */
function emergency_banner(): string
{
    return '<div class="sos-banner" data-sos-banner hidden>'
        . '<span class="sos-banner-icon">' . icon('siren', 20) . '</span>'
        . '<div class="sos-banner-text"><strong data-sos-banner-title>Emergency — help is on the way</strong><small data-sos-banner-sub></small></div>'
        . '<span class="sos-banner-eta" data-sos-banner-eta aria-hidden="true"></span>'
        . '<button type="button" class="btn btn-sm btn-outline" data-sos-details>Details</button>'
        . '</div>';
}

/** The pop-up: confirm (with countdown) → pretend call → help tracker. Filled in by emergency.js. */
function emergency_dialog(array $ride): string
{
    $n = e(EMERGENCY_NUMBER);
    return '<dialog class="sos-dialog" data-sos-dialog aria-label="Emergency">'
        // 1. Confirm: calls automatically after a short countdown, so it can't be pressed by accident
        . '<section class="sos-step sos-confirm" data-sos-step="confirm">'
        .   '<div class="sos-count" aria-hidden="true"><svg viewBox="0 0 120 120"><circle class="sos-count-track" cx="60" cy="60" r="52"/><circle class="sos-count-ring" data-sos-ring cx="60" cy="60" r="52"/></svg><span data-sos-count>3</span></div>'
        .   '<h2>Call ' . $n . '?</h2>'
        .   '<p class="muted">We\'ll call emergency services and share this trip — where you are, the car and its plate number.</p>'
        .   '<p class="sos-count-text" aria-live="polite">Calling automatically in <strong data-sos-count-text>3</strong> s…</p>'
        .   '<div class="sos-actions"><button type="button" class="btn btn-sos btn-lg" data-sos-call>' . icon('phone', 18) . ' Call ' . $n . ' now</button>'
        .   '<button type="button" class="btn btn-ghost" data-sos-cancel>Cancel — I\'m safe</button></div>'
        . '</section>'
        // 2. The pretend phone call
        . '<section class="sos-step sos-call" data-sos-step="call" hidden>'
        .   '<div class="sos-phone"><div class="sos-avatar">' . icon('phone', 30) . '<span class="sos-wave"></span><span class="sos-wave"></span></div>'
        .   '<strong class="sos-number">' . $n . '</strong><span class="sos-call-status" data-sos-call-status>Calling…</span>'
        .   '<small class="sos-call-sub">Emergency services · Trip #' . (int)$ride['id'] . '</small></div>'
        .   '<ol class="sos-transcript" data-sos-transcript aria-live="polite"></ol>'
        . '</section>'
        // 3. Status (opened from the banner, or when the other person calls)
        . '<section class="sos-step sos-status" data-sos-step="status" hidden>'
        .   '<span class="sos-status-icon">' . icon('siren', 26) . '</span>'
        .   '<h2 data-sos-status-title>Help is on the way</h2>'
        .   '<ul class="sos-log" data-sos-log></ul>'
        . '</section>'
        // Help tracker (shared by the call and status steps)
        . '<div class="sos-help" data-sos-help hidden>'
        .   '<div class="sos-help-row"><span class="sos-help-icon" data-sos-help-icon>' . icon('siren', 20) . '</span>'
        .   '<div class="sos-help-text"><strong data-sos-help-title>Help is on the way</strong><small data-sos-help-place></small></div>'
        .   '<span class="sos-help-eta" data-sos-help-eta></span></div>'
        .   '<div class="sos-help-bar"><span data-sos-help-fill></span></div>'
        .   '<ol class="sos-help-steps"><li data-sos-stage="called">' . $n . ' called</li><li data-sos-stage="sent">Help sent</li><li data-sos-stage="arrived">Help arrived</li></ol>'
        . '</div>'
        . '<div class="sos-foot">'
        .   '<div class="sos-actions" data-sos-foot-actions hidden>'
        .     '<button type="button" class="btn btn-sos" data-sos-again hidden>' . icon('phone', 16) . ' <span data-sos-again-label>Call ' . $n . ' too</span></button>'
        .     '<button type="button" class="btn btn-ghost sos-sound" data-sos-sound aria-pressed="true">' . icon('volume', 16) . icon('volume-off', 16) . ' <span data-sos-sound-label>Sound on</span></button>'
        .     '<button type="button" class="btn btn-outline" data-sos-close>Close</button>'
        .   '</div>'
        .   '<p class="sos-note">' . icon('alert', 14) . ' <span>Simulation for this project — no real emergency service is contacted. In a real emergency, call <strong>' . $n . '</strong> from your phone.</span></p>'
        . '</div>'
        . '</dialog>';
}

/**
 * JSON endpoint used by assets/js/emergency.js (passenger/emergency.php, driver/emergency.php).
 *   GET               → {ride, emergency}   current state, polled every few seconds
 *   POST action=call  → {ride, emergency}   press the button (needs the CSRF token and the trip id)
 */
function emergency_endpoint(string $viewer, ?array $ride, bool $signedIn): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $reply = function (int $code, array $data): void {
        http_response_code($code);
        echo json_encode($data);
        exit;
    };

    if (!$signedIn) $reply(401, ['error' => 'Please sign in again.']);
    if (!emergency_ride_is_live($ride)) $ride = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (($_POST['action'] ?? '') !== 'call') $reply(400, ['error' => 'Unknown action.']);
        if (!$ride || (int)$ride['id'] !== (int)($_POST['ride_id'] ?? 0)) {
            $reply(409, ['error' => 'This trip is no longer active.', 'ride' => $ride ? (int)$ride['id'] : null]);
        }
        $e = emergency_call($ride, $viewer);
    } else {
        $e = $ride ? emergency_for_ride($ride) : null;
    }
    $ended = $e && (!empty($ride['emergency_ended']) || $_SERVER['REQUEST_METHOD'] === 'POST');   // pressing the button ends the trip
    $reply(200, ['ride' => $ride ? (int)$ride['id'] : null, 'status' => $ride['status'] ?? null, 'ended' => $ended,
                 'emergency' => emergency_view($e, $viewer)]);
}
