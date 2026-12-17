<?php
/**
 * Reusable product card.
 * Expects: $card_product (joined product array with category_name/category_slug).
 */

$card_product = $card_product ?? [];
if ($card_product === []) {
    return;
}

$card_name = (string) $card_product['name'];
$card_category = (string) ($card_product['category_name'] ?? '');
$card_url = url('product.php?slug=' . urlencode((string) $card_product['slug']));
$card_image = image_url($card_product['image'] ?? null);
$card_price = format_price($card_product['price'] ?? null);
$card_short = (string) ($card_product['short_description'] ?? '');
$card_featured = (int) ($card_product['is_featured'] ?? 0) === 1;
$card_orderable = product_is_orderable($card_product);
?>
<article class="product-card">
    <a class="product-card__media" href="<?= e($card_url) ?>" aria-label="View <?= e($card_name) ?>">
        <img src="<?= e($card_image) ?>" alt="<?= e($card_name) ?>" loading="lazy">
        <?php if ($card_featured): ?>
            <span class="product-card__badge">Featured</span>
        <?php elseif (($card_product['price'] ?? null) === null): ?>
            <span class="product-card__badge product-card__badge--request">Price on Request</span>
        <?php endif; ?>
    </a>
    <div class="product-card__body">
        <p class="product-card__cat"><?= e($card_category) ?></p>
        <h3 class="product-card__title"><a href="<?= e($card_url) ?>"><?= e($card_name) ?></a></h3>
        <p class="product-card__meta">
            <span class="product-card__price"><?= e($card_price) ?></span>
            <span class="product-card__avail <?= e(availability_class($card_product['availability'] ?? null)) ?>"><?= e(availability_label($card_product['availability'] ?? null)) ?></span>
        </p>
        <div class="product-card__actions">
            <?php if ($card_orderable): ?>
                <button
                    class="btn btn--gold btn--sm"
                    type="button"
                    data-add-to-order
                    data-id="<?= (int) $card_product['id'] ?>"
                    data-name="<?= e($card_name) ?>"
                    data-category="<?= e($card_category) ?>"
                    data-price="<?= e($card_price) ?>"
                    data-image="<?= e($card_image) ?>"
                    data-url="<?= e($card_url) ?>"
                    data-desc="<?= e($card_short) ?>"
                >Add to Order</button>
            <?php else: ?>
                <span class="btn btn--outline btn--sm is-disabled">Unavailable</span>
            <?php endif; ?>
            <a class="icon-link" href="<?= e($card_url) ?>" aria-label="View details for <?= e($card_name) ?>">
                <?= icon('arrow-up-right') ?>
            </a>
        </div>
    </div>
</article>
