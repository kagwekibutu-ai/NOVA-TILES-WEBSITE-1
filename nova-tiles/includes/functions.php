<?php
/**
 * Shared helper functions for the NOVA TILES storefront and admin.
 */

declare(strict_types=1);

/* =============================================================
 * Output, URLs and input
 * ============================================================= */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * URL path of the application root (works in a sub-folder).
 */
function app_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = str_replace('\\', '/', dirname($script));
    $dir = rtrim($dir, '/');
    $dir = preg_replace('#/(admin|api)$#', '', $dir) ?? '';

    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }

    return $base = $dir;
}

function url(string $path = ''): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $path = ltrim($path, '/');
    $base = app_base_path();
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Trim, remove control characters and limit length of a user input value.
 */
function clean_input($value, int $max = 255): string
{
    if (!is_scalar($value)) {
        return '';
    }
    $value = (string) $value;
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return mb_substr(trim($value), 0, $max);
}

function safe_int($value, int $default = 0): int
{
    $filtered = filter_var($value, FILTER_VALIDATE_INT);
    return $filtered === false ? $default : (int) $filtered;
}

/**
 * Simple branded error page used for CSRF failures and missing resources.
 */
function abort_page(int $status, string $heading, string $message): void
{
    http_response_code($status);
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($heading) . ' — NOVA TILES</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#F5E6C5;'
        . 'color:#222222;font-family:Inter,Arial,sans-serif;padding:24px;}'
        . '.box{max-width:540px;text-align:center}.k{color:#FF6E1F;letter-spacing:.3em;'
        . 'font-size:11px;text-transform:uppercase}h1{font-family:Georgia,serif;font-weight:500;'
        . 'font-size:34px;line-height:1.2;margin:18px 0 12px}p{color:#222222;font-size:14px;'
        . 'line-height:1.7}a{display:inline-block;margin-top:22px;padding:13px 26px;background:#222222;'
        . 'color:#FAF3E1;text-decoration:none;font-size:12px;letter-spacing:.18em;text-transform:uppercase}</style>'
        . '</head><body><div class="box"><div class="k">Nova Tiles</div>'
        . '<h1>' . e($heading) . '</h1><p>' . e($message) . '</p>'
        . '<a href="' . e(url('index.php')) . '">Back to home</a></div></body></html>';
    exit;
}

/* =============================================================
 * Session, CSRF and flash messages
 * ============================================================= */

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $cookie = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookie['path'] !== '' ? $cookie['path'] : '/',
        'domain'   => $cookie['domain'] ?? '',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name(SESSION_NAME);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }
    return hash_equals(csrf_token(), $submitted);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        abort_page(400, 'Session expired', 'Your session has expired for security reasons. Please go back, refresh the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return array<int, array{type: string, message: string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return is_array($flashes) ? $flashes : [];
}

/* =============================================================
 * Site settings
 * ============================================================= */

function config_defaults(): array
{
    return [
        'whatsapp_number'  => WHATSAPP_OFFICE_NUMBER,
        'whatsapp_greeting'=> WHATSAPP_DEFAULT_GREETING,
        'phone_number'     => OFFICE_PHONE_NUMBER,
        'email'            => OFFICE_EMAIL,
        'address'          => OFFICE_ADDRESS,
        'business_hours'   => '',
        'maps_embed'       => '',
        'promo_enabled'    => '0',
        'promo_text'       => '',
        'hero_image'       => 'assets/images/hero-interior.jpg',
        'hero_eyebrow'     => 'NOVA TILES · INTERIOR FINISHING & SANITARY WARE',
        'hero_heading'     => 'Redefining Modern Interior Spaces.',
        'hero_text'        => 'Discover premium tiles, sanitary ware and contemporary interior finishing solutions designed to transform your spaces into something extraordinary.',
    ];
}

function get_settings(bool $force = false): array
{
    static $cache = null;

    if ($cache !== null && !$force) {
        return $cache;
    }

    $defaults = config_defaults();
    $rows = [];
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Could not load settings: ' . $e->getMessage());
    }

    $settings = $defaults;
    foreach ($rows as $row) {
        $key = (string) ($row['setting_key'] ?? '');
        if (!array_key_exists($key, $defaults)) {
            continue;
        }
        $value = (string) ($row['setting_value'] ?? '');
        if ($value !== '') {
            $settings[$key] = $value;
        }
    }

    return $cache = $settings;
}

