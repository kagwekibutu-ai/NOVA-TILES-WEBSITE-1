<?php
require_once __DIR__ . '/includes/init.php';

$slug = clean_input($_GET['slug'] ?? '', 180);
$product = null;

if ($slug !== '') {
    try {
        $stmt = db()->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             JOIN product_categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.is_active = 1
             LIMIT 1'
        );
        $stmt->execute([$slug]);
        $product = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[NOVA TILES] Product lookup failed: ' . $e->getMessage());
    }
}

if ($product === null) {
    http_response_code(404);
    $page_title = 'Product not found — NOVA TILES';
    $page_description = 'The product you are looking for could not be found. Browse the NOVA TILES collection instead.';
    $active_nav = 'products';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main">
        <section class="page-hero page-hero--center">
            <div class="container">
                <p class="eyebrow eyebrow--center">404</p>
                <h1>This piece could not be found.</h1>
                <p class="page-hero__text">It may have been moved or is no longer part of the collection. Explore the catalogue to find something similar.</p>
                <div class="hero__actions" style="justify-content:center;">
                    <a class="btn btn--gold" href="<?= e(url('products.php')) ?>">Browse the collection</a>
                    <a class="btn btn--outline" href="<?= e(url('contact.php')) ?>">Contact us</a>
                </div>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$related = [];
try {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         JOIN product_categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND p.category_id = ? AND p.id <> ?
         ORDER BY p.is_featured DESC, p.id ASC
         LIMIT 4'
    );
    $stmt->execute([(int) $product['category_id'], (int) $product['id']]);
    $related = $stmt->fetchAll();

    if (count($related) < 4) {
        $needed = 4 - count($related);
        $exclude = array_merge([(int) $product['id']], array_map('intval', array_column($related, 'id')));
        $placeholders = implode(',', array_fill(0, count($exclude), '?'));
        $stmt = db()->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             JOIN product_categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.id NOT IN ($placeholders)
             ORDER BY p.is_featured DESC, p.id ASC
             LIMIT $needed"
        );
        $stmt->execute($exclude);
        $related = array_merge($related, $stmt->fetchAll());
    }
} catch (Throwable $e) {
    error_log('[NOVA TILES] Related products failed: ' . $e->getMessage());
}

$product_url = url('product.php?slug=' . urlencode((string) $product['slug']));
$image = image_url($product['image'] ?? null);
$price_text = format_price($product['price'] ?? null);
$specs_lines = product_specs_lines($product['specifications'] ?? null);
$orderable = product_is_orderable($product);
$category_url = url('products.php?category=' . urlencode((string) $product['category_slug']));

$product_wa = null;
if (whatsapp_configured()) {
    $message = 'Hello NOVA TILES, I am interested in "' . $product['name'] . '" ('
        . $product['category_name'] . '). Could you share more details, pricing and availability?';
    $product_wa = whatsapp_url($message);
}

$page_title = $product['name'] . ' — NOVA TILES';
$page_description = $product['short_description'] !== null && trim((string) $product['short_description']) !== ''
    ? (string) $product['short_description']
    : 'Discover ' . $product['name'] . ' at NOVA TILES in Ruiru, Kiambu County.';
