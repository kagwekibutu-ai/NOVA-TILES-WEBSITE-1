<?php
require_once __DIR__ . '/includes/init.php';

$departments = catalogue_departments();
$department_counts = catalogue_department_counts();
$showroom_displays = showroom_displays();

$page_title = 'Collections — Taps, Toilets, Basins, Showers, Tiles & Tile Adhesive — NOVA TILES';
$page_description = 'Explore the NOVA TILES collections: taps, bathroom toilets, wash-hand basins, showers, floor tiles, wall tiles and tile adhesive — organised by type with showroom displays and WhatsApp ordering.';
$active_nav = 'collections';
$body_class = 'page-collections';

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero page-hero--inner">
        <div class="container">
            <nav class="breadcrumb breadcrumb--light" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <span>Collections</span>
            </nav>
            <p class="eyebrow">Collections</p>
            <h1>Taps, toilets, basins, showers and the surfaces around them.</h1>
            <p class="page-hero__text">
                Four complete equipment ranges, tile adhesive and the floor and wall tiles that set the scene — each
                organised by product type, with our showroom displays below.
            </p>
        </div>
    </section>

    <section class="section collections-depts" id="main-categories">
        <div class="container">
            <div class="section-head">
                <div class="section-head__text">
                    <p class="eyebrow">Main Categories</p>
                    <h2>Five essential ranges, fully catalogued.</h2>
                    <p>Choose a type to go straight to the filtered catalogue, or open a range to see its showroom display and every product.</p>
                </div>
                <a class="section-link" href="<?= e(url('products.php')) ?>">Full catalogue <?= icon('arrow-right') ?></a>
            </div>

            <div class="coll-dept-list">
                <?php $dept_index = 0; ?>
                <?php foreach ($departments as $dept_slug => $dept): ?>
                    <?php
                    $dept_index++;
                    $dept_count = (int) ($department_counts[$dept_slug] ?? 0);
                    $dept_url = url('department.php?slug=' . rawurlencode($dept_slug));
                    $dept_types = catalogue_department_types($dept_slug, false);
                    $dept_image_alt = (string) ($dept['image_alt'] ?? $dept['name'] . ' display at the NOVA TILES showroom');
                    $dept_media_class = 'coll-dept__media' . (($dept['image_fit'] ?? 'cover') === 'contain' ? ' coll-dept__media--contain' : '');
                    $dept_image_width = (int) ($dept['image_width'] ?? 900);
                    $dept_image_height = (int) ($dept['image_height'] ?? 675);
                    ?>
                    <article class="coll-dept">
                        <a class="<?= e($dept_media_class) ?>" href="<?= e($dept_url) ?>" aria-label="Explore <?= e((string) $dept['name']) ?>">
                            <img src="<?= e(image_url((string) $dept['image'])) ?>" alt="<?= e($dept_image_alt) ?>" loading="lazy" width="<?= $dept_image_width ?>" height="<?= $dept_image_height ?>">
                            <span class="coll-dept__number"><?= e(sprintf('%02d', $dept_index)) ?></span>
                        </a>

                        <div class="coll-dept__body">
                            <div class="coll-dept__head">
                                <div>
                                    <p class="eyebrow"><?= e((string) $dept['eyebrow']) ?></p>
                                    <h3><a href="<?= e($dept_url) ?>"><?= e((string) $dept['name']) ?></a></h3>
                                    <p class="coll-dept__tagline"><?= e((string) $dept['tagline']) ?></p>
                                </div>
                                <p class="coll-dept__count">
                                    <strong><?= $dept_count ?></strong>
                                    <span><?= $dept_count === 1 ? 'product' : 'products' ?></span>
                                </p>
                            </div>

                            <p class="coll-dept__desc"><?= e((string) $dept['description']) ?></p>

                            <div class="coll-dept__group">
                                <p class="coll-dept__label">Types</p>
                                <ul class="coll-dept__tags">
                                    <?php foreach ($dept_types as $type_name): ?>
                                        <li>
                                            <a href="<?= e(url('department.php?slug=' . rawurlencode($dept_slug) . '&type=' . rawurlencode($type_name))) ?>"><?= e($type_name) ?></a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <?php if ($dept['accessories'] !== []): ?>
                                <div class="coll-dept__group">
                                    <p class="coll-dept__label">Accessories</p>
                                    <ul class="coll-dept__tags">
                                        <?php foreach ($dept['accessories'] as $type_name): ?>
                                            <li>
                                                <a href="<?= e(url('department.php?slug=' . rawurlencode($dept_slug) . '&type=' . rawurlencode($type_name))) ?>"><?= e($type_name) ?></a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <div class="coll-dept__actions">
                                <a class="pill-btn pill-btn--dark" href="<?= e($dept_url) ?>">Explore <?= e((string) $dept['name']) ?> <?= icon('arrow-right') ?></a>
                                <?php if ($dept['showrooms'] !== []): ?>
                                    <a class="text-link" href="<?= e($dept_url) ?>#showroom">See showroom display</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php if ($showroom_displays): ?>
        <section class="section section--ivory-soft section--line showroom-section" id="showroom">
            <div class="container">
                <div class="section-head">
                    <div class="section-head__text">
                        <p class="eyebrow">From Our Showroom</p>
                        <h2>Eight displays. Each with the items listed beside it.</h2>
                        <p>Our own showroom photographs of taps, toilets, basins, showers, kitchen sinks, floor tiles, marble-effect tiles and wall tiles. Every display lists examples of the items sold at the shop on the left, with the photo on the right.</p>
                    </div>
                    <a class="section-link" href="<?= e(url('products.php')) ?>">Open the catalogue <?= icon('arrow-right') ?></a>
                </div>

                <div class="showroom-grid">
                    <?php foreach ($showroom_displays as $display): ?>
                        <?php $showroom_variant = 'compact'; ?>
                        <?php include __DIR__ . '/includes/showroom-display.php'; ?>
                    <?php endforeach; ?>
                    <?php $showroom_variant = ''; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="arta-cta">
        <div class="container arta-cta__inner">
            <figure class="arta-cta__decor" aria-hidden="true">
                <img src="<?= e(url('assets/images/products/stone-effect-countertop-basin.jpg')) ?>" alt="" loading="lazy">
            </figure>
            <div class="arta-cta__content">
                <h2>Not sure which finish suits your space?</h2>
                <a class="pill-btn pill-btn--dark" href="<?= e(url('contact.php')) ?>">Get a consultation <?= icon('arrow-right') ?></a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
