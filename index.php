<?php
/**
 * Crab — landing page / About Us. The first page anyone sees when they open the system.
 * "Log in" goes to login.php (one sign-in form for passengers, drivers and admins);
 * "Register" offers the passenger and driver sign-up pages.
 * The numbers in the stats band are read live from the database.
 */
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/ui.php';
require __DIR__ . '/includes/locations.php';
require __DIR__ . '/includes/trip_road.php';         // the top-down car drawing for the trip card
require_once __DIR__ . '/includes/commission.php';   // the current commission, for "Drive with Crab"

$stats = ['drivers' => 0, 'rides' => 0, 'rating' => null];
try {
    $stats = db()->query(
        "SELECT (SELECT COUNT(*) FROM drivers WHERE status = 'approved')                 AS drivers,
                (SELECT COUNT(*) FROM rides   WHERE status = 'completed')                AS rides,
                (SELECT ROUND(AVG(rating), 1) FROM rides WHERE rating IS NOT NULL)       AS rating"
    )->fetch();
} catch (PDOException $e) {
    // the landing page still works without the numbers
}

/** States for the "Where we drive" cards: Peninsular Malaysia and East Malaysia (Borneo). */
$regions = [
    ['title' => 'Peninsular Malaysia', 'text' => 'From Perlis to Johor, including Kuala Lumpur, Putrajaya, Penang and Langkawi.',
     'states' => array_keys(array_filter(STATES, fn($s) => $s['land'] === 'peninsular'))],
    ['title' => 'East Malaysia', 'text' => 'Sabah, Sarawak and Labuan on Borneo, from Kota Kinabalu to Kuching.',
     'states' => array_keys(array_filter(STATES, fn($s) => $s['land'] !== 'peninsular'))],
];

$rideIcons = ['car' => 'rides', 'premium' => 'star', 'bike' => 'navigate'];
$year = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?> · Rides across Malaysia</title>
    <meta name="description" content="Crab is a Malaysian e-hailing service — safe, affordable rides in every state of Malaysia with verified local drivers.">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <?= theme_head() ?>
    <script>document.documentElement.classList.add('reveal-on');   /* scroll animations (assets/js/landing.js); without JS everything just shows */</script>
