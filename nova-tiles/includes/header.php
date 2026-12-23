<?php
/**
 * Public site header.
 *
 * Expected (optional) variables before include:
 *   $page_title       string
 *   $page_description string
 *   $body_class       string
 *   $active_nav       string  home|products|collections|about|contact
 */

if (!isset($page_title) || trim((string) $page_title) === '') {
    $page_title = 'NOVA TILES — Premium Tiles, Bathroom & Kitchen Finishes in Ruiru, Kenya';
}
if (!isset($page_description) || trim((string) $page_description) === '') {
    $page_description = 'Discover premium floor and wall tiles, bathroom taps, shower systems, sanitary ware and interior finishing solutions at NOVA TILES in Ruiru, Kiambu County, Kenya.';
}

$body_class = $body_class ?? '';
$active_nav = $active_nav ?? '';
$page_robots = $page_robots ?? 'index,follow';
$cart_url = url('cart.php');
$checkout_url = url('checkout.php');
$wa_link = whatsapp_configured() ? whatsapp_url(setting('whatsapp_greeting')) : null;
$promo_active = setting('promo_enabled') === '1' && trim(setting('promo_text')) !== '';
$header_overlay = $active_nav === 'home' && !$promo_active;
$header_class = $header_overlay ? 'site-header--overlay' : 'site-header--solid';
$nav_items = [
    'home'        => ['label' => 'Home', 'href' => url('index.php')],
    'products'    => ['label' => 'Catalogue', 'href' => url('products.php')],
    'collections' => ['label' => 'Collections', 'href' => url('collections.php')],
    'about'       => ['label' => 'About', 'href' => url('about.php')],
    'contact'     => ['label' => 'Contact', 'href' => url('contact.php')],
];
$mobile_departments = catalogue_departments();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?></title>
    <meta name="description" content="<?= e($page_description) ?>">
    <meta name="robots" content="<?= e($page_robots) ?>">
    <meta name="theme-color" content="#FF6E1F">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="NOVA TILES">
    <meta property="og:title" content="<?= e($page_title) ?>">
    <meta property="og:description" content="<?= e($page_description) ?>">
    <meta property="og:image" content="<?= e(url('assets/images/og-image.jpg')) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="<?= e($body_class) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<?php if ($promo_active): ?>
    <div class="promo-bar">
        <div class="promo-bar__inner">
            <span><?= e(setting('promo_text')) ?></span>
            <a href="<?= e(url('products.php')) ?>">Explore the catalogue <?= icon('arrow-right') ?></a>
        </div>
    </div>
<?php endif; ?>

