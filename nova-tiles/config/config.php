<?php
/**
 * NOVA TILES — Central configuration
 * ----------------------------------
 * Edit the database credentials and default office details here.
 * Office WhatsApp / phone / email can also be managed from Admin → Settings;
 * values saved there take precedence over the defaults below.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

/* Debug mode — never enable in production */
define('APP_DEBUG', getenv('NOVA_DEBUG') === '1');

date_default_timezone_set('Africa/Nairobi');

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

/* ---------------------------------------------------------------
 * Database connection
 * --------------------------------------------------------------- */
define('DB_HOST', getenv('NOVA_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('NOVA_DB_PORT') ?: '3306');
define('DB_NAME', getenv('NOVA_DB_NAME') ?: 'nova_tiles');
define('DB_USER', getenv('NOVA_DB_USER') ?: 'root');
define('DB_PASS', getenv('NOVA_DB_PASS') !== false ? (string) getenv('NOVA_DB_PASS') : '');

/* ---------------------------------------------------------------
 * Default office contact details
 * ---------------------------------------------------------------
 * IMPORTANT: Do not invent a phone number. Enter the official
 * NOVA TILES office WhatsApp number in full international format
 * without the plus sign, for example: 254712345678
 * Leaving it empty disables WhatsApp ordering until it is set
 * in Admin → Settings.
 */
define('WHATSAPP_OFFICE_NUMBER', getenv('NOVA_WHATSAPP') ?: '254793947137');
define('OFFICE_PHONE_NUMBER', getenv('NOVA_PHONE') ?: '0793947137');
define('OFFICE_EMAIL', getenv('NOVA_EMAIL') ?: '');
define('OFFICE_ADDRESS', 'Ruiru, Kiambu County, Kenya');
define('WHATSAPP_DEFAULT_GREETING', 'Hello NOVA TILES, I would like to make an enquiry about your interior finishing products.');

/* ---------------------------------------------------------------
 * Application settings
 * --------------------------------------------------------------- */
define('APP_NAME', 'NOVA TILES');
define('SESSION_NAME', 'nova_tiles_session');
define('MAX_IMAGE_BYTES', 4 * 1024 * 1024);
define('CART_STORAGE_KEY', 'nova_tiles_cart_v1');
