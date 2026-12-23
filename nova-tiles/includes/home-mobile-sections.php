<?php
$mobile_categories = get_categories(true);
$mobile_featured = [];
try {
    $mobile_featured = db()->query(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM products p
         LEFT JOIN product_categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND p.is_featured = 1
         ORDER BY p.id ASC
         LIMIT 4'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Could not load mobile featured products: ' . $e->getMessage());
}
$mobile_collections = array_slice($home_collections ?? [], 0, 4);
$mobile_wa_link = whatsapp_configured()
    ? whatsapp_url('Hello NOVA TILES, I would like to make an enquiry about your products and services.')
    : null;
$mobile_phone_display = office_phone_display();
$mobile_phone_href = office_phone_href();
$mobile_address = trim((string) setting('address'));
if ($mobile_address === '') {
    $mobile_address = 'Ruiru, Kiambu County, Kenya';
}
$mobile_enquiry_form = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
?>

<section class="section home-mobile home-mobile--catalogue" id="catalogue" aria-labelledby="home-mobile-catalogue-title">
    <div class="container">
        <p class="eyebrow">Catalogue</p>
        <h2 id="home-mobile-catalogue-title">Find the right finish for every room.</h2>
        <p class="home-mobile__lead">Start with a category, then explore a few featured pieces from the collection. Every product can be added to your order list.</p>

        <div class="home-mobile__cats">
            <?php foreach ($mobile_categories as $category): ?>
                <a href="<?= e(url('products.php?category=' . rawurlencode((string) $category['slug']))) ?>">
                    <span><?= e((string) $category['name']) ?></span>
                    <span><?= (int) ($category['product_count'] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($mobile_featured): ?>
            <div class="home-mobile__subhead">
                <h3>Featured pieces</h3>
                <span>Selected highlights</span>
            </div>
            <div class="home-mobile__products">
                <?php foreach ($mobile_featured as $mobile_product): ?>
                    <?php $card_product = $mobile_product; include __DIR__ . '/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a class="btn btn--gold btn--block" href="<?= e(url('products.php')) ?>">Open the full catalogue <?= icon('arrow-right') ?></a>
    </div>
</section>

<section class="section home-mobile home-mobile--collections" id="collections" aria-labelledby="home-mobile-collections-title">
    <div class="container">
        <p class="eyebrow">Collections</p>
        <h2 id="home-mobile-collections-title">Complete ranges for a coordinated space.</h2>
        <p class="home-mobile__lead">Our main collections bring taps, sanitary ware, showers and tiling together — with showroom displays and product types to browse.</p>

        <?php if ($mobile_collections): ?>
            <div class="home-mobile__collections">
                <?php foreach ($mobile_collections as $collection): ?>
                    <a class="home-mobile__collection" href="<?= e((string) $collection['href']) ?>">
                        <img src="<?= e(url((string) $collection['image'])) ?>" alt="<?= e((string) $collection['alt']) ?>" loading="lazy">
                        <span class="home-mobile__collection-text">
                            <strong><?= e((string) $collection['label']) ?></strong>
                            <small><?= e((string) $collection['note']) ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a class="btn btn--gold btn--block" href="<?= e(url('collections.php')) ?>">Explore all collections <?= icon('arrow-right') ?></a>
    </div>
</section>

<section class="section home-mobile home-mobile--about home-mobile--dark" id="about" aria-labelledby="home-mobile-about-title">
    <div class="container">
        <p class="eyebrow">About NOVA TILES</p>
        <h2 id="home-mobile-about-title">A simpler way to finish a space.</h2>
        <figure class="home-mobile__about-media">
            <img src="<?= e(url('assets/images/about-detail.jpg')) ?>" alt="Detail of a tap against a stone basin at NOVA TILES" loading="lazy">
        </figure>
        <p class="home-mobile__lead">Based in Ruiru, Kiambu County, NOVA TILES is an interior finishing and sanitary ware supplier for homeowners, designers and contractors. We help you choose pieces that sit beautifully together, then order on WhatsApp with guidance from our team.</p>
        <div class="home-mobile__stats">
            <div><strong>Ruiru</strong><span>Kiambu County</span></div>
            <div><strong>5</strong><span>Core ranges</span></div>
            <div><strong>Direct</strong><span>WhatsApp orders</span></div>
        </div>
        <div class="home-mobile__actions">
            <a class="btn btn--gold" href="<?= e(url('about.php')) ?>">More about us</a>
            <?php if ($mobile_wa_link !== null): ?>
                <a class="btn btn--outline btn--light" href="<?= e($mobile_wa_link) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section home-mobile home-mobile--contact" id="contact" aria-labelledby="home-mobile-contact-title">
    <div class="container">
        <p class="eyebrow">Contact</p>
        <h2 id="home-mobile-contact-title">We would love to hear about your project.</h2>
        <p class="home-mobile__lead">Visit us in Ruiru, call, or send an enquiry below. Our team can help with product selection, availability and quotations.</p>

        <div class="home-mobile__contact-info">
            <div class="home-mobile__contact-item">
                <?= icon('pin') ?>
                <div><strong>Visit Us</strong><p><?= e($mobile_address) ?></p></div>
            </div>
            <?php if ($mobile_phone_display !== '' && $mobile_phone_href !== null): ?>
                <div class="home-mobile__contact-item">
                    <?= icon('phone') ?>
                    <div><strong>Call Us</strong><p><a href="<?= e($mobile_phone_href) ?>"><?= e($mobile_phone_display) ?></a></p></div>
                </div>
            <?php endif; ?>
            <?php if ($mobile_wa_link !== null): ?>
                <div class="home-mobile__contact-item">
                    <?= icon('whatsapp') ?>
                    <div><strong>WhatsApp</strong><p><a href="<?= e($mobile_wa_link) ?>" target="_blank" rel="noopener"><?= e(whatsapp_display()) ?></a></p></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="form-card">
            <h3>Send an Enquiry</h3>
            <p class="form-intro">Complete the form and our team will respond as soon as possible.</p>
            <form method="post" action="<?= e(url('contact.php')) ?>" novalidate>
                <?= csrf_field() ?>
                <div class="field" style="position:absolute;left:-9999px;" aria-hidden="true">
                    <label for="mobile-website">Website</label>
                    <input type="text" id="mobile-website" name="website" tabindex="-1" autocomplete="off">
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="mobile-name">Full Name <span aria-hidden="true">*</span></label>
                        <input type="text" id="mobile-name" name="name" value="<?= e($mobile_enquiry_form['name']) ?>" required autocomplete="name" maxlength="120" placeholder="Your name">
                    </div>
                    <div class="field">
                        <label for="mobile-email">Email <span aria-hidden="true">*</span></label>
                        <input type="email" id="mobile-email" name="email" value="<?= e($mobile_enquiry_form['email']) ?>" required autocomplete="email" maxlength="190" placeholder="you@example.com">
                    </div>
                    <div class="field">
                        <label for="mobile-phone">Phone <span class="optional">(optional)</span></label>
                        <input type="tel" id="mobile-phone" name="phone" value="<?= e($mobile_enquiry_form['phone']) ?>" autocomplete="tel" maxlength="40" placeholder="e.g. 0712 345 678">
                    </div>
                    <div class="field">
                        <label for="mobile-subject">Subject <span class="optional">(optional)</span></label>
                        <input type="text" id="mobile-subject" name="subject" value="<?= e($mobile_enquiry_form['subject']) ?>" maxlength="160" placeholder="e.g. Bathroom tiles enquiry">
                    </div>
                    <div class="field field--full">
                        <label for="mobile-message">Message <span aria-hidden="true">*</span></label>
                        <textarea id="mobile-message" name="message" required maxlength="2000" placeholder="Tell us about your project, the products you are interested in, or the question you have."><?= e($mobile_enquiry_form['message']) ?></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn--gold btn--block" type="submit"><?= icon('send') ?> Send Message</button>
                    <p class="field-hint" style="margin-top:12px;text-align:center;">Your details are only used to respond to this enquiry. No account is created.</p>
                </div>
            </form>
        </div>
    </div>
</section>
