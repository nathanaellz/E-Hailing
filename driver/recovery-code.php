<?php
/** Shows a new recovery code once: after sign-up, or when made in Settings > Password (includes/recovery_code.php). */
require __DIR__ . '/../includes/driver_auth.php';
require __DIR__ . '/../includes/driver_layout.php';
require __DIR__ . '/../includes/recovery_code.php';
$me = require_driver();
$code = recovery_code_page('driver', (int)$me['id']);

driver_header('Recovery code', 'settings');
echo recovery_code_page_card($code);
driver_footer();
