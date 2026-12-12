<?php
/**
 * Admin → Reviews: every rating, both ways.
 *  - "Of drivers":    passengers rating their driver after a trip (rides.rating + rating_comment)
 *  - "Of passengers": drivers rating their passenger (rides.passenger_rating + passenger_rating_comment)
 *  Filters: stars (or low ratings), written reviews only, and a search on names / emails / trip number.
 */
require __DIR__ . '/../includes/admin_auth.php';
require __DIR__ . '/../includes/admin_layout.php';
require __DIR__ . '/../includes/ratings.php';
require_admin();
$pdo = db();

$abouts = ['all' => 'All reviews', 'driver' => 'Of drivers', 'passenger' => 'Of passengers'];
$about = $_GET['about'] ?? 'all';
if (!isset($abouts[$about])) $about = 'all';
$starsFilter = (string)($_GET['stars'] ?? '');
if (!in_array($starsFilter, ['', '5', '4', '3', '2', '1', 'low'], true)) $starsFilter = '';
$written = !empty($_GET['written']);
$q = trim((string)($_GET['q'] ?? ''));

/* ---------- Both directions as one list ---------- */
$union = "
    SELECT 'driver' AS about, r.id AS ride_id, r.rating AS stars, r.rating_comment AS comment, COALESCE(r.rated_at, r.completed_at) AS at,
           'passenger' AS by_role, p.id AS by_id, p.name AS by_name, p.email AS by_email, p.profile_photo AS by_photo,
           d.id AS of_id, d.name AS of_name, d.email AS of_email, d.profile_photo AS of_photo
    FROM rides r JOIN passengers p ON p.id = r.passenger_id JOIN drivers d ON d.id = r.driver_id
    WHERE r.rating IS NOT NULL
    UNION ALL
    SELECT 'passenger', r.id, r.passenger_rating, r.passenger_rating_comment, COALESCE(r.passenger_rated_at, r.completed_at),
           'driver', d.id, d.name, d.email, d.profile_photo,
           p.id, p.name, p.email, p.profile_photo
    FROM rides r JOIN passengers p ON p.id = r.passenger_id JOIN drivers d ON d.id = r.driver_id
    WHERE r.passenger_rating IS NOT NULL";