</head>
<body class="landing">
    <header class="landing-nav">
        <div class="landing-wrap landing-nav-inner">
            <a class="landing-logo" href="<?= e(url('index.php')) ?>" aria-label="Crab home"><?= crab_logo(34) ?><span>crab</span></a>
            <nav class="landing-links" aria-label="Sections">
                <a href="#about">About us</a>
                <a href="#services">Rides</a>
                <a href="#safety">Safety</a>
                <a href="#cities">Cities</a>
                <a href="#drive">Drive with us</a>
            </nav>
            <div class="landing-actions">
                <?= theme_toggle() ?>
                <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>">Log in</a>
                <details class="register-menu">
                    <summary class="btn btn-primary">Register</summary>
                    <div class="register-pop" role="menu">
                        <a role="menuitem" href="<?= e(url('passenger/register.php')) ?>">
                            <span class="account-icon"><?= icon('user', 18) ?></span>
                            <span><strong>Ride with Crab</strong><small>Create a passenger account</small></span>
                        </a>
                        <a role="menuitem" href="<?= e(url('driver/register.php')) ?>">
                            <span class="account-icon"><?= icon('rides', 18) ?></span>
                            <span><strong>Drive with Crab</strong><small>Apply to become a driver</small></span>
                        </a>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main>
        <!-- Hero: two photos crossfade behind the headline (assets/img/hero-*.jpg) -->
        <section class="landing-hero">
            <div class="hero-slides" aria-hidden="true">
                <div class="hero-slide s1" style="background-image: url('<?= e(asset('assets/img/hero-ride.jpg')) ?>')"></div>
                <div class="hero-slide s2" style="background-image: url('<?= e(asset('assets/img/hero-driver.jpg')) ?>')"></div>
                <div class="hero-shade"></div>
            </div>
            <div class="landing-wrap hero-inner">
                <div class="hero-copy">
                    <span class="eyebrow">Made in Malaysia, for Malaysians</span>
                    <h1>Get there,<br>the <em>Crab</em> way.</h1>
                    <p class="lead">Safe, affordable rides anywhere in Malaysia, from Perlis to Sabah, with verified local drivers you can see, track and rate.</p>
                    <div class="hero-ctas">
                        <a class="btn btn-primary btn-lg" href="<?= e(url('passenger/register.php')) ?>">Book your first ride <?= icon('arrow', 18) ?></a>
                        <a class="btn btn-outline-light btn-lg" href="<?= e(url('driver/register.php')) ?>">Become a driver</a>
                    </div>
                    <ul class="hero-badges">
                        <li><?= icon('check', 15) ?> Verified drivers</li>
                        <li><?= icon('siren', 15) ?> SOS in every trip</li>
                        <li><?= icon('star', 15) ?> Rated every ride</li>
                    </ul>
                    <p class="hero-note small">Already with us? <a class="link" href="<?= e(url('login.php')) ?>">Log in</a></p>
                </div>
            </div>
            <div class="hero-dots" aria-hidden="true"><span></span><span></span></div>
        </section>

        <!-- Live numbers -->
        <section class="landing-stats" aria-label="Crab in numbers">
            <div class="landing-wrap stats-grid">
                <div><strong><?= count(STATES) ?></strong><span>states &amp; territories</span></div>
                <div><strong><?= number_format((int)$stats['drivers']) ?></strong><span>verified drivers</span></div>
                <div><strong><?= number_format((int)$stats['rides']) ?></strong><span>trips completed</span></div>
                <div><strong><?= $stats['rating'] !== null ? e(number_format((float)$stats['rating'], 1)) . ' ★' : '—' ?></strong><span>average trip rating</span></div>
            </div>
        </section>

        <!-- About us -->
        <section id="about" class="landing-section">
            <div class="landing-wrap about-grid">
                <div>
                    <span class="eyebrow">About us</span>
                    <h2>Rides that feel local, because they are.</h2>
                    <p>Crab started with a simple idea: getting around a Malaysian city shouldn't mean haggling over fares, waiting without knowing when your ride will come, or getting into a car you know nothing about.</p>
                    <p>So we built an e-hailing service around three promises: <strong>you always know the price before you ride</strong>, <strong>you always know who's driving you</strong>, and <strong>help is one tap away</strong> if anything goes wrong. Every Crab driver is a local who has been checked by our team, and every ride can be tracked from pick-up to drop-off.</p>
                    <p>Today Crab connects passengers and drivers in all 13 states and 3 federal territories, from the peninsula to Borneo.</p>
                </div>
                <div class="mission-cards">
                    <article>
                        <span class="m-icon"><?= icon('flag', 20) ?></span>
                        <h3>Our mission</h3>
                        <p>Make every trip safe, fairly priced and stress-free, for passengers and for the drivers who earn a living with us.</p>
                    </article>
                    <article>
                        <span class="m-icon"><?= icon('navigate', 20) ?></span>
                        <h3>Our vision</h3>
                        <p>To be the ride Malaysians trust first, in every city we serve, from the peninsula to Borneo.</p>
                    </article>
                    <article>
                        <span class="m-icon"><?= icon('users', 20) ?></span>
                        <h3>Our values</h3>
                        <ul>
                            <li>Safety before speed</li>
                            <li>Honest, upfront fares</li>
                            <li>Fair earnings for drivers</li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <!-- Ride types -->
        <section id="services" class="landing-section alt">
            <div class="landing-wrap">
                <div class="section-head">
                    <span class="eyebrow">Our rides</span>
                    <h2>A ride for every trip</h2>
                    <p class="muted">Prices are shown before you book: a base fare plus a rate per kilometre. No surge surprises.</p>
                </div>
                <div class="ride-cards">
                    <?php foreach (FARES as $type => $f): ?>
                        <article class="ride-card">
                            <span class="ride-icon"><?= icon($rideIcons[$type] ?? 'rides', 26) ?></span>
                            <h3><?= e($f['label']) ?></h3>
                            <p class="muted"><?= e($f['desc']) ?> · <?= e($f['seats']) ?></p>
                            <dl>
                                <div><dt>Base fare</dt><dd><?= e(money($f['base'])) ?></dd></div>
                                <div><dt>Per km</dt><dd><?= e(money($f['per_km'])) ?></dd></div>
                            </dl>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="pay-row">
                    <span><?= icon('money', 18) ?> Cash</span>
                    <span><?= icon('wallet', 18) ?> Card</span>
                    <span><?= icon('bank', 18) ?> CrabPay wallet: top up by online banking or e-wallet</span>
                    <span><?= icon('tag', 18) ?> Promo vouchers</span>
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section class="landing-section">
            <div class="landing-wrap">
                <div class="section-head">
                    <span class="eyebrow">How it works</span>
                    <h2>From tap to destination in four steps</h2>
                </div>
                <div class="how-grid">
                    <ol class="steps">
                        <li><span class="step-no">1</span><h3>Set your trip</h3><p class="muted">Pick a spot on the map, use your current location, or choose one of your saved places.</p></li>
                        <li><span class="step-no">2</span><h3>See the price</h3><p class="muted">Compare Car, Premium and Bike, apply a voucher, and choose how to pay.</p></li>
                        <li><span class="step-no">3</span><h3>Meet your driver</h3><p class="muted">See their photo, car and plate, follow them on the way, and chat in the app.</p></li>
                        <li><span class="step-no">4</span><h3>Ride &amp; rate</h3><p class="muted">Track the trip live, pay automatically, and rate your driver when you arrive.</p></li>
                    </ol>
                    <!-- A small "trip card" illustration built in HTML, so it follows the light/dark theme -->
                    <div class="how-visual" aria-hidden="true">
                        <div class="trip-mock">
                            <div class="trip-mock-head">
                                <span class="trip-mock-dot"></span> Your driver is on the way
                                <span class="trip-mock-eta">4 min</span>
                            </div>
                            <svg class="trip-mock-road" viewBox="0 0 320 70" aria-hidden="true">
                                <defs><clipPath id="mock-road-clip"><rect width="320" height="70" rx="12"/></clipPath></defs>
                                <g clip-path="url(#mock-road-clip)">
                                    <rect class="mr-kerb" width="320" height="70"/>
                                    <rect class="mr-asphalt" y="9" width="320" height="52"/>
                                    <line class="mr-edge" x1="0" y1="12" x2="320" y2="12"/><line class="mr-edge" x1="0" y1="58" x2="320" y2="58"/>
                                    <line class="mr-centre" x1="-6" y1="35" x2="326" y2="35"/>
                                    <rect class="mr-bay" x="256" y="38" width="52" height="18" rx="3"/>
                                    <text class="mr-bay-text" x="282" y="50" text-anchor="middle">PICK-UP</text>
                                    <g class="mr-car"><g transform="scale(.74)" style="--car: #C3C8CE"><?= trip_road_car_svg() ?></g></g>
                                </g>
                            </svg>
                            <ol class="trip-mock-route">
                                <li><span class="pt from"></span><div><small>Pick-up</small>KL Sentral</div></li>
                                <li><span class="pt to"></span><div><small>Destination</small>Pavilion Kuala Lumpur</div></li>
                            </ol>
                            <div class="trip-mock-driver">
                                <span class="avatar">AR</span>
                                <div><strong>Ahmad R.</strong><small><?= icon('star', 12) ?> 4.9 · Perodua Myvi · Silver</small></div>
                                <span class="plate">WXY 4821</span>
                            </div>
                            <div class="trip-mock-foot"><span>Crab Car · CrabPay</span><strong><?= e(CURRENCY) ?> 12.40</strong></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Safety -->
        <section id="safety" class="landing-section dark-band">
            <div class="landing-wrap safety-grid">
                <div>
                    <span class="eyebrow light">Safety</span>
                    <h2>Your safety is built into every trip</h2>
                    <p>We check drivers before they ever take a ride, and we stay with you during the trip.</p>
                </div>
                <ul class="safety-list">
                    <li><span><?= icon('id', 20) ?></span><div><strong>Every driver is checked</strong>Driving licence, PSV licence, medical check-up and PUSPAKOM vehicle inspection, all reviewed by our team before approval.</div></li>
                    <li><span><?= icon('user', 20) ?></span><div><strong>Know who's coming</strong>Your driver's name, photo, car model, colour and plate number are shown before pick-up.</div></li>
                    <li><span><?= icon('siren', 20) ?></span><div><strong>Emergency button</strong>Passengers and drivers can call for help from the trip screen and see when help is on the way.</div></li>
                    <li><span><?= icon('star', 20) ?></span><div><strong>Two-way ratings</strong>Every trip is rated, and our admins review drivers and passengers who don't follow the rules.</div></li>
                </ul>
            </div>
        </section>

        <!-- Cities -->
        <section id="cities" class="landing-section">
            <div class="landing-wrap">
                <div class="section-head">
                    <span class="eyebrow">Where we drive</span>
                    <h2>Anywhere in Malaysia</h2>
                    <p class="muted">Book a ride in any state. Trips can cross state borders, up to <?= MAX_TRIP_KM ?> km, as long as you don't need to cross the sea.</p>
                </div>
                <div class="city-cards">
                    <?php foreach ($regions as $i => $region): ?>
                        <article class="city-card">
                            <div class="city-top"><?= icon('pin', 20) ?><h3><?= e($region['title']) ?></h3><span class="city-count"><?= count($region['states']) ?></span></div>
                            <p class="muted"><?= e($region['text']) ?></p>
                            <div class="place-tags">
                                <?php foreach ($region['states'] as $key): ?><span><?= e(STATES[$key]['label']) ?></span><?php endforeach; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Drive with Crab -->
        <section id="drive" class="landing-section alt">
            <div class="landing-wrap drive-grid">
                <div>
                    <span class="eyebrow">Drive with Crab</span>
                    <h2>Earn on your own schedule</h2>
                    <p>Drive in your own state: you get ride requests that start there. Go online when it suits you, accept the requests you want, and keep track of every ringgit in your earnings dashboard. You keep <?= e(format_rate(100 - commission_rate())) ?> of every fare (Crab's fee is <?= e(format_rate(commission_rate())) ?>), and when a passenger uses a voucher, Crab pays the discount — not you.</p>
                    <a class="btn btn-primary btn-lg" href="<?= e(url('driver/register.php')) ?>">Apply to drive <?= icon('arrow', 18) ?></a>
                </div>
                <div class="req-card">
                    <h3>What you'll need</h3>
                    <ul>
                        <li><?= icon('check', 18) ?> Aged 21 or above, with a MyKad</li>
                        <li><?= icon('check', 18) ?> A valid driving licence and PSV licence</li>
                        <li><?= icon('check', 18) ?> A recent medical check-up report</li>
                        <li><?= icon('check', 18) ?> A car or bike that passed PUSPAKOM inspection</li>
                        <li><?= icon('check', 18) ?> Photos of your vehicle</li>
                    </ul>
                    <p class="small muted">Our team usually reviews new applications within a few working days.</p>
                </div>
            </div>
        </section>

        <!-- Final call to action -->
        <section class="landing-cta">
            <div class="landing-wrap cta-inner">
                <h2>Ready to ride?</h2>
                <p>Create an account in a minute and book your first Crab today.</p>
                <div class="hero-ctas">
                    <a class="btn btn-light btn-lg" href="<?= e(url('passenger/register.php')) ?>">Sign up to ride</a>
                    <a class="btn btn-outline-light btn-lg" href="<?= e(url('login.php')) ?>">Log in</a>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-wrap footer-grid">
            <div>
                <a class="landing-logo" href="<?= e(url('index.php')) ?>"><?= crab_logo(28) ?><span>crab</span></a>
                <p class="small muted">Safe, affordable e-hailing across Malaysia.</p>
            </div>
            <nav aria-label="Footer">
                <strong>Company</strong>
                <a href="#about">About us</a>
                <a href="#safety">Safety</a>
                <a href="#cities">Cities</a>
                <a href="<?= e(url('terms.php')) ?>">Terms of use</a>
                <a href="<?= e(url('terms.php#privacy')) ?>">Privacy policy</a>
            </nav>
            <nav aria-label="Get started">
                <strong>Get started</strong>
                <a href="<?= e(url('passenger/register.php')) ?>">Ride with Crab</a>
                <a href="<?= e(url('driver/register.php')) ?>">Drive with Crab</a>
                <a href="<?= e(url('login.php')) ?>">Log in</a>
            </nav>
        </div>
        <div class="landing-wrap footer-bottom small muted">© <?= e($year) ?> Crab · An e-hailing school project</div>
    </footer>

<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
<script src="<?= e(asset('assets/js/landing.js')) ?>"></script>
</body>
</html>
