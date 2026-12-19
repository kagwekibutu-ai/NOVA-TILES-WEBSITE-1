<?php
/**
 * Admin layout header.
 * Expects: $page_title (string), $active_admin (string), admin session active.
 */

$admin = current_admin();
$unread_messages = unread_messages_count();
$new_orders = new_orders_count();
$pending_testimonials = pending_testimonials_count();
$admin_flashes = get_flashes();
$admin_page_title = $page_title ?? 'Dashboard';
$active_admin = $active_admin ?? '';
$admin_initial = mb_strtoupper(mb_substr((string) ($admin['username'] ?? 'A'), 0, 1));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($admin_page_title) ?> — NOVA TILES Admin</title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#FF6E1F">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#admin-content">Skip to content</a>

<aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
    <a class="admin-brand" href="<?= e(url('admin/index.php')) ?>">
        <?= logo_svg(true, 38) ?>
        <span class="brand-text">
            <span class="brand-name">NOVA</span>
            <span class="brand-sub">TILES</span>
        </span>
        <span class="admin-brand__tag">Admin</span>
    </a>

    <nav class="admin-nav">
        <p class="admin-nav__label">Overview</p>
        <a class="<?= $active_admin === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(url('admin/index.php')) ?>">
            <?= icon('dashboard') ?> Dashboard
        </a>

        <p class="admin-nav__label">Store</p>
        <a class="<?= $active_admin === 'products' ? 'is-active' : '' ?>" href="<?= e(url('admin/products.php')) ?>">
            <?= icon('box') ?> Products
        </a>
        <a class="<?= $active_admin === 'orders' ? 'is-active' : '' ?>" href="<?= e(url('admin/orders.php')) ?>">
            <?= icon('clipboard') ?> Orders
            <?php if ($new_orders > 0): ?>
                <span class="admin-nav__badge"><?= $new_orders ?></span>
            <?php endif; ?>
        </a>
        <a class="<?= $active_admin === 'messages' ? 'is-active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">
            <?= icon('messages') ?> Messages
            <?php if ($unread_messages > 0): ?>
                <span class="admin-nav__badge"><?= $unread_messages ?></span>
            <?php endif; ?>
        </a>
        <a class="<?= $active_admin === 'testimonials' ? 'is-active' : '' ?>" href="<?= e(url('admin/testimonials.php')) ?>">
            <?= icon('star') ?> Testimonials
            <?php if ($pending_testimonials > 0): ?>
                <span class="admin-nav__badge"><?= $pending_testimonials ?></span>
            <?php endif; ?>
        </a>

        <p class="admin-nav__label">Configuration</p>
        <a class="<?= $active_admin === 'settings' ? 'is-active' : '' ?>" href="<?= e(url('admin/settings.php')) ?>">
            <?= icon('settings') ?> Site Settings
        </a>
        <a class="<?= $active_admin === 'account' ? 'is-active' : '' ?>" href="<?= e(url('admin/account.php')) ?>">
            <?= icon('user') ?> My Account
        </a>
    </nav>

    <div class="admin-sidebar__foot">
        <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">
            <?= icon('external') ?> View Website
        </a>
        <form method="post" action="<?= e(url('admin/logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit"><?= icon('logout') ?> Log Out</button>
        </form>
    </div>
</aside>

<div class="admin-menu-overlay" data-admin-overlay hidden></div>

<div class="admin-main">
    <header class="admin-topbar">
        <button class="admin-menu-btn" type="button" data-admin-menu aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false">
            <?= icon('menu') ?>
        </button>
        <div class="admin-topbar__title">NOVA TILES <span>/</span> <strong><?= e($admin_page_title) ?></strong></div>
        <div class="admin-topbar__actions">
            <a class="view-store" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">
                <?= icon('external') ?> View store
            </a>
            <div class="admin-user">
                <span class="admin-user__avatar"><?= e($admin_initial) ?></span>
                <span><?= e((string) ($admin['username'] ?? 'admin')) ?></span>
            </div>
        </div>
    </header>

    <div class="admin-content" id="admin-content">
        <?php if ($admin_flashes): ?>
            <div class="admin-flashes">
                <?php foreach ($admin_flashes as $flash): ?>
                    <div class="admin-flash admin-flash--<?= e($flash['type']) ?>">
                        <span><?= e($flash['message']) ?></span>
                        <button class="admin-flash__close" type="button" aria-label="Dismiss message">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
