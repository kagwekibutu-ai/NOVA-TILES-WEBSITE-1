<?php
/**
 * Copy this file to config.local.php in the same folder and fill in the
 * database details from your hosting control panel.
 * config.local.php is ignored by Git so credentials are never committed.
 */

declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

// Optional overrides
// define('WHATSAPP_OFFICE_NUMBER', '254793947137');
// define('OFFICE_PHONE_NUMBER', '0793947137');
// define('OFFICE_EMAIL', '');
// define('OFFICE_ADDRESS', 'Ruiru, Kiambu County, Kenya');
// define('APP_DEBUG', false);
