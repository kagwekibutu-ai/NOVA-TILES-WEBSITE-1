<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'NOVA TILES — Tiles, Taps & Bathroom Finishes in Ruiru';
$page_description = 'NOVA TILES in Ruiru, Kiambu County brings together floor and wall tiles, tile adhesive, taps, bathroom toilets, wash-hand basins and showers. Browse the collection and order on WhatsApp.';
$active_nav = 'home';
$body_class = 'page-home page-home--arta';

$hero_wa_link = whatsapp_configured() ? whatsapp_url(setting('whatsapp_greeting')) : null;

$home_collections = [
    [
        'label' => 'Taps',
        'note'  => 'Mixers & fittings',
        'href'  => url('department.php?slug=taps'),
        'image' => 'assets/images/departments/taps.jpg',
        'alt'   => 'Basin mixer taps on display at the NOVA TILES showroom',
    ],
    [
        'label' => 'Bathroom Toilets',
        'note'  => 'Suites & cisterns',
        'href'  => url('department.php?slug=toilets'),
        'image' => 'assets/images/departments/toilets.jpg',
        'alt'   => 'Toilet suites and cisterns on display at the NOVA TILES showroom',
    ],
    [
        'label'       => 'Wash-Hand Basins',
        'note'        => 'Basins & accessories',
        'href'        => url('department.php?slug=basins'),
        'image'       => 'assets/images/departments/wash-basin-types.jpg',
        'alt'         => 'Illustrated guide to nine wash-hand basin types: drop-in, undermount, vessel, pedestal, wall-mount, corner, trough, semi-recessed and washstand',
        'media_class' => 'arta-cat__media--contain',
        'width'       => 1061,
        'height'      => 1061,
    ],
    [
        'label' => 'Showers',
        'note'  => 'Heads, sets & valves',
        'href'  => url('department.php?slug=showers'),
        'image' => 'assets/images/departments/showers.jpg',
        'alt'   => 'Shower columns, rainfall heads and body jets on display at the NOVA TILES showroom',
    ],
    [
        'label' => 'Floor Tiles',
        'note'  => 'Stone, marble & ceramic',
        'href'  => url('products.php?category=floor-tiles'),
        'image' => 'assets/images/categories/floor-tiles.jpg',
        'alt'   => 'Large-format grey stone-look porcelain floor tiles in a living room',
    ],
    [
        'label' => 'Wall Tiles',
        'note'  => 'Polished & decorative',
        'href'  => url('products.php?category=wall-tiles'),
        'image' => 'assets/images/categories/wall-tiles.jpg',
        'alt'   => 'Polished marble-effect wall tiles on a showroom display',
    ],
    [
        'label'       => 'Tile Adhesive',
        'note'        => 'Strong, lasting bond',
        'href'        => url('department.php?slug=tile-adhesive'),
        'image'       => 'assets/images/categories/tile-adhesive.png',
        'alt'         => 'Bag of ADT Industries Tile Adhesive with the words strong bond, lasting finish',
        'media_class' => 'arta-cat__media--contain',
        'width'       => 305,
        'height'      => 305,
    ],
];

$showroom_displays = showroom_displays();

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <!-- Hero -->
    <section class="arta-hero" aria-label="NOVA TILES">
        <img class="arta-hero__bg" src="<?= e(image_url(setting('hero_image'))) ?>" alt="Contemporary interior finished with large-format tiles, warm wood tones and calm neutral surfaces" fetchpriority="high">
        <span class="arta-hero__shade" aria-hidden="true"></span>

        <div class="arta-hero__content">
            <h1 class="arta-hero__logo">
                <span class="arta-hero__word">NOVA</span>
                <span class="arta-hero__sub">TILES</span>
            </h1>
            <div class="arta-hero__actions">
                <a class="pill-btn pill-btn--glass" href="<?= e(url('products.php')) ?>">Explore the collection <?= icon('arrow-right') ?></a>
            </div>
        </div>
    </section>

    <!-- Introduction -->
    <section class="section arta-intro" id="intro">
        <div class="container arta-intro__grid">
            <h2 class="arta-intro__title">Finishes for the home you love coming back to.</h2>
            <div class="arta-intro__copy">
                <p>
                    NOVA TILES brings together floor and wall tiles, tile adhesive, taps, bathroom toilets,
                    wash-hand basins and showers — chosen to sit beautifully together across one room or a whole home.
                </p>
                <p>
                    Browse at your own pace, add what you like to your order list and continue with our team on
                    WhatsApp for availability, guidance and a personal quotation.
                </p>
            </div>
        </div>
    </section>

    <!-- Collections cards -->
    <section class="section arta-cats" aria-labelledby="collections-heading">
        <div class="container">
            <h2 class="visually-hidden" id="collections-heading">Shop by collection</h2>
            <div class="arta-cat-grid">
                <?php foreach ($home_collections as $collection): ?>
                    <a class="arta-cat" href="<?= e($collection['href']) ?>">
                        <span class="arta-cat__media<?= !empty($collection['media_class']) ? ' ' . e($collection['media_class']) : '' ?>">
                            <img src="<?= e(url($collection['image'])) ?>" alt="<?= e($collection['alt']) ?>" loading="lazy" width="<?= (int) ($collection['width'] ?? 600) ?>" height="<?= (int) ($collection['height'] ?? 900) ?>">
                        </span>
                        <span class="arta-cat__label">
                            <span class="arta-cat__name"><?= e($collection['label']) ?></span>
                            <span class="arta-cat__note"><?= e($collection['note']) ?></span>
                        </span>
                        <span class="arta-cat__rule" aria-hidden="true"></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Showroom displays -->
    <?php if ($showroom_displays): ?>
        <section class="section showroom-section" id="showroom">
            <div class="container">
                <div class="section-head showroom-section__head">
                    <div class="section-head__text">
                        <p class="eyebrow">From Our Showroom</p>
                        <h2>Real displays. The items are listed beside them.</h2>
                        <p>Our own showroom photographs, paired with examples of the items sold at the shop. Browse the list on the left, then look at how the pieces sit in a real display on the right.</p>
                    </div>
                    <a class="section-link" href="<?= e(url('collections.php#showroom')) ?>">All collections &amp; displays <?= icon('arrow-right') ?></a>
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

    <!-- Consultation band -->
    <section class="arta-cta">
        <div class="container arta-cta__inner">
            <figure class="arta-cta__decor" aria-hidden="true">
                <img src="<?= e(url('assets/images/products/stone-effect-countertop-basin.jpg')) ?>" alt="" loading="lazy">
            </figure>
            <div class="arta-cta__content">
                <h2>Let&rsquo;s create an interior that feels right every day.</h2>
                <a class="pill-btn pill-btn--dark" href="<?= e(url('contact.php')) ?>">Get a consultation <?= icon('arrow-right') ?></a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