$active_nav = 'products';
$body_class = 'page-product';

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="product-detail">
        <div class="container">
            <div class="product-layout">
                <div class="product-gallery">
                    <div class="product-gallery__frame">
                        <img src="<?= e($image) ?>" alt="<?= e((string) $product['name']) ?>" fetchpriority="high">
                    </div>
                    <p class="product-gallery__caption"><?= icon('gem') ?> Part of the NOVA TILES collection</p>
                </div>

                <div class="product-info">
                    <nav class="breadcrumb" aria-label="Breadcrumb">
                        <a href="<?= e(url('index.php')) ?>">Home</a>
                        <span class="breadcrumb__sep">/</span>
                        <a href="<?= e(url('products.php')) ?>">Products</a>
                        <span class="breadcrumb__sep">/</span>
                        <a href="<?= e($category_url) ?>"><?= e((string) $product['category_name']) ?></a>
                        <span class="breadcrumb__sep">/</span>
                        <span><?= e((string) $product['name']) ?></span>
                    </nav>

                    <?php $product_type = trim((string) ($product['subcategory'] ?? '')); ?>
                    <p class="eyebrow"><?= e((string) $product['category_name']) ?><?= $product_type !== '' && strcasecmp($product_type, trim((string) $product['category_name'])) !== 0 ? ' · ' . e($product_type) : '' ?></p>
                    <h1><?= e((string) $product['name']) ?></h1>

                    <div class="product-info__meta">
                        <span class="product-info__price"><?= e($price_text) ?></span>
                        <span class="product-info__avail <?= e(availability_class($product['availability'] ?? null)) ?>">
                            <?= e(availability_label($product['availability'] ?? null)) ?>
                        </span>
                        <?php if (trim((string) ($product['sku'] ?? '')) !== ''): ?>
                            <span class="muted" style="font-size:11px;letter-spacing:.08em;">Ref: <?= e((string) $product['sku']) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if (trim((string) ($product['short_description'] ?? '')) !== ''): ?>
                        <p class="product-info__desc"><?= e((string) $product['short_description']) ?></p>
                    <?php endif; ?>

                    <div class="product-specs">
                        <h2>Specifications &amp; Details</h2>
                        <?php if ($specs_lines): ?>
                            <ul>
                                <?php foreach ($specs_lines as $line): ?>
                                    <li><?= e($line) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="spec-request-note">
                                Full specifications, sizes and finish options are confirmed by our team on request.
                                Share your requirements via WhatsApp or the contact form and we will advise on the best fit for your space.
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="product-order-box">
                        <h2>Order This Piece</h2>
                        <p class="product-order-box__hint">Add it to your order list, choose quantities and send the list to our team on WhatsApp.</p>

                        <?php if ($orderable): ?>
                            <button
                                class="btn btn--gold btn--block"
                                type="button"
                                data-add-to-order
                                data-id="<?= (int) $product['id'] ?>"
                                data-name="<?= e((string) $product['name']) ?>"
                                data-category="<?= e((string) $product['category_name']) ?>"
                                data-price="<?= e($price_text) ?>"
                                data-image="<?= e($image) ?>"
                                data-url="<?= e($product_url) ?>"
                                data-desc="<?= e((string) ($product['short_description'] ?? '')) ?>"
                            ><?= icon('bag') ?> Add to Order</button>
                        <?php else: ?>
                            <span class="btn btn--outline btn--block is-disabled">Currently Unavailable</span>
                        <?php endif; ?>

                        <div class="product-order-box__wa">
                            <span>Have a question about this piece?</span>
                            <?php if ($product_wa !== null): ?>
                                <a href="<?= e($product_wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Enquire on WhatsApp</a>
                            <?php else: ?>
                                <a href="<?= e(url('contact.php')) ?>">Contact our team</a>
                            <?php endif; ?>
                        </div>

                        <div class="product-notes">
                            <div class="product-note"><?= icon('check') ?> <span>No account needed to order</span></div>
                            <div class="product-note"><?= icon('whatsapp') ?> <span>Sent directly to our office on WhatsApp</span></div>
                            <div class="product-note"><?= icon('clock') ?> <span>Availability, pricing and delivery confirmed by our team</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--ivory-soft section--line">
        <div class="container">
            <div class="section-head">
                <div class="section-head__text">
                    <p class="eyebrow">Product Details</p>
                    <h2>About this piece.</h2>
                </div>
                <a class="section-link" href="<?= e($category_url) ?>">More in <?= e((string) $product['category_name']) ?> <?= icon('arrow-right') ?></a>
            </div>
            <div class="story-split" style="align-items:start;">
                <div class="muted" style="color:var(--stone);font-size:15px;line-height:1.85;">
                    <?php if (trim((string) ($product['description'] ?? '')) !== ''): ?>
                        <?= nl2br(e((string) $product['description'])) ?>
                    <?php else: ?>
                        <p>Speak to our team for full details, finish options and availability for this piece.</p>
                    <?php endif; ?>
                </div>
                <div class="filter-note" style="margin-top:0;">
                    <strong>Please note</strong>
                    Product photography is representative of finish and character. Natural and manufactured materials can vary slightly in tone and pattern.
                    Our team is happy to confirm the exact specification before you order.
                </div>
            </div>
        </div>
    </section>

    <?php if ($related): ?>
        <section class="related-section">
            <div class="container">
                <div class="section-head">
                    <div class="section-head__text">
                        <p class="eyebrow">You May Also Like</p>
                        <h2>Complete the scheme.</h2>
                    </div>
                    <a class="section-link" href="<?= e($category_url) ?>">View the full category <?= icon('arrow-right') ?></a>
                </div>
                <div class="product-grid">
                    <?php foreach ($related as $card_product): ?>
                        <?php include __DIR__ . '/includes/product-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
