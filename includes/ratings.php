<?php
/**
 * Ratings & reviews, both ways:
 *  - Passengers rate their driver after a completed trip (rides.rating + optional rides.rating_comment)
 *    → drivers.rating is the average. (rate_ride() in includes/passenger_profile.php)
 *  - Drivers rate their passenger (rides.passenger_rating + optional rides.passenger_rating_comment)
 *    → passengers.rating is the average. (driver_rate_passenger() below)
 *  - Admins read every review on admin/reviews.php.
 */

const REVIEW_MAX = 300;          // characters in a written review
const DRIVER_RATE_DAYS = 7;      // drivers can rate a passenger for this long after the trip

/** Tidy a written review. @return array{0: ?string, 1: ?string} [comment or null, error] */
function clean_review(string $raw): array
{
    $c = trim(preg_replace('/\s+/', ' ', $raw));
    if ($c === '') return [null, null];
    if (mb_strlen($c) > REVIEW_MAX) return [null, 'Keep the review under ' . REVIEW_MAX . ' characters.'];
    return [$c, null];
}

/** ★★★★☆ with a screen-reader label. */
function rating_stars(?int $n): string
{
    if (!$n) return '<span class="muted">—</span>';
    return '<span class="stars" aria-label="' . $n . ' out of 5 stars">' . str_repeat('★', $n) . '<span class="off">' . str_repeat('★', 5 - $n) . '</span></span>';
}

/** "★ 4.6" for an average rating (or "New" when there is none yet). */
function rating_average(?string $avg): string
{
    return $avg !== null ? '<span class="rating">★ ' . e(number_format((float)$avg, 1)) . '</span>' : '<span class="muted small">New</span>';
}

/** The driver rates the passenger of one of their completed trips (once). */
function driver_rate_passenger(int $driverId, int $rideId, int $stars, string $comment = ''): array
{
    if ($stars < 1 || $stars > 5) return [false, 'Choose between 1 and 5 stars.'];
    [$comment, $err] = clean_review($comment);
    if ($err) return [false, $err];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare("UPDATE rides SET passenger_rating = ?, passenger_rating_comment = ?, passenger_rated_at = NOW()
                              WHERE id = ? AND driver_id = ? AND status = 'completed' AND passenger_rating IS NULL
                                AND completed_at >= NOW() - INTERVAL " . DRIVER_RATE_DAYS . " DAY");
        $upd->execute([$stars, $comment, $rideId, $driverId]);
        if ($upd->rowCount() === 0) {
            $pdo->rollBack();
            return [false, 'This trip can\'t be rated (it may already have a rating).'];
        }
        $pdo->prepare("
            UPDATE passengers p
            SET p.updated_at = p.updated_at,   -- a new rating is not a profile edit
                p.rating = (SELECT ROUND(AVG(r.passenger_rating), 2) FROM rides r WHERE r.passenger_id = p.id AND r.passenger_rating IS NOT NULL)
            WHERE p.id = (SELECT passenger_id FROM rides WHERE id = ?)")->execute([$rideId]);
        $pdo->commit();
        return [true, 'Thanks — your rating of the passenger has been saved.'];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** This driver's recent completed trips whose passenger they haven't rated yet. */
function driver_unrated_trips(int $driverId, int $limit = 5): array
{
    $s = db()->prepare("
        SELECT r.id, r.pickup_address, r.dropoff_address, r.completed_at, p.name AS passenger_name, p.profile_photo AS passenger_photo
        FROM rides r JOIN passengers p ON p.id = r.passenger_id
        WHERE r.driver_id = ? AND r.status = 'completed' AND r.passenger_rating IS NULL
          AND r.completed_at >= NOW() - INTERVAL " . DRIVER_RATE_DAYS . " DAY
        ORDER BY r.completed_at DESC LIMIT $limit");
    $s->execute([$driverId]);
    return $s->fetchAll();
}

/** Stars (required) + an optional written review, posting `action` with ride_id / stars / comment. */
function review_form(int $rideId, string $postUrl, string $action, string $label): string
{
    $h = '<form method="post" action="' . e(url($postUrl)) . '" class="review-form">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="ride_id" value="' . $rideId . '">'
        . '<fieldset class="star-input"><legend class="sr-only">' . e($label) . '</legend>';
    for ($i = 5; $i >= 1; $i--) {
        $id = 'rv' . $rideId . 's' . $i;
        $h .= '<input type="radio" name="stars" value="' . $i . '" id="' . $id . '" required><label for="' . $id . '" title="' . $i . ' star' . ($i > 1 ? 's' : '') . '">★</label>';
    }
    return $h . '</fieldset>'
        . '<input type="text" name="comment" maxlength="' . REVIEW_MAX . '" placeholder="Add a short review (optional)" aria-label="Review (optional)" class="review-comment">'
        . '<button class="btn btn-sm btn-primary">Rate</button></form>';
}