$where = [];
$params = [];
if ($about !== 'all') { $where[] = 'v.about = ?'; $params[] = $about; }
if ($starsFilter === 'low') $where[] = 'v.stars <= 2';
elseif ($starsFilter !== '') { $where[] = 'v.stars = ?'; $params[] = (int)$starsFilter; }
if ($written) $where[] = "v.comment IS NOT NULL AND v.comment <> ''";
if ($q !== '') {
    $where[] = '(v.by_name LIKE ? OR v.by_email LIKE ? OR v.of_name LIKE ? OR v.of_email LIKE ? OR v.comment LIKE ? OR v.ride_id = ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%", (int)ltrim($q, '#'));
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = $pdo->prepare("SELECT COUNT(*) FROM ($union) v $whereSql");
$total->execute($params);
[$page, $perPage, $offset, $pages] = paginate((int)$total->fetchColumn(), 20);
$s = $pdo->prepare("SELECT v.* FROM ($union) v $whereSql ORDER BY v.at DESC, v.ride_id DESC LIMIT $perPage OFFSET $offset");
$s->execute($params);
$reviews = $s->fetchAll();

/* ---------- Summary ---------- */
$sum = $pdo->query("
    SELECT ROUND(AVG(rating), 2) AS driver_avg, COUNT(rating) AS driver_n,
           ROUND(AVG(passenger_rating), 2) AS passenger_avg, COUNT(passenger_rating) AS passenger_n,
           SUM(rating IS NOT NULL AND COALESCE(rated_at, completed_at) >= NOW() - INTERVAL 30 DAY)
             + SUM(passenger_rating IS NOT NULL AND COALESCE(passenger_rated_at, completed_at) >= NOW() - INTERVAL 30 DAY) AS recent,
           SUM(rating <= 2 AND COALESCE(rated_at, completed_at) >= NOW() - INTERVAL 30 DAY)
             + SUM(passenger_rating <= 2 AND COALESCE(passenger_rated_at, completed_at) >= NOW() - INTERVAL 30 DAY) AS low
    FROM rides")->fetch();

$profile = fn(string $role, int $id) => url('admin/' . $role . '.php?id=' . $id);
admin_header('Reviews', 'reviews');
?>

<section class="kpis">
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Drivers' average</span><span class="kpi-icon"><?= icon('driver') ?></span></div>
        <div class="kpi-value"><?= $sum['driver_avg'] !== null ? e(number_format((float)$sum['driver_avg'], 2)) . ' ★' : '—' ?></div>
        <span class="delta"><?= (int)$sum['driver_n'] ?> ratings from passengers</span>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Passengers' average</span><span class="kpi-icon"><?= icon('users') ?></span></div>
        <div class="kpi-value"><?= $sum['passenger_avg'] !== null ? e(number_format((float)$sum['passenger_avg'], 2)) . ' ★' : '—' ?></div>
        <span class="delta"><?= (int)$sum['passenger_n'] ?> ratings from drivers</span>
    </article>
    <article class="kpi">
        <div class="kpi-top"><span class="kpi-label">Reviews · 30 days</span><span class="kpi-icon"><?= icon('star') ?></span></div>
        <div class="kpi-value"><?= (int)$sum['recent'] ?></div>
        <span class="delta">Both directions</span>
    </article>
    <a class="kpi kpi-link-card" href="<?= e(query_with(['stars' => 'low', 'page' => null])) ?>">
        <div class="kpi-top"><span class="kpi-label">Low ratings · 30 days</span><span class="kpi-icon"><?= icon('alert') ?></span></div>
        <div class="kpi-value"><?= (int)$sum['low'] ?></div>
        <span class="delta">1–2 stars · tap to see them</span>
    </a>
</section>

<div class="toolbar">
    <nav class="tabs" aria-label="Whose reviews">
        <?php foreach ($abouts as $key => $label): ?>
            <a href="<?= e(query_with(['about' => $key === 'all' ? null : $key, 'page' => null])) ?>" class="tab<?= $about === $key ? ' active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="filters" method="get">
        <?php if ($about !== 'all'): ?><input type="hidden" name="about" value="<?= e($about) ?>"><?php endif; ?>
        <select name="stars" aria-label="Stars" onchange="this.form.submit()" class="select-sm">
            <option value="">Any rating</option>
            <option value="low"<?= $starsFilter === 'low' ? ' selected' : '' ?>>Low (1–2 ★)</option>
            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"<?= $starsFilter === (string)$i ? ' selected' : '' ?>><?= $i ?> ★</option><?php endfor; ?>
        </select>
        <label class="check small"><input type="checkbox" name="written" value="1"<?= $written ? ' checked' : '' ?> onchange="this.form.submit()"><span>With a written review</span></label>
        <div class="search">
            <?= icon('search', 18) ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email, review or trip #" aria-label="Search reviews">
        </div>
    </form>
</div>

<article class="card flush">
    <?php if (!$reviews): ?>
        <p class="empty">No reviews match these filters.</p>
    <?php else: ?>
        <ul class="review-list">
            <?php foreach ($reviews as $rv): ?>
                <li class="review<?= (int)$rv['stars'] <= 2 ? ' low' : '' ?>">
                    <div class="review-head">
                        <?= rating_stars((int)$rv['stars']) ?>
                        <span class="badge <?= $rv['about'] === 'driver' ? 'badge-of-driver' : 'badge-of-passenger' ?>"><?= $rv['about'] === 'driver' ? 'Of a driver' : 'Of a passenger' ?></span>
                        <a class="link small mono" href="<?= e(url('admin/ride.php?id=' . $rv['ride_id'])) ?>">Trip #<?= (int)$rv['ride_id'] ?></a>
                        <small class="muted review-date"><?= e(fmt_datetime($rv['at'], 'd M Y, g:i A')) ?></small>
                    </div>
                    <p class="review-text<?= $rv['comment'] ? '' : ' none' ?>"><?= $rv['comment'] ? '“' . e($rv['comment']) . '”' : 'No written review' ?></p>
                    <div class="review-people">
                        <a class="person-mini" href="<?= e($profile($rv['by_role'], (int)$rv['by_id'])) ?>"><?= avatar($rv['by_name'], $rv['by_photo'], 'sm') ?><span><?= e($rv['by_name']) ?><small><?= $rv['by_role'] === 'passenger' ? 'Passenger' : 'Driver' ?></small></span></a>
                        <span class="review-arrow" aria-label="rated"><?= icon('arrow', 14) ?></span>
                        <a class="person-mini" href="<?= e($profile($rv['about'], (int)$rv['of_id'])) ?>"><?= avatar($rv['of_name'], $rv['of_photo'], 'sm') ?><span><?= e($rv['of_name']) ?><small><?= $rv['about'] === 'driver' ? 'Driver' : 'Passenger' ?></small></span></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</article>
<?= render_pagination($page, $pages) ?>

<?php admin_footer(); ?>
