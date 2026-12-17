<?php
/**
 * Showroom display: items sold shown as a list on the left with the supplied
 * showroom photograph on the right.
 *
 * Expected: $display (entry from showroom_displays()). Optional: $showroom_variant ('compact').
 */
if (!isset($display) || !is_array($display)) {
    return;
}

$display_items = get_products_by_slugs($display['slugs'] ?? []);
if ($display_items === []) {
    return;
}

$display_url = showroom_display_url($display);
$display_variant = isset($showroom_variant) ? (string) $showroom_variant : '';
$display_classes = 'showroom-display' . ($display_variant !== '' ? ' showroom-display--' . preg_replace('/[^a-z0-9-]/', '', $display_variant) : '');
?>
<article class="<?= e($display_classes) ?>" id="showroom-<?= e((string) ($display['key'] ?? '')) ?>">
    <div class="showroom-display__body">
        <p class="eyebrow"><?= e((string) $display['eyebrow']) ?></p>
        <h3 class="showroom-display__title"><?= e((string) $display['title']) ?></h3>
        <p class="showroom-display__desc"><?= e((string) $display['description']) ?></p>

        <p class="showroom-display__label">Examples of items sold at the shop</p>
        <ol class="showroom-items">
            <?php foreach ($display_items as $index => $item): ?>
                <?php $item_type = trim((string) ($item['subcategory'] ?? '')); ?>
                <li>
                    <a class="showroom-item" href="<?= e(url('product.php?slug=' . rawurlencode((string) $item['slug']))) ?>">
                        <span class="showroom-item__index"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                        <span class="showroom-item__text">
                            <span class="showroom-item__name"><?= e((string) $item['name']) ?></span>
                            <?php if ($item_type !== ''): ?>
                                <span class="showroom-item__type"><?= e($item_type) ?></span>
                            <?php endif; ?>
                        </span>
                        <?= icon('arrow-right') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ol>

        <a class="btn btn--outline btn--sm showroom-display__cta" href="<?= e($display_url) ?>">
            <?= e((string) $display['link_label']) ?> <?= icon('arrow-right') ?>
        </a>
    </div>

    <figure class="showroom-display__media">
        <img src="<?= e(image_url((string) $display['image'])) ?>" alt="<?= e((string) $display['image_alt']) ?>" loading="lazy" width="900" height="675">
        <figcaption><?= e((string) $display['eyebrow']) ?></figcaption>
    </figure>
</article>
