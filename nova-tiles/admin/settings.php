<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Site Settings';
$active_admin = 'settings';

$values = get_settings(true);
$errors = [];

if (is_post()) {
    require_csrf();

    $values['whatsapp_number'] = trim((string) ($_POST['whatsapp_number'] ?? ''));
    $values['whatsapp_greeting'] = clean_input($_POST['whatsapp_greeting'] ?? '', 500);
    $values['phone_number'] = trim((string) ($_POST['phone_number'] ?? ''));
    $values['email'] = trim((string) ($_POST['email'] ?? ''));
    $values['address'] = clean_input($_POST['address'] ?? '', 190);
    $values['business_hours'] = clean_input($_POST['business_hours'] ?? '', 190);
    $values['maps_embed'] = trim((string) ($_POST['maps_embed'] ?? ''));
    $values['promo_enabled'] = isset($_POST['promo_enabled']) ? '1' : '0';
    $values['promo_text'] = clean_input($_POST['promo_text'] ?? '', 160);
    $values['hero_eyebrow'] = clean_input($_POST['hero_eyebrow'] ?? '', 140);
    $values['hero_heading'] = clean_input($_POST['hero_heading'] ?? '', 160);
    $values['hero_text'] = clean_input($_POST['hero_text'] ?? '', 500);

    if ($values['whatsapp_number'] !== '') {
        $normalized = normalize_ke_whatsapp($values['whatsapp_number']);
        if ($normalized === null) {
            $errors[] = 'The WhatsApp number must be a valid Kenyan mobile number, e.g. 0712 345 678 or +254712345678.';
        } else {
            $values['whatsapp_number'] = $normalized;
        }
    }

    if ($values['phone_number'] !== '' && !preg_match('/^\+?[0-9][0-9\s().-]{5,24}$/', $values['phone_number'])) {
        $errors[] = 'Please enter a valid office phone number.';
    }

    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid office email address.';
    }

    if ($values['maps_embed'] !== '') {
        $sanitized = sanitize_maps_embed($values['maps_embed']);
        if ($sanitized === null) {
            $errors[] = 'The map must be a Google Maps embed URL or iframe copied from Google Maps.';
        } else {
            $values['maps_embed'] = $sanitized;
        }
    }

    if ($values['promo_enabled'] === '1' && $values['promo_text'] === '') {
        $errors[] = 'Please add promotion text before enabling the announcement bar.';
    }

    if ($values['hero_heading'] === '') {
        $errors[] = 'The hero heading cannot be empty.';
    }

    $new_image_path = null;
    $image_upload = $_FILES['hero_image'] ?? null;
    $has_upload = is_array($image_upload) && (int) ($image_upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($has_upload) {
        $upload = handle_image_upload($image_upload, 'banners');
        if ($upload['ok'] && $upload['path'] !== null) {
            $new_image_path = $upload['path'];
        } else {
            $errors[] = $upload['error'] !== 'no_file' ? $upload['error'] : 'The hero image could not be uploaded.';
        }
    }

    if ($errors === []) {
        if ($new_image_path !== null) {
            delete_uploaded_file($values['hero_image']);
            $values['hero_image'] = $new_image_path;
        } elseif (isset($_POST['hero_reset']) && $_POST['hero_reset'] === '1') {
            delete_uploaded_file($values['hero_image']);
            $values['hero_image'] = 'assets/images/hero-interior.jpg';
        }

        try {
            save_settings($values);
            flash('success', 'Site settings saved.');
            redirect('admin/settings.php');
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Settings save failed: ' . $e->getMessage());
            if ($new_image_path !== null) {
                delete_uploaded_file($new_image_path);
            }
            $errors[] = 'The settings could not be saved. Please try again.';
        }
    } elseif ($new_image_path !== null) {
        delete_uploaded_file($new_image_path);
    }
}

$preview_wa = normalize_ke_whatsapp($values['whatsapp_number'] ?? '');
$test_whatsapp = $preview_wa !== null ? whatsapp_url('Hello NOVA TILES, I would like to make an enquiry.') : null;

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Configuration</p>
        <h1>Site Settings</h1>
        <p>Control the storefront contact details, WhatsApp ordering, homepage hero and announcement bar.</p>
    </div>
</div>

