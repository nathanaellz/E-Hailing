<?php
/** Shows a new recovery code once: after sign-up, or when made in Settings > Password (includes/recovery_code.php). */
require __DIR__ . '/../includes/passenger_auth.php';
require __DIR__ . '/../includes/passenger_layout.php';
require __DIR__ . '/../includes/recovery_code.php';
$me = require_passenger();
$code = recovery_code_page('passenger', (int)$me['id']);

passenger_header('Recovery code', 'settings');
echo recovery_code_page_card($code);
passenger_footer();