function setting(string $key, string $default = ''): string
{
    $settings = get_settings();
    $value = $settings[$key] ?? $default;
    return $value !== '' ? $value : $default;
}

function save_settings(array $values): void
{
    $defaults = config_defaults();
    $stmt = db()->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );

    foreach ($values as $key => $value) {
        if (!array_key_exists($key, $defaults)) {
            continue;
        }
        $stmt->execute([$key, (string) $value]);
    }

    get_settings(true);
}

/**
 * Accept either a raw Google Maps embed URL or an iframe snippet and
 * return a safe embed URL.
 */
function sanitize_maps_embed(?string $input): ?string
{
    $input = trim((string) $input);
    if ($input === '') {
        return null;
    }

    $src = $input;
    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $input, $matches)) {
        $src = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');
    }

    if (!filter_var($src, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts = parse_url($src);
    if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return null;
    }

    $host = strtolower($parts['host'] ?? '');
    if (!preg_match('/(^|\.)google\.[a-z.]+$/', $host)) {
        return null;
    }

    $path = $parts['path'] ?? '';
    if (!str_contains($path, '/maps')) {
        return null;
    }

    return $src;
}

/* =============================================================
 * Phone numbers and WhatsApp
 * ============================================================= */

function normalize_phone_digits(?string $input): string
{
    return preg_replace('/\D+/', '', (string) $input) ?? '';
}

/**
 * Normalise a Kenyan mobile number to the 2547XXXXXXXX / 2541XXXXXXXX
 * format used by wa.me. Returns null when the number is not valid.
 */
function normalize_ke_whatsapp(?string $input): ?string
{
    $digits = normalize_phone_digits($input);
    if ($digits === '') {
        return null;
    }

    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }
    if (str_starts_with($digits, '254')) {
        $digits = substr($digits, 3);
    } elseif (str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }

    if (!preg_match('/^[17]\d{8}$/', $digits)) {
        return null;
    }

    return '254' . $digits;
}

function whatsapp_number(): ?string
{
    static $number = null;
    static $loaded = false;

    if ($loaded) {
        return $number;
    }
    $loaded = true;

    $stored = trim(setting('whatsapp_number', ''));
    $candidate = $stored !== '' ? $stored : WHATSAPP_OFFICE_NUMBER;
    $number = normalize_ke_whatsapp($candidate);

    return $number;
}

function whatsapp_configured(): bool
{
    return whatsapp_number() !== null;
}

