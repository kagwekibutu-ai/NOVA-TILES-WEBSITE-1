<?php
require_once __DIR__ . '/includes/init.php';

$errors = [];
$form = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'subject' => '',
    'message' => '',
];

if (is_post()) {
    require_csrf();

    /* Simple spam trap: real visitors never see or fill this field. */
    $honeypot = trim((string) ($_POST['website'] ?? ''));
    if ($honeypot !== '') {
        flash('success', 'Thank you — your message has been received.');
        redirect('contact.php');
    }

    $form['name'] = clean_input($_POST['name'] ?? '', 120);
    $form['email'] = clean_input($_POST['email'] ?? '', 190);
    $form['phone'] = clean_input($_POST['phone'] ?? '', 40);
    $form['subject'] = clean_input($_POST['subject'] ?? '', 160);
    $form['message'] = clean_input($_POST['message'] ?? '', 2000);

    if (mb_strlen($form['name']) < 2) {
        $errors[] = 'Please enter your name.';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($form['phone'] !== '') {
        $digits = normalize_phone_digits($form['phone']);
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            $errors[] = 'Please enter a valid phone number, or leave the field empty.';
        }
    }

    if (mb_strlen($form['message']) < 10) {
        $errors[] = 'Please tell us a little more about your enquiry (at least 10 characters).';
    }

    if ($errors === []) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO contact_messages (name, email, phone, subject, message)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $form['name'],
                $form['email'],
                $form['phone'] !== '' ? $form['phone'] : null,
                $form['subject'] !== '' ? $form['subject'] : null,
                $form['message'],
            ]);

            flash('success', 'Thank you — your message has been received. Our team will get back to you shortly.');
            redirect('contact.php');
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Contact form failed: ' . $e->getMessage());
            $errors[] = 'We could not send your message just now. Please try again, or contact us on WhatsApp.';
        }
    }
}

$page_title = 'Contact NOVA TILES — Ruiru, Kiambu County';
$page_description = 'Contact NOVA TILES in Ruiru, Kiambu County for tiles, bathroom taps, showers, sanitary ware and interior finishing advice. Send an enquiry or chat on WhatsApp.';
$active_nav = 'contact';
$body_class = 'page-contact';

$wa_link = whatsapp_configured()
    ? whatsapp_url('Hello NOVA TILES, I would like to make an enquiry about your products and services.')
    : null;
$phone_display = office_phone_display();
$phone_href = office_phone_href();
$email = office_email();
$address = trim(setting('address'));
$hours = trim(setting('business_hours'));
$map_embed = sanitize_maps_embed(setting('maps_embed'));

$directions_url = null;
if ($address !== '') {
    $directions_url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
}

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <span>Contact</span>
            </nav>
            <p class="eyebrow">Get in Touch</p>
            <h1>We would love to hear about your project.</h1>
            <p class="page-hero__text">
                Ask about a product, request a quotation or simply tell us what you are working on.
                Send a message below or continue the conversation on WhatsApp.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container contact-layout">
            <div class="contact-info">
                <p class="eyebrow">Contact Details</p>
                <h2>Visit, call or write to us.</h2>
                <p>
                    Our team is available to help with product selection, availability and quotations.
                    For the quickest response, send your order list or enquiry through WhatsApp.
                </p>

                <div class="contact-cards">
                    <div class="contact-card">
                        <?= icon('pin') ?>
                        <div>
                            <h3>Visit Us</h3>
                            <p><?= e($address !== '' ? $address : 'Ruiru, Kiambu County, Kenya') ?></p>
                        </div>
                    </div>

                    <?php if ($phone_display !== '' && $phone_href !== null): ?>
                        <div class="contact-card">
                            <?= icon('phone') ?>
                            <div>
                                <h3>Call Us</h3>
                                <p><a href="<?= e($phone_href) ?>"><?= e($phone_display) ?></a></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($wa_link !== null): ?>
                        <div class="contact-card">
                            <?= icon('whatsapp') ?>
                            <div>
                                <h3>WhatsApp</h3>
                                <p><a href="<?= e($wa_link) ?>" target="_blank" rel="noopener"><?= e(whatsapp_display()) ?></a></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($email !== null): ?>
                        <div class="contact-card">
                            <?= icon('mail') ?>
                            <div>
                                <h3>Email</h3>
                                <p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($hours !== ''): ?>
                        <div class="contact-card">
                            <?= icon('clock') ?>
                            <div>
                                <h3>Business Hours</h3>
                                <p><?= e($hours) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($wa_link !== null): ?>
                    <div class="contact-wa-cta">
                        <div>
                            <strong>Prefer WhatsApp?</strong>
                            <p>Send us your order list or project questions directly.</p>
                        </div>
                        <a class="btn btn--gold btn--sm" href="<?= e($wa_link) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Chat Now</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="form-card">
                <h2>Send an Enquiry</h2>
                <p class="form-intro">Complete the form and our team will respond as soon as possible.</p>

                <?php if ($errors): ?>
                    <div class="form-alert" role="alert">
                        <div>
                            <?php foreach ($errors as $error): ?>
                                <p style="margin:0 0 4px;"><?= e($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('contact.php')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="field" style="position:absolute;left:-9999px;" aria-hidden="true">
                        <label for="website">Website</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="name">Full Name <span aria-hidden="true">*</span></label>
                            <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" required autocomplete="name" maxlength="120" placeholder="Your name">
                        </div>

                        <div class="field">
                            <label for="email">Email <span aria-hidden="true">*</span></label>
                            <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" required autocomplete="email" maxlength="190" placeholder="you@example.com">
                        </div>

                        <div class="field">
                            <label for="phone">Phone <span class="optional">(optional)</span></label>
                            <input type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" autocomplete="tel" maxlength="40" placeholder="e.g. 0712 345 678">
                        </div>

                        <div class="field">
                            <label for="subject">Subject <span class="optional">(optional)</span></label>
                            <input type="text" id="subject" name="subject" value="<?= e($form['subject']) ?>" maxlength="160" placeholder="e.g. Bathroom tiles enquiry">
                        </div>

                        <div class="field field--full">
                            <label for="message">Message <span aria-hidden="true">*</span></label>
                            <textarea id="message" name="message" required maxlength="2000" placeholder="Tell us about your project, the products you are interested in, or the question you have."><?= e($form['message']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--gold btn--block" type="submit"><?= icon('send') ?> Send Message</button>
                        <p class="field-hint" style="margin-top:12px;text-align:center;">
                            Your details are only used to respond to this enquiry. No account is created.
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($map_embed !== null): ?>
            <div class="container">
                <div class="contact-map">
                    <iframe src="<?= e($map_embed) ?>" title="NOVA TILES location on Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        <?php elseif ($address !== ''): ?>
            <div class="container">
                <div class="contact-map" style="padding:32px;display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:flex-start;gap:14px;">
                        <?= icon('pin') ?>
                        <div>
                            <h3 style="font-size:20px;margin-bottom:4px;">Find us in Ruiru</h3>
                            <p class="muted" style="margin:0;font-size:13.5px;"><?= e($address) ?></p>
                        </div>
                    </div>
                    <?php if ($directions_url !== null): ?>
                        <a class="btn btn--outline" href="<?= e($directions_url) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Get Directions</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
