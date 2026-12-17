<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'Your Order List — NOVA TILES';
$page_description = 'Review the products you have selected at NOVA TILES, then continue to checkout and send your order list to our team on WhatsApp.';
$active_nav = 'products';
$body_class = 'page-cart';
$help_wa = whatsapp_configured()
    ? whatsapp_url('Hello NOVA TILES, I have a question about the items in my order list.')
    : null;

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <span>Your Order List</span>
            </nav>
            <p class="eyebrow">Review Your Selection</p>
            <h1>Your Order List</h1>
            <p class="page-hero__text">
                Check each product, quantity and finish note before continuing. Nothing is paid online —
                your list is sent to our team on WhatsApp for confirmation.
            </p>
        </div>
    </section>

    <section class="cart-section">
        <div class="container" data-cart-page>
            <div class="cart-empty-page" data-cart-page-loading>
                <h2>Loading your order list…</h2>
                <p>If this message does not disappear, please make sure JavaScript is enabled in your browser.</p>
            </div>

            <div class="cart-layout" data-cart-page-layout hidden>
                <div class="cart-list" id="cart-page-items"></div>

                <aside class="cart-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-row">
                        <span>Items</span>
                        <strong data-cart-page-count>0</strong>
                    </div>
                    <div class="summary-row summary-row--total">
                        <span>Subtotal</span>
                        <strong data-cart-subtotal>Request Price</strong>
                    </div>
                    <p class="cart-summary__note" data-cart-priced-note>
                        Items marked “Request Price” will be quoted by our team. No payment is taken online.
                    </p>
                    <a class="btn btn--gold btn--block" href="<?= e(url('checkout.php')) ?>">Proceed to Checkout <?= icon('arrow-right') ?></a>
                    <a class="btn btn--outline btn--block" href="<?= e(url('products.php')) ?>">Continue Shopping</a>
                    <?php if ($help_wa !== null): ?>
                        <a class="cart-continue" href="<?= e($help_wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Ask a question on WhatsApp</a>
                    <?php endif; ?>
                </aside>
            </div>

            <div class="cart-empty-page" data-cart-page-empty hidden>
                <?= icon('bag') ?>
                <h2>Your order list is empty</h2>
                <p>Start with a category or browse the full collection, then add the pieces you like.</p>
                <a class="btn btn--gold" href="<?= e(url('products.php')) ?>">Browse the collection</a>
            </div>

            <noscript>
                <p class="form-alert form-alert--info" style="margin-top:24px;">
                    Your order list is stored in your browser, so JavaScript is required to view it. Please enable JavaScript, or contact us directly to place an enquiry.
                </p>
            </noscript>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