function whatsapp_url(string $message = '', ?string $number = null): ?string
{
    $normalized = $number !== null ? normalize_ke_whatsapp($number) : whatsapp_number();
    if ($normalized === null) {
        return null;
    }

    $url = 'https://wa.me/' . $normalized;
    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

function whatsapp_display(): string
{
    $number = whatsapp_number();
    if ($number === null) {
        return '';
    }
    return '+' . substr($number, 0, 3) . ' ' . substr($number, 3, 3) . ' '
        . substr($number, 6, 3) . ' ' . substr($number, 9, 3);
}

function office_phone_display(): string
{
    $phone = trim(setting('phone_number', ''));
    return $phone !== '' ? $phone : whatsapp_display();
}

function office_phone_href(): ?string
{
    $phone = office_phone_display();
    if ($phone === '') {
        return null;
    }
    $digits = preg_replace('/[^\d+]/', '', $phone);
    return $digits !== '' ? 'tel:' . $digits : null;
}

function office_email(): ?string
{
    $email = trim(setting('email', ''));
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
}

/* =============================================================
 * Branding and icons
 * ============================================================= */

function icon(string $name, string $class = ''): string
{
    $attrs = 'class="icon' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"';

    if ($name === 'whatsapp') {
        return '<svg ' . $attrs . ' viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>';
    }

    $paths = match ($name) {
        'bag'         => '<path d="M6.2 8h11.6L19 21H5L6.2 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
        'arrow-right' => '<path d="M4 12h16"/><path d="m13 5 7 7-7 7"/>',
        'arrow-up-right' => '<path d="M7 17 17 7"/><path d="M8 7h9v9"/>',
        'phone'       => '<path d="M6.6 3h3l1.5 4.2-2 1.4a13 13 0 0 0 6.3 6.3l1.4-2L21 14.4v3A2.6 2.6 0 0 1 18.4 20 15.4 15.4 0 0 1 4 5.6 2.6 2.6 0 0 1 6.6 3Z"/>',
        'mail'        => '<rect x="3" y="5" width="18" height="14" rx="1.5"/><path d="m3.5 6.5 8.5 6 8.5-6"/>',
        'pin'         => '<path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
        'menu'        => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'close'       => '<path d="m6 6 12 12M18 6 6 18"/>',
        'chevron-down'=> '<path d="m6 9 6 6 6-6"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'minus'       => '<path d="M5 12h14"/>',
        'trash'       => '<path d="M4 7h16M9 7V4h6v3M6.5 7l1 14h9l1-14M10 11v6M14 11v6"/>',
        'check'       => '<path d="m4 12.5 5 5L20 6.5"/>',
        'search'      => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/>',
        'grid'        => '<rect x="3" y="3" width="7.5" height="7.5"/><rect x="13.5" y="3" width="7.5" height="7.5"/><rect x="3" y="13.5" width="7.5" height="7.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5"/>',
        'gem'         => '<path d="M7 3h10l4 6-9 12L3 9l4-6Z"/><path d="M3 9h18M9 3l3 6 3-6"/>',
        'design'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z"/>',
        'service'     => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
        'guidance'    => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2.2 5-5 2.2 2.2-5 5-2.2Z"/>',
        'dashboard'   => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'box'         => '<path d="m21 8-9-5-9 5v8l9 5 9-5V8Z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        'clipboard'   => '<rect x="5" y="4" width="14" height="17" rx="1.5"/><path d="M9 4.5V3h6v1.5M8.5 9h7M8.5 13h7M8.5 17h4.5"/>',
        'messages'    => '<path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3 21l1.9-5.6A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 10h8M8 14h5"/>',
        'settings'    => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2.2"/><circle cx="7" cy="17" r="2.2"/>',
        'user'        => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
        'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'eye'         => '<path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="2.6"/>',
        'external'    => '<path d="M14 3h7v7M21 3l-9 9"/><path d="M19 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/>',
        'upload'      => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 20h16"/>',
        'clock'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'shield'      => '<path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z"/><path d="m8.5 11.5 2.5 2.5 4.5-4.5"/>',
        'lock'        => '<rect x="4.5" y="10" width="15" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'filter'      => '<path d="M3 5h18l-7 8.2V20l-4 1.5v-8.3L3 5Z"/>',
        'send'        => '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7Z"/>',
        'star'        => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3Z"/>',
        default       => '',
    };

    if ($paths === '') {
        return '';
    }

    return '<svg ' . $attrs . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
}

function logo_svg(bool $light = false, int $size = 44): string
{
    $stroke = $light ? '#FAF3E1' : '#222222';
    $gold   = '#FF6E1F';

    return '<svg class="brand-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 52 52" aria-hidden="true" focusable="false">'
        . '<rect x="1" y="1" width="50" height="50" fill="none" stroke="' . $stroke . '" stroke-width="1.5"/>'
        . '<path d="M17.67 1v50M34.33 1v50M1 17.67h50M1 34.33h50" stroke="' . $stroke . '" stroke-width="1.3"/>'
        . '<rect x="17.67" y="17.67" width="16.66" height="16.66" fill="' . $gold . '"/>'
        . '<rect x="34.33" y="1" width="16.67" height="16.67" fill="' . $stroke . '"/>'
        . '<rect x="1" y="34.33" width="16.67" height="16.67" fill="' . $stroke . '"/>'
        . '</svg>';
}

/* =============================================================
 * Categories
 * ============================================================= */

function get_categories(bool $withCounts = false): array
{
    static $cache = [];

    $key = $withCounts ? 'counts' : 'plain';
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    if ($withCounts) {
        $sql = 'SELECT c.*,
                    (SELECT COUNT(*) FROM products p
                     WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
                FROM product_categories c
                ORDER BY c.sort_order ASC, c.name ASC';
    } else {
        $sql = 'SELECT * FROM product_categories ORDER BY sort_order ASC, name ASC';
    }

    try {
        $cache[$key] = db()->query($sql)->fetchAll();
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Could not load categories: ' . $e->getMessage());
        $cache[$key] = [];
    }

    return $cache[$key];
}

function get_category_by_slug(string $slug): ?array
{
    if ($slug === '') {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM product_categories WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $category = $stmt->fetch();
    return $category ?: null;
}

function get_featured_categories(int $limit = 3): array
{
    $categories = get_categories(true);
    $featured = array_values(array_filter($categories, static fn (array $c): bool => (int) $c['is_featured'] === 1));

    if (count($featured) < $limit) {
        foreach ($categories as $category) {
            if (count($featured) >= $limit) {
                break;
            }
            $exists = array_filter($featured, static fn (array $c): bool => (int) $c['id'] === (int) $category['id']);
            if (!$exists) {
                $featured[] = $category;
            }
        }
    }

    return array_slice($featured, 0, $limit);
}

/* =============================================================
 * Products
 * ============================================================= */

function product_is_orderable(array $product): bool
{
    return ($product['availability'] ?? 'on_request') !== 'unavailable';
}

function product_specs_lines(?string $specifications): array
{
    if ($specifications === null || trim($specifications) === '') {
        return [];
    }
    $lines = preg_split('/\r\n|\r|\n/', $specifications) ?: [];
    return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
}

function format_price($price): string
{
    if ($price === null || $price === '' || !is_numeric($price)) {
        return 'Request Price';
    }
    return 'KSh ' . number_format((float) $price, 0);
}

function availability_label(?string $availability): string
{
    return match ($availability) {
        'available'   => 'Available',
        'limited'     => 'Limited Availability',
        'unavailable' => 'Currently Unavailable',
        default       => 'Availability on Request',
    };
}

function availability_class(?string $availability): string
{
    return match ($availability) {
        'available' => 'is-available',
        'limited'   => 'is-limited',
        'unavailable' => 'is-unavailable',
        default     => 'is-request',
    };
}

function image_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return url('assets/images/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url($path);
}

function fetch_products_by_ids(array $ids): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
    if ($ids === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            JOIN product_categories c ON c.id = p.category_id
            WHERE p.id IN ($placeholders) AND p.is_active = 1";
    $stmt = db()->prepare($sql);
    $stmt->execute($ids);

    $products = [];
    foreach ($stmt->fetchAll() as $row) {
        $products[(int) $row['id']] = $row;
    }
    return $products;
}

function generate_slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'product';
}

function unique_product_slug(string $base, ?int $ignoreId = null): string
{
    $base = substr(generate_slug($base), 0, 150);
    $slug = $base;
    $suffix = 2;

    while (true) {
        if ($ignoreId !== null) {
            $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE slug = ? AND id <> ?');
            $stmt->execute([$slug, $ignoreId]);
        } else {
            $stmt = db()->prepare('SELECT COUNT(*) FROM products WHERE slug = ?');
            $stmt->execute([$slug]);
        }
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

/* =============================================================
 * Cart helpers (server-side validation of the browser cart)
 * ============================================================= */

/**
 * @return array{items: array<int, array{id:int, qty:int, size:string, finish:string, notes:string}>, error: ?string}
 */
function cart_items_from_json(?string $json): array
{
    $result = ['items' => [], 'error' => null];

    if ($json === null || trim($json) === '') {
        return $result;
    }

    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        $result['error'] = 'invalid';
        return $result;
    }

    $merged = [];
    foreach ($decoded as $entry) {
        if (!is_array($entry)) {
            continue;
        }

        $id = filter_var($entry['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            continue;
        }

        $qty = filter_var($entry['qty'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if ($qty === false) {
            $qty = 1;
        }

        $size  = clean_input((string) ($entry['size'] ?? ''), 60);
        $finish = clean_input((string) ($entry['finish'] ?? ''), 60);
        $notes = clean_input((string) ($entry['notes'] ?? ''), 300);

        $key = $id . '|' . $size . '|' . $finish . '|' . $notes;
        if (isset($merged[$key])) {
            $merged[$key]['qty'] = min(99, $merged[$key]['qty'] + (int) $qty);
        } else {
            $merged[$key] = [
                'id'     => (int) $id,
                'qty'    => (int) $qty,
                'size'   => $size,
                'finish' => $finish,
                'notes'  => $notes,
            ];
        }
    }

    $result['items'] = array_values($merged);
    return $result;
}

/* =============================================================
 * Orders
 * ============================================================= */

function order_statuses(): array
{
    return ['new', 'contacted', 'quotation_sent', 'confirmed', 'processing', 'completed', 'cancelled'];
}

function order_status_label(?string $status): string
{
    return match ($status) {
        'new'            => 'New enquiry',
        'contacted'      => 'Contacted',
        'quotation_sent' => 'Quotation sent',
        'confirmed'      => 'Confirmed',
        'processing'     => 'Processing',
        'completed'      => 'Completed',
        'cancelled'      => 'Cancelled',
        default          => 'New enquiry',
    };
}

function order_status_class(?string $status): string
{
    return 'status--' . preg_replace('/[^a-z_]/', '', (string) $status);
}

function preferred_contact_options(): array
{
    return [
        'whatsapp'   => 'WhatsApp',
        'phone_call' => 'Phone call',
        'sms'        => 'SMS',
        'email'      => 'Email',
    ];
}

function preferred_contact_label(?string $value): string
{
    $options = preferred_contact_options();
    return $options[$value ?? ''] ?? 'WhatsApp';
}

function fulfillment_method_options(): array
{
    return [
        'delivery' => 'Delivery to my location',
        'pickup'   => 'Pick up at the NOVA TILES shop',
    ];
}

function fulfillment_method_label(?string $value): string
{
    $options = fulfillment_method_options();
    return $options[$value ?? ''] ?? $options['delivery'];
}

function order_fulfillment_method(array $order): string
{
    $method = (string) ($order['fulfillment_method'] ?? 'delivery');
    return array_key_exists($method, fulfillment_method_options()) ? $method : 'delivery';
}

function pickup_location_text(): string
{
    $address = trim(setting('address'));
    return $address !== '' ? $address : 'Ruiru, Kiambu County, Kenya';
}

function ensure_schema_updates(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $column = db()->query("SHOW COLUMNS FROM orders LIKE 'fulfillment_method'")->fetch();
        if ($column === false) {
            db()->exec("ALTER TABLE orders ADD COLUMN fulfillment_method ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery' AFTER preferred_contact");
        }
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Could not verify orders schema: ' . $e->getMessage());
    }

    try {
        db()->exec(
            "CREATE TABLE IF NOT EXISTS testimonials (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id INT UNSIGNED NOT NULL,
                customer_name VARCHAR(120) NOT NULL,
                display_name VARCHAR(80) NOT NULL,
                rating TINYINT UNSIGNED NOT NULL,
                title VARCHAR(140) DEFAULT NULL,
                message TEXT NOT NULL,
                is_approved TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_testimonial_order (order_id),
                KEY idx_testimonial_approved (is_approved, created_at),
                CONSTRAINT fk_testimonial_order FOREIGN KEY (order_id)
                    REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Could not verify testimonials schema: ' . $e->getMessage());
    }
}

function testimonial_rating_options(): array
{
    return [
        5 => 'Excellent',
        4 => 'Very good',
        3 => 'Good',
        2 => 'Fair',
        1 => 'Poor',
    ];
}

function testimonial_rating_value($value): int
{
    return max(1, min(5, (int) $value));
}

function rating_stars(int $rating): string
{
    $rating = testimonial_rating_value($rating);
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= '<span class="rating-star' . ($i <= $rating ? ' is-on' : '') . '">' . icon('star') . '</span>';
    }
    return '<span class="rating-stars" role="img" aria-label="' . e($rating . ' out of 5 stars') . '">' . $stars . '</span>';
}

function get_approved_testimonials(int $limit = 6): array
{
    $limit = max(1, min(24, $limit));
    try {
        $stmt = db()->prepare(
            'SELECT t.id, t.display_name, t.rating, t.title, t.message, t.created_at, o.order_ref
             FROM testimonials t
             INNER JOIN orders o ON o.id = t.order_id
             WHERE t.is_approved = 1
             ORDER BY t.created_at DESC, t.id DESC
             LIMIT ' . $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Testimonial lookup failed: ' . $e->getMessage());
        return [];
    }
}

function get_order_testimonial(int $orderId): ?array
{
    try {
        $stmt = db()->prepare('SELECT * FROM testimonials WHERE order_id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        return $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Testimonial order lookup failed: ' . $e->getMessage());
        return null;
    }
}

function testimonial_summary(array $testimonials): array
{
    $count = count($testimonials);
    if ($count === 0) {
        return ['count' => 0, 'average' => 0.0];
    }
    $total = 0;
    foreach ($testimonials as $testimonial) {
        $total += testimonial_rating_value($testimonial['rating'] ?? 0);
    }
    return ['count' => $count, 'average' => round($total / $count, 1)];
}

function testimonial_page_url(array $order): string
{
    return url(
        'testimonial.php?ref=' . rawurlencode((string) $order['order_ref'])
        . '&token=' . rawurlencode((string) $order['view_token'])
    );
}

function resolve_testimonial_order(string $orderRef, string $token, string $phone): ?array
{
    $ref = strtoupper(clean_input($orderRef, 30));
    if ($ref === '') {
        return null;
    }

    $order = get_order_by_ref($ref);
    if ($order === null) {
        return null;
    }

    $token = trim($token);
    if ($token !== '') {
        return hash_equals((string) $order['view_token'], $token) ? $order : null;
    }

    $normalized = normalize_ke_whatsapp($phone);
    if ($normalized === null) {
        return null;
    }

    return hash_equals((string) $order['phone_normalized'], $normalized) ? $order : null;
}

function pending_testimonials_count(): int
{
    try {
        return (int) db()->query('SELECT COUNT(*) FROM testimonials WHERE is_approved = 0')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function get_order_by_ref(string $ref): ?array
{
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_ref = ? LIMIT 1');
    $stmt->execute([$ref]);
    $order = $stmt->fetch();
    return $order ?: null;
}

function get_order_items(int $orderId): array
{
    $stmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

function compose_item_specs(array $item): string
{
    $parts = [];

    $size = trim((string) ($item['size'] ?? ''));
    if ($size !== '') {
        $parts[] = 'Size: ' . $size;
    }

    $finish = trim((string) ($item['finish'] ?? ''));
    if ($finish !== '') {
        $parts[] = 'Finish: ' . $finish;
    }

    $notes = trim((string) ($item['notes'] ?? ''));
    if ($notes !== '') {
        $parts[] = 'Notes: ' . $notes;
    }

    return implode(' · ', $parts);
}

function build_order_whatsapp_message(array $order, array $items): string
{
    $lines = [];
    $lines[] = 'NOVA TILES – NEW CUSTOMER ORDER';
    $lines[] = '';
    $lines[] = 'Order Reference: ' . (string) $order['order_ref'];
    $lines[] = '';
    $lines[] = 'Customer Details';
    $lines[] = 'Name: ' . (string) $order['customer_name'];
    $lines[] = 'Phone: ' . (string) $order['customer_phone'];

    if (trim((string) ($order['customer_email'] ?? '')) !== '') {
        $lines[] = 'Email: ' . (string) $order['customer_email'];
    }

    $lines[] = 'Preferred Contact: ' . preferred_contact_label($order['preferred_contact'] ?? 'whatsapp');
    $fulfillment = order_fulfillment_method($order);
    $lines[] = 'Fulfilment: ' . fulfillment_method_label($fulfillment);

    if ($fulfillment === 'pickup') {
        $lines[] = 'Pickup Point: ' . pickup_location_text();
    }

    if (trim((string) ($order['customer_location'] ?? '')) !== '') {
        $lines[] = ($fulfillment === 'pickup' ? 'Customer Location: ' : 'Delivery Location: ')
            . (string) $order['customer_location'];
    }

    $lines[] = '';
    $lines[] = 'ORDER DETAILS';

    foreach ($items as $index => $item) {
        $lines[] = '';
        $lines[] = ($index + 1) . '. ' . (string) $item['product_name'];
        $lines[] = 'Category: ' . (string) $item['category_name'];
        $lines[] = 'Quantity: ' . (int) $item['quantity'];

        $specs = trim((string) ($item['specifications'] ?? ''));
        if ($specs !== '') {
            $lines[] = 'Specifications: ' . $specs;
        }

        $lines[] = 'Price: ' . format_price($item['unit_price'] ?? null);
    }

    $lines[] = '';
    $subtotal = $order['subtotal'] ?? null;
    $subtotalText = ($subtotal === null || $subtotal === '' || !is_numeric($subtotal))
        ? 'Request Quotation'
        : format_price($subtotal);
    $lines[] = 'Subtotal: ' . $subtotalText;

    if ((int) ($order['has_unpriced_items'] ?? 0) === 1 && $subtotalText !== 'Request Quotation') {
        $lines[] = '(Excludes items priced on request)';
    }

    if (trim((string) ($order['notes'] ?? '')) !== '') {
        $lines[] = '';
        $lines[] = 'Additional Instructions:';
        $lines[] = (string) $order['notes'];
    }

    $lines[] = '';
    $lines[] = $fulfillment === 'pickup'
        ? 'I will collect my order from the shop.'
        : 'Please confirm the delivery fee and delivery arrangements.';
    $lines[] = 'Kindly assist with this order.';
    $lines[] = '';
    $lines[] = 'Thank you for choosing NOVA TILES.';

    return implode("\n", $lines);
}

function format_datetime(?string $sql): string
{
    if ($sql === null || trim($sql) === '') {
        return '—';
    }
    $timestamp = strtotime($sql);
    return $timestamp ? date('j M Y, g:i A', $timestamp) : '—';
}

/* =============================================================
 * Admin
 * ============================================================= */

function current_admin(): ?array
{
    static $admin = null;
    static $loaded = false;

    if ($loaded) {
        return $admin;
    }
    $loaded = true;

    $id = safe_int($_SESSION['admin_id'] ?? 0);
    if ($id < 1) {
        return null;
    }

    try {
        $stmt = db()->prepare('SELECT id, username, email, full_name, last_login_at FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $admin = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Admin lookup failed: ' . $e->getMessage());
        $admin = null;
    }

    return $admin;
}

function require_admin(): void
{
    if (current_admin() === null) {
        redirect('admin/login.php');
    }
}

function unread_messages_count(): int
{
    try {
        return (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function new_orders_count(): int
{
    try {
        return (int) db()->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/* =============================================================
 * Uploads
 * ============================================================= */

/**
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function handle_image_upload(array $file, string $subdir): array
{
    $result = ['ok' => false, 'path' => null, 'error' => null];

    if (!in_array($subdir, ['products', 'banners'], true)) {
        $result['error'] = 'Invalid upload folder.';
        return $result;
    }

    if (!isset($file['error']) || is_array($file['error'])) {
        $result['error'] = 'No file was uploaded.';
        return $result;
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        $result['error'] = 'no_file';
        return $result;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['error'] = 'The upload did not complete. Please try again.';
        return $result;
    }

    if (($file['size'] ?? 0) > MAX_IMAGE_BYTES) {
        $result['error'] = 'The image is larger than 4 MB.';
        return $result;
    }

    if (!is_uploaded_file((string) $file['tmp_name'])) {
        $result['error'] = 'Invalid upload.';
        return $result;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']) ?: '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($extensions[$mime])) {
        $result['error'] = 'Please upload a JPG, PNG or WebP image.';
        return $result;
    }

    if (@getimagesize((string) $file['tmp_name']) === false) {
        $result['error'] = 'The file is not a valid image.';
        return $result;
    }

    $targetDir = APP_ROOT . '/uploads/' . $subdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        $result['error'] = 'The upload folder could not be created.';
        return $result;
    }

    $name = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    $target = $targetDir . '/' . $name;

    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        $result['error'] = 'The image could not be saved.';
        return $result;
    }

    $result['ok'] = true;
    $result['path'] = 'uploads/' . $subdir . '/' . $name;
    return $result;
}

function delete_uploaded_file(?string $path): void
{
    $path = trim((string) $path);
    if ($path === '' || !str_starts_with($path, 'uploads/')) {
        return;
    }
    $full = APP_ROOT . '/' . $path;
    if (is_file($full)) {
        @unlink($full);
    }
}

/* =============================================================
 * Misc
 * ============================================================= */

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