<?php if ($errors): ?>
    <div class="admin-error">
        <?= icon('close') ?>
        <div>
            <strong>Please check the following:</strong>
            <ul style="margin:6px 0 0;padding-left:18px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form class="admin-form" method="post" action="<?= e(url('admin/settings.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="two-col">
        <div>
            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>WhatsApp Ordering</h2>
                        <p>The number that receives customer order messages.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="setup-note" style="margin-top:0;margin-bottom:18px;">
                        <?= icon($preview_wa !== null ? 'check' : 'whatsapp') ?>
                        <div>
                            <strong><?= $preview_wa !== null ? 'Ordering is live' : 'Ordering is not configured' ?></strong>
                            <?php if ($preview_wa !== null): ?>
                                Customer carts and enquiry buttons open a WhatsApp chat with +<?= e($preview_wa) ?>.
                            <?php else: ?>
                                Until a valid number is saved, order buttons and checkout are disabled on the storefront.
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="whatsapp_number">WhatsApp Number</label>
                            <input type="tel" id="whatsapp_number" name="whatsapp_number" value="<?= e((string) $values['whatsapp_number']) ?>" placeholder="e.g. 0712 345 678" maxlength="25">
                            <p class="field-help">Kenyan mobile number in international or local format. Stored as 2547XXXXXXXX.</p>
                        </div>

                        <?php if ($test_whatsapp): ?>
                            <div class="form-field">
                                <label>Test Connection</label>
                                <a class="btn btn--outline btn--sm" href="<?= e($test_whatsapp) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Open WhatsApp chat</a>
                                <p class="field-help">Sends no message — opens the chat so you can confirm the number.</p>
                            </div>
                        <?php endif; ?>

                        <div class="form-field form-field--full">
                            <label for="whatsapp_greeting">Default WhatsApp Greeting</label>
                            <textarea id="whatsapp_greeting" name="whatsapp_greeting" rows="3" maxlength="500"><?= e((string) $values['whatsapp_greeting']) ?></textarea>
                            <p class="field-help">Pre-filled in general WhatsApp links (the header button and floating action button).</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Contact Details</h2>
                        <p>Shown in the header, footer, contact page and product enquiries.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="phone_number">Office Phone <span class="optional">optional</span></label>
                            <input type="tel" id="phone_number" name="phone_number" value="<?= e((string) $values['phone_number']) ?>" placeholder="e.g. 0712 345 678" maxlength="25">
                            <p class="field-help">Displayed and used for click-to-call links.</p>
                        </div>

                        <div class="form-field">
                            <label for="email">Office Email <span class="optional">optional</span></label>
                            <input type="email" id="email" name="email" value="<?= e((string) $values['email']) ?>" placeholder="showroom@novatiles.co.ke" maxlength="190">
                        </div>

                        <div class="form-field form-field--full">
                            <label for="address">Physical Address</label>
                            <input type="text" id="address" name="address" value="<?= e((string) $values['address']) ?>" maxlength="190" placeholder="e.g. Ruiru, Kiambu County, Kenya">
                        </div>

                        <div class="form-field form-field--full">
                            <label for="business_hours">Business Hours <span class="optional">optional</span></label>
                            <input type="text" id="business_hours" name="business_hours" value="<?= e((string) $values['business_hours']) ?>" maxlength="190" placeholder="e.g. Mon – Sat, 8:00 AM – 6:00 PM">
                        </div>

                        <div class="form-field form-field--full">
                            <label for="maps_embed">Google Maps Embed <span class="optional">optional</span></label>
                            <textarea id="maps_embed" name="maps_embed" rows="3" placeholder="Paste the embed URL or full &lt;iframe&gt; snippet from Google Maps"><?= e((string) $values['maps_embed']) ?></textarea>
                            <p class="field-help">Open Google Maps → Share → Embed a map → Copy HTML, then paste it here. Only Google Maps sources are accepted.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Homepage Hero</h2>
                        <p>The first impression on the storefront.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-field">
                        <label for="hero_eyebrow">Eyebrow</label>
                        <input type="text" id="hero_eyebrow" name="hero_eyebrow" value="<?= e((string) $values['hero_eyebrow']) ?>" maxlength="140">
                    </div>

                    <div class="form-field">
                        <label for="hero_heading">Heading</label>
                        <input type="text" id="hero_heading" name="hero_heading" value="<?= e((string) $values['hero_heading']) ?>" maxlength="160" required>
                    </div>

                    <div class="form-field">
                        <label for="hero_text">Supporting Text</label>
                        <textarea id="hero_text" name="hero_text" rows="4" maxlength="500"><?= e((string) $values['hero_text']) ?></textarea>
                    </div>

                    <div class="image-field">
                        <img class="image-preview" id="hero-image-preview" src="<?= e(image_url($values['hero_image'] ?? null)) ?>" alt="Hero image preview">
                        <div class="image-field__controls">
                            <input type="file" id="hero-image" name="hero_image" accept="image/jpeg,image/png,image/webp">
                            <p class="field-help">Landscape JPG, PNG or WebP up to 4&nbsp;MB. Recommended 1600&nbsp;px wide or larger.</p>
                            <label class="checkbox-row">
                                <input type="checkbox" name="hero_reset" value="1" data-remove-image="hero-image-preview">
                                Reset to the default hero image
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Announcement Bar</h2>
                        <p>A slim promotional strip above the header.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-field">
                        <label class="checkbox-row">
                            <input type="checkbox" name="promo_enabled" value="1" <?= (string) $values['promo_enabled'] === '1' ? 'checked' : '' ?>>
                            Show the announcement bar
                        </label>
                    </div>

                    <div class="form-field">
                        <label for="promo_text">Promotion Text <span class="optional">optional</span></label>
                        <input type="text" id="promo_text" name="promo_text" value="<?= e((string) $values['promo_text']) ?>" maxlength="160" placeholder="e.g. Showroom visits by appointment — call to book.">
                        <p class="field-help">Up to 160 characters. Keep it short and useful.</p>
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <div class="card-body">
                    <div class="form-actions">
                        <button class="btn btn--gold" type="submit"><?= icon('check') ?> Save Settings</button>
                        <a class="btn btn--outline" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Preview Store</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
