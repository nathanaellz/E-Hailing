<?php
/**
 * Terms of use, driver terms and privacy policy (public). Linked from the sign-up pages and the landing page footer.
 */
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/booking.php';          // trip rules and the current commission
require_once __DIR__ . '/includes/driver_profile.php';   // MIN_DRIVER_AGE, MAX_VEHICLE_AGE

try {
    $rate = format_rate(commission_rate());
} catch (PDOException $e) {
    $rate = format_rate(COMMISSION_DEFAULT);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terms &amp; privacy · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
    <?= theme_head() ?>
</head>
<body class="landing">
    <header class="landing-nav">
        <div class="landing-wrap landing-nav-inner">
            <a class="landing-logo" href="<?= e(url('index.php')) ?>" aria-label="Crab home"><?= crab_logo(34) ?><span>crab</span></a>
            <div class="landing-actions">
                <?= theme_toggle() ?>
                <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>">Log in</a>
            </div>
        </div>
    </header>

    <main class="landing-wrap legal">
        <h1>Terms &amp; privacy</h1>
        <p class="muted">Last updated 17 December 2026. Crab is a school project: payments, SMS codes and emergency calls are simulated.</p>
        <nav class="legal-nav" aria-label="On this page">
            <a class="btn btn-outline btn-sm" href="#terms">Terms of use</a>
            <a class="btn btn-outline btn-sm" href="#drivers">Driver terms</a>
            <a class="btn btn-outline btn-sm" href="#privacy">Privacy policy</a>
        </nav>

        <h2 id="terms">Terms of use</h2>
        <h3>Your account</h3>
        <ul>
            <li>Give your real name, email and mobile number, and keep them up to date.</li>
            <li>Keep your password, recovery code and any code we send you to yourself. Crab staff will never ask you for them.</li>
        </ul>
        <h3>Trips and fares</h3>
        <ul>
            <li>You see the fare before you book: a base fare plus a charge for each kilometre. Distances and travel times are estimates.</li>
            <li>Trips can be up to <?= MAX_TRIP_KM ?> km within Malaysia and can't cross the sea.</li>
            <li>If no driver accepts within <?= REQUEST_TIMEOUT_MINUTES ?> minutes, the request is cancelled and you aren't charged.</li>
            <li>You can cancel for free until the driver starts the trip. We ask for a reason so we can improve the service.</li>
            <li>Cash is paid to the driver at the end. Cards and the CrabPay wallet are charged when the trip ends.</li>
        </ul>
        <h3>Safety and behaviour</h3>
        <ul>
            <li>Check the driver's photo and plate number before you get in, and wear your seat belt.</li>
            <li>Treat each other with respect, in the car, in chat and in reviews.</li>
            <li>The Emergency button ends the trip with no charge. Use it only in a real emergency. Misusing it, for example to avoid paying, can lead to your account being suspended.</li>
        </ul>

        <h2 id="drivers">Driver terms</h2>
        <ul>
            <li>You must be at least <?= MIN_DRIVER_AGE ?> years old, with a valid driving licence and PSV licence.</li>
            <li>Your vehicle must be no more than <?= MAX_VEHICLE_AGE ?> years old, with a valid PUSPAKOM inspection certificate.</li>
            <li>You must be fit to drive, shown by a medical report from a registered doctor.</li>
            <li>The details and documents you give must be true. An admin checks them before you can drive, and again when you change your identity, licence or vehicle details.</li>
            <li>Crab keeps a commission on each completed fare, currently <?= e($rate) ?>. The rate that applies when a trip is completed is saved with that trip.</li>
            <li>Crab can suspend a driver who puts passengers at risk or breaks these terms.</li>
        </ul>

        <h2 id="privacy">Privacy policy</h2>
        <p>This notice explains how Crab handles your personal data, following the principles of Malaysia's Personal Data Protection Act 2010 (PDPA).</p>
        <h3>What we collect</h3>
        <ul>
            <li><strong>Everyone:</strong> name, email, mobile number, state and profile photo, plus an emergency contact if you add one. Please tell that person you've given us their details.</li>
            <li><strong>Passengers:</strong> IC number, date of birth, gender if you give it, saved places, trips, ratings, payment history, and the brand, last 4 digits and expiry date of saved cards. We never store a full card number or CVV.</li>
            <li><strong>Drivers:</strong> IC number, date of birth, gender, address, licence and vehicle details, car photos, and your PUSPAKOM, medical and PSV documents.</li>
            <li><strong>Messages:</strong> chats between passengers and drivers, and with Crab Support.</li>
        </ul>
        <h3>Why we use it</h3>
        <p>To run your account, match trips, work out fares, check that drivers are qualified, answer support questions and keep people safe.</p>
        <h3>Who can see it</h3>
        <ul>
            <li>On a trip, your driver sees your name, photo, phone number, rating, pick-up and destination. You see your driver's name, photo, phone number, rating, vehicle and plate number. Neither of you sees the other's IC number.</li>
            <li>Crab admins can see accounts, trips, driver documents and trip chats, to review drivers and handle complaints.</li>
            <li>The booking map and place search come from OpenStreetMap, which receives the places you search for and the points you choose on the map.</li>
            <li>We only read your device's location when you press “Use my current location”.</li>
            <li>We don't sell your data or use it for advertising.</li>
        </ul>
        <h3>How we protect it</h3>
        <p>Passwords and recovery codes are stored as one-way hashes. Passengers, drivers and admins sign in separately and only see the pages meant for them.</p>
        <h3>Your rights</h3>
        <p>You can see and correct most of your details under Settings. You can also ask for a copy of your data, ask us to correct it, or withdraw your consent and ask us to close your account. Passengers can do this through <strong>Messages &gt; Crab Support</strong>; drivers can ask the Crab admin team.</p>
    </main>

    <footer class="landing-footer">
        <div class="landing-wrap small muted">© <?= e(date('Y')) ?> Crab · An e-hailing school project</div>
    </footer>
<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
</body>
</html>