<header class="site-header <?= e($header_class) ?>" id="site-header">
    <div class="container site-header__inner">
        <button class="icon-btn menu-toggle" type="button" data-menu-open aria-controls="mobile-menu" aria-expanded="false" aria-label="Open menu">
            <?= icon('menu') ?>
        </button>

        <a class="site-header__brand" href="<?= e(url('index.php')) ?>" aria-label="NOVA TILES — home">
            <span class="brand-name">NOVA</span>
            <span class="brand-sub">TILES</span>
        </a>

        <nav class="rd-nav" aria-label="Primary">
            <?php foreach ($nav_items as $nav_key => $nav_item): ?>
                <a class="rd-nav__link<?= $active_nav === $nav_key ? ' is-active' : '' ?>" href="<?= e($nav_item['href']) ?>"><?= e($nav_item['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="site-header__tools">
            <?php if ($wa_link !== null): ?>
                <a class="header-wa" href="<?= e($wa_link) ?>" target="_blank" rel="noopener" aria-label="Chat with NOVA TILES on WhatsApp">
                    <?= icon('whatsapp') ?>
                </a>
            <?php endif; ?>

            <button class="cart-toggle" type="button" data-cart-open aria-label="Open your order list">
                <?= icon('bag') ?>
                <span class="cart-toggle__label">Basket</span>
                <span class="cart-count" data-cart-count hidden>0</span>
            </button>
        </div>
    </div>
    <nav class="mobile-top-nav container" aria-label="Mobile top links">
        <?php foreach ($nav_items as $nav_key => $nav_item): ?>
            <?php
            $mobile_href = $nav_item['href'];
            if ($active_nav === 'home') {
                $anchor = $nav_key === 'home' ? 'home' : ($nav_key === 'products' ? 'catalogue' : $nav_key);
                $mobile_href = '#' . $anchor;
            }
            ?>
            <a class="<?= $active_nav === $nav_key ? 'is-active' : '' ?>" href="<?= e($mobile_href) ?>"><?= e($nav_item['label']) ?></a>
        <?php endforeach; ?>
    </nav>
</header>

<?php $flashes = get_flashes(); ?>
<?php if ($flashes !== []): ?>
    <div class="flash-stack container" role="status" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>">
                <span><?= e($flash['message']) ?></span>
                <button class="flash__close" type="button" aria-label="Dismiss message">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="mobile-menu" id="mobile-menu" hidden>
    <div class="mobile-menu__head">
        <a class="brand brand--light" href="<?= e(url('index.php')) ?>" aria-label="NOVA TILES — home">
            <?= logo_svg(true, 38) ?>
            <span class="brand-text">
                <span class="brand-name">NOVA</span>
                <span class="brand-sub">TILES</span>
            </span>
        </a>
        <button class="icon-btn icon-btn--light" type="button" data-menu-close aria-label="Close menu">
            <?= icon('close') ?>
        </button>
    </div>

    <nav class="mobile-menu__nav" aria-label="Mobile">
        <?php foreach ($nav_items as $nav_key => $nav_item): ?>
            <a class="<?= $active_nav === $nav_key ? 'is-active' : '' ?>" href="<?= e($nav_item['href']) ?>"><?= e($nav_item['label']) ?></a>
        <?php endforeach; ?>
        <a href="<?= e($cart_url) ?>">Your Order List</a>
    </nav>

    <div class="mobile-menu__section">
        <p class="mobile-menu__label">Main Categories</p>
        <ul class="mobile-menu__cats">
            <?php foreach ($mobile_departments as $dept_slug => $dept): ?>
                <li>
                    <a href="<?= e(url('department.php?slug=' . rawurlencode($dept_slug))) ?>">
                        <?= e((string) $dept['name']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="mobile-menu__section mobile-menu__contact">
        <?php if (office_phone_display() !== ''): ?>
            <a href="<?= e((string) office_phone_href()) ?>"><?= icon('phone') ?> <?= e(office_phone_display()) ?></a>
        <?php endif; ?>
        <?php if ($wa_link !== null): ?>
            <a href="<?= e($wa_link) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Chat on WhatsApp</a>
        <?php endif; ?>
        <?php if (office_email() !== null): ?>
            <a href="mailto:<?= e((string) office_email()) ?>"><?= icon('mail') ?> <?= e((string) office_email()) ?></a>
        <?php endif; ?>
        <p class="mobile-menu__address"><?= icon('pin') ?> <?= e(setting('address')) ?></p>
    </div>

    <div class="mobile-menu__cta">
        <a class="btn btn--gold btn--block" href="<?= e(url('products.php')) ?>">Browse the Catalogue</a>
    </div>
</div>

<div class="drawer-overlay" data-cart-overlay hidden></div>
<aside class="cart-drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-label="Your order list" hidden>
    <div class="cart-drawer__head">
        <div>
            <p class="eyebrow">Your Selection</p>
            <h2>Order List</h2>
        </div>
        <button class="icon-btn" type="button" data-cart-close aria-label="Close order list">
            <?= icon('close') ?>
        </button>
    </div>

    <div class="cart-drawer__body" data-cart-drawer-items>
        <div class="cart-empty">
            <?= icon('bag') ?>
            <p>Your order list is empty.</p>
            <a class="text-link" href="<?= e(url('products.php')) ?>">Browse the catalogue <?= icon('arrow-right') ?></a>
        </div>
    </div>

    <div class="cart-drawer__foot" data-cart-drawer-foot hidden>
        <div class="cart-drawer__summary">
            <span>Subtotal</span>
            <strong data-cart-subtotal>Request Price</strong>
        </div>
        <p class="cart-drawer__note">No payment is collected online. Final pricing is confirmed by our team on WhatsApp.</p>
        <a class="btn btn--outline btn--block" href="<?= e($cart_url) ?>">View Full Order List</a>
        <a class="btn btn--gold btn--block" href="<?= e($checkout_url) ?>">Proceed to Checkout</a>
    </div>
</aside>
