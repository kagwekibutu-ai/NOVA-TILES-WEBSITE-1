<?php
/**
 * NOVA TILES — Central configuration
 * ----------------------------------
 * Database credentials can be supplied through environment variables
 * (NOVA_DB_HOST, NOVA_DB_PORT, NOVA_DB_NAME, NOVA_DB_USER, NOVA_DB_PASS) or by
 * creating config.local.php in this folder (see config.example.php).
 * Office WhatsApp / phone / email can also be managed from Admin → Settings;
 * values saved there take precedence over the defaults below.
 */

declare(strict_types=1);

$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

$defaults = [
    'APP_ROOT' => dirname(__DIR__),
    'APP_DEBUG' => getenv('NOVA_DEBUG') === '1',
    'DB_HOST' => getenv('NOVA_DB_HOST') ?: '127.0.0.1',
    'DB_PORT' => getenv('NOVA_DB_PORT') ?: '3306',
    'DB_NAME' => getenv('NOVA_DB_NAME') ?: 'nova_tiles',
    'DB_USER' => getenv('NOVA_DB_USER') ?: 'root',
    'DB_PASS' => getenv('NOVA_DB_PASS') !== false ? (string) getenv('NOVA_DB_PASS') : '',
    'WHATSAPP_OFFICE_NUMBER' => getenv('NOVA_WHATSAPP') ?: '254793947137',
    'OFFICE_PHONE_NUMBER' => getenv('NOVA_PHONE') ?: '0793947137',
    'OFFICE_EMAIL' => getenv('NOVA_EMAIL') ?: '',
    'OFFICE_ADDRESS' => getenv('NOVA_ADDRESS') ?: 'Ruiru, Kiambu County, Kenya',
    'WHATSAPP_DEFAULT_GREETING' => 'Hello NOVA TILES, I would like to make an enquiry about your interior finishing products.',
    'APP_NAME' => 'NOVA TILES',
    'SESSION_NAME' => 'nova_tiles_session',
    'MAX_IMAGE_BYTES' => 4 * 1024 * 1024,
    'CART_STORAGE_KEY' => 'nova_tiles_cart_v1',
];

foreach ($defaults as $name => $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}

unset($localConfig, $defaults, $name, $value);

date_default_timezone_set('Africa/Nairobi');

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
