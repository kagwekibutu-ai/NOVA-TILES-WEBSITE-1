<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'About Us — NOVA TILES, Ruiru, Kiambu County';
$page_description = 'Learn about NOVA TILES, an interior finishing and sanitary ware supplier in Ruiru, Kiambu County. A curated collection of tiles, taps, showers and bathroom essentials with WhatsApp ordering.';
$active_nav = 'about';
$body_class = 'page-about';

$wa_link = whatsapp_configured()
    ? whatsapp_url('Hello NOVA TILES, I would like to learn more about your collection and showroom.')
    : null;

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <span>About Us</span>
            </nav>
            <p class="eyebrow">About NOVA TILES</p>
            <h1>Interior finishes, thoughtfully brought together.</h1>
            <p class="page-hero__text">
                NOVA TILES is an interior finishing and sanitary ware supplier based in Ruiru, Kiambu County.
                We help clients source tiles, taps and bathroom pieces that feel considered together.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container story-split">
            <div class="story-media">
                <div class="story-media__main">
                    <img src="<?= e(url('assets/images/about-detail.jpg')) ?>" alt="Detail of a brushed brass tap against a stone basin" loading="lazy">
                </div>
                <div class="story-media__badge">
                    <strong>Ruiru</strong>
                    <span>Kiambu County<br>Kenya</span>
                </div>
            </div>

            <div class="story-copy">
                <p class="eyebrow">Our Story</p>
                <h2>A simpler way to finish a space.</h2>
                <p>
                    Choosing finishes can feel overwhelming. There are hundreds of tiles, taps and bathroom products
                    to compare — often across different suppliers. NOVA TILES exists to make that process calmer and
                    more considered.
                </p>
                <p>
                    Our collection is edited rather than endless. We look for pieces with a clear point of view:
                    natural stone character, warm wood effects, quiet chrome, confident black, and sanitary ware that
                    feels as good to use as it looks. Everything is selected to work together, so a floor, a wall and
                    a tap can belong to the same scheme.
                </p>
                <p>
                    From our base in Ruiru, we support homeowners, interior designers and contractors with product
                    guidance and a straightforward ordering process. You browse at your own pace, build a list, and
                    continue the conversation with our team on WhatsApp.
                </p>
            </div>
        </div>
    </section>

    <section class="section section--ivory-soft section--line">
        <div class="container">
            <div class="section-head section-head--center">
                <div class="section-head__text">
                    <p class="eyebrow eyebrow--center">What Guides Us</p>
                    <h2>Three ideas shape the collection.</h2>
                    <p>They keep our range focused, our advice practical and the ordering process simple.</p>
                </div>
            </div>

            <div class="values-grid">
                <div class="value-card">
                    <?= icon('gem') ?>
                    <h3>Curated with intent</h3>
                    <p>Every range is chosen for how it looks, how it wears and how it fits within a wider interior scheme.</p>
                </div>
                <div class="value-card">
                    <?= icon('guidance') ?>
                    <h3>Guidance first</h3>
                    <p>We ask about the space, the light and the way you live before recommending a finish — not the other way around.</p>
                </div>
                <div class="value-card">
                    <?= icon('grid') ?>
                    <h3>Complete by design</h3>
                    <p>Floors, walls, taps, showers and washroom details are considered together, so the room feels resolved.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-band">
        <img src="<?= e(url('assets/images/ordering-tub.jpg')) ?>" alt="Freestanding bathtub in a calm, stone-finished bathroom" loading="lazy">
        <div class="about-band__content">
            <p class="eyebrow eyebrow--center" style="color:var(--gold-light);">Our Philosophy</p>
            <h2>Beautiful rooms begin with the right finish.</h2>
            <p>
                The strongest interiors are rarely the loudest. They are built from surfaces and details that work in
                harmony — a floor that grounds the room, a wall that carries the light, a tap that feels right in the
                hand. We believe good finishes should feel inevitable, not overworked.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div class="section-head__text">
                    <p class="eyebrow">Who We Work With</p>
                    <h2>Homes, hospitality and commercial spaces.</h2>
                    <p>Our collection suits projects of different scales, from a single bathroom refresh to a full interior fit-out.</p>
                </div>
                <a class="section-link" href="<?= e(url('products.php')) ?>">Explore the collection <?= icon('arrow-right') ?></a>
            </div>

            <div class="feature-grid" style="border-color:var(--line);">
                <div class="feature-item" style="border-color:var(--line);">
                    <?= icon('user') ?>
                    <h3 style="color:var(--charcoal);">Homeowners &amp; renovators</h3>
                    <p style="color:var(--stone);">Finish a new home or refresh a bathroom with guidance at each step, without showroom pressure.</p>
                </div>
                <div class="feature-item" style="border-color:var(--line);">
                    <?= icon('service') ?>
                    <h3 style="color:var(--charcoal);">Hospitality &amp; commercial</h3>
                    <p style="color:var(--stone);">Select durable, consistent finishes for guest rooms, washrooms and customer-facing spaces.</p>
                </div>
                <div class="feature-item" style="border-color:var(--line);">
                    <?= icon('design') ?>
                    <h3 style="color:var(--charcoal);">Designers &amp; contractors</h3>
                    <p style="color:var(--stone);">Source coordinated tiles and sanitary ware, with clear references and a direct line to our team.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="cta-banner">
        <div class="cta-banner__content">
            <p class="eyebrow">Visit or Enquire</p>
            <h2>Let’s talk about your space.</h2>
            <p>
                Tell us what you are working on and we will help you narrow down the finishes, quantities and details
                that make sense for the project.
            </p>
            <div class="cta-banner__actions">
                <a class="btn btn--gold" href="<?= e(url('products.php')) ?>">Browse Products <?= icon('arrow-right') ?></a>
                <?php if ($wa_link !== null): ?>
                    <a class="btn btn--light-outline" href="<?= e($wa_link) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Chat with Our Team</a>
                <?php else: ?>
                    <a class="btn btn--light-outline" href="<?= e(url('contact.php')) ?>">Contact Us</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="cta-banner__media">
            <img src="<?= e(url('assets/images/about-bath.jpg')) ?>" alt="Modern bathroom finished in warm neutral tones with a freestanding bath" loading="lazy">
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
