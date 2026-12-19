<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'Share Your Experience — NOVA TILES';
$page_description = 'Share a star rating and testimonial about your NOVA TILES order. Reviews are verified against completed orders and published after moderation.';
$active_nav = '';
$body_class = 'page-testimonial';

$errors = [];
$form = [
    'display_name' => '',
    'rating'       => 0,
    'title'        => '',
    'message'      => '',
];

$lookup_ref = strtoupper(clean_input($_GET['ref'] ?? '', 30));
$lookup_token = clean_input($_GET['token'] ?? '', 64);
$manual_phone = '';
$order = null;
$existing = null;
$submitted = isset($_GET['submitted']);

if (is_post()) {
    require_csrf();

    $action = clean_input($_POST['action'] ?? 'submit', 20);

    if ($action === 'lookup') {
        $lookup_ref = strtoupper(clean_input($_POST['order_ref'] ?? '', 30));
        $manual_phone = clean_input($_POST['phone'] ?? '', 40);

        if ($lookup_ref === '') {
            $errors[] = 'Please enter your order reference.';
        }
        if ($manual_phone === '') {
            $errors[] = 'Please enter the phone number you used at checkout.';
        }

        if ($errors === []) {
            $order = resolve_testimonial_order($lookup_ref, '', $manual_phone);
            if ($order === null) {
                $errors[] = 'We could not match that order reference and phone number. Please check both and try again.';
            }
        }
    } elseif ($action === 'submit') {
        $submitted = false;
        $lookup_ref = strtoupper(clean_input($_POST['order_ref'] ?? '', 30));
        $lookup_token = clean_input($_POST['token'] ?? '', 64);
        $manual_phone = clean_input($_POST['phone'] ?? '', 40);

        $form['display_name'] = clean_input($_POST['display_name'] ?? '', 80);
        $form['title'] = clean_input($_POST['title'] ?? '', 140);
        $form['message'] = clean_input($_POST['message'] ?? '', 1600);

        $raw_rating = filter_var(
            $_POST['rating'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 5]]
        );
        $form['rating'] = $raw_rating === false ? 0 : (int) $raw_rating;

        $order = resolve_testimonial_order($lookup_ref, $lookup_token, $manual_phone);

        if ($order === null) {
            $errors[] = 'We could not verify that order. Please use your confirmation link, or enter the order reference and checkout phone number again.';
            $lookup_token = '';
        } else {
            $existing = get_order_testimonial((int) $order['id']);

            if ($existing !== null) {
                $errors[] = 'A testimonial has already been submitted for this order. Thank you!';
            } elseif (($order['status'] ?? '') !== 'completed') {
                $errors[] = 'Testimonials can be submitted once your order is marked completed.';
            } else {
                if (mb_strlen($form['display_name']) < 2) {
                    $errors[] = 'Please enter the name you would like shown with your testimonial.';
                }
                if ($form['rating'] < 1) {
                    $errors[] = 'Please choose a star rating from 1 to 5.';
                }
                if (mb_strlen($form['message']) < 20) {
                    $errors[] = 'Please write at least 20 characters about your experience.';
                }

                if ($errors === []) {
                    try {
                        $stmt = db()->prepare(
                            'INSERT INTO testimonials
                                (order_id, customer_name, display_name, rating, title, message, is_approved)
                             VALUES (?, ?, ?, ?, ?, ?, 0)'
                        );
                        $stmt->execute([
                            (int) $order['id'],
                            (string) $order['customer_name'],
                            $form['display_name'],
                            $form['rating'],
                            $form['title'] !== '' ? $form['title'] : null,
                            $form['message'],
                        ]);

                        flash('success', 'Thank you! Your testimonial has been submitted for review.');
                        redirect('testimonial.php?submitted=1');
                    } catch (PDOException $e) {
                        if ((string) $e->getCode() === '23000') {
                            $existing = get_order_testimonial((int) $order['id']);
                            $errors[] = 'A testimonial has already been submitted for this order. Thank you!';
                        } else {
                            error_log('[NOVA TILES] Testimonial submission failed: ' . $e->getMessage());
                            $errors[] = 'Something went wrong while saving your testimonial. Please try again.';
                        }
                    } catch (Throwable $e) {
                        error_log('[NOVA TILES] Testimonial submission failed: ' . $e->getMessage());
                        $errors[] = 'Something went wrong while saving your testimonial. Please try again.';
                    }
                }
            }
        }
    } else {
        $errors[] = 'Unknown request. Please try again.';
    }
} elseif ($lookup_ref !== '') {
    $order = resolve_testimonial_order($lookup_ref, $lookup_token, '');

    if ($order === null) {
        if ($lookup_token !== '') {
            $errors[] = 'This testimonial link is not valid. Enter your order reference and checkout phone number below instead.';
            $lookup_token = '';
        }
    } else {
        $existing = get_order_testimonial((int) $order['id']);
    }
}

$order_is_complete = $order !== null && ($order['status'] ?? '') === 'completed';
$show_form = !$submitted && $order !== null && $existing === null && $order_is_complete;
$show_existing = !$submitted && $order !== null && $existing !== null;
$show_waiting = !$submitted && $order !== null && $existing === null && !$order_is_complete;
$show_lookup = !$submitted && !$show_form && !$show_existing && !$show_waiting;

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <a href="<?= e(url('testimonials.php')) ?>">Testimonials</a>
                <span class="breadcrumb__sep">/</span>
                <span>Share Your Experience</span>
            </nav>
            <p class="eyebrow">Verified Customer Stories</p>
            <h1>Share Your NOVA TILES Experience</h1>
            <p class="page-hero__text">
                Your review helps other homeowners choose their tiles, taps and bathroom finishes with confidence.
                We accept one testimonial per completed order and publish approved reviews on our website.
            </p>
        </div>
    </section>

    <section class="testimonial-section">
        <div class="container">
            <div class="testimonial-layout">
                <div class="testimonial-main">
                    <?php if ($errors): ?>
                        <div class="form-alert" role="alert">
                            <div>
                                <?php foreach ($errors as $error): ?>
                                    <p style="margin:0 0 4px;"><?= e($error) ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($submitted): ?>
                        <div class="form-card testimonial-status">
                            <span class="confirm-icon"><?= icon('check') ?></span>
                            <p class="eyebrow eyebrow--center">Review Received</p>
                            <h2>Thank you for sharing your experience.</h2>
                            <p>
                                Your testimonial has been sent to our team for review. Once approved, it will appear
                                with other verified customer stories on our website.
                            </p>
                            <div class="hero__actions" style="justify-content:center;margin-top:22px;">
                                <a class="btn btn--gold" href="<?= e(url('testimonials.php')) ?>">Read Customer Stories</a>
                                <a class="btn btn--outline" href="<?= e(url('products.php')) ?>">Continue Shopping</a>
                            </div>
                        </div>
                    <?php elseif ($show_existing): ?>
                        <div class="form-card testimonial-status">
                            <p class="eyebrow">Testimonial Received</p>
                            <h2>Thank you, <?= e((string) $existing['display_name']) ?>.</h2>
                            <p>Your review is already linked to order <strong><?= e((string) $order['order_ref']) ?></strong>.</p>
                            <div class="testimonial-quote">
                                <div class="testimonial-quote__top">
                                    <?= rating_stars((int) $existing['rating']) ?>
                                    <span class="pill <?= (int) $existing['is_approved'] === 1 ? 'pill--completed' : 'pill--new' ?>">
                                        <?= (int) $existing['is_approved'] === 1 ? 'Published' : 'Awaiting review' ?>
                                    </span>
                                </div>
                                <?php if (trim((string) ($existing['title'] ?? '')) !== ''): ?>
                                    <h3><?= e((string) $existing['title']) ?></h3>
                                <?php endif; ?>
                                <blockquote><?= nl2br(e((string) $existing['message'])) ?></blockquote>
                            </div>
                            <p class="field-hint">
                                <?= (int) $existing['is_approved'] === 1
                                    ? 'Your testimonial is live on our customer stories page.'
                                    : 'Our team will publish it after a quick review.' ?>
                            </p>
                            <div class="hero__actions" style="justify-content:center;margin-top:18px;">
                                <a class="btn btn--gold" href="<?= e(url('testimonials.php')) ?>">Read Customer Stories</a>
                            </div>
                        </div>
                    <?php elseif ($show_waiting): ?>
                        <div class="form-card testimonial-status">
                            <span class="confirm-icon"><?= icon('clock') ?></span>
                            <p class="eyebrow eyebrow--center">Almost Ready</p>
                            <h2>Your order is not marked complete yet.</h2>
                            <p>
                                Order <strong><?= e((string) $order['order_ref']) ?></strong> is currently
                                <strong><?= e(order_status_label($order['status'] ?? null)) ?></strong>.
                                Testimonials open once your order has been delivered or collected.
                            </p>
                            <p class="field-hint">Keep this link and come back after your order is complete to share your experience.</p>
                            <div class="hero__actions" style="justify-content:center;margin-top:18px;">
                                <a class="btn btn--gold" href="<?= e(url('testimonials.php')) ?>">Read Customer Stories</a>
                            </div>
                        </div>
                    <?php elseif ($show_form): ?>
                        <form class="form-card testimonial-form" method="post" action="<?= e(url('testimonial.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="submit">
                            <input type="hidden" name="order_ref" value="<?= e((string) $order['order_ref']) ?>">
                            <?php if ($lookup_token !== ''): ?>
                                <input type="hidden" name="token" value="<?= e($lookup_token) ?>">
                            <?php else: ?>
                                <input type="hidden" name="phone" value="<?= e($manual_phone) ?>">
                            <?php endif; ?>

                            <p class="eyebrow">Verified Order</p>
                            <h2>Write Your Review</h2>
                            <p class="form-intro">
                                Reviewing order <strong><?= e((string) $order['order_ref']) ?></strong>.
                                Your display name and review will be public once approved.
                            </p>

                            <div class="form-grid">
                                <div class="field field--full">
                                    <label for="display_name">Display Name <span aria-hidden="true">*</span></label>
                                    <input type="text" id="display_name" name="display_name" value="<?= e($form['display_name']) ?>" required maxlength="80" placeholder="e.g. Jane W. or the Wanjiku family">
                                    <span class="field-hint">Use the name you are comfortable showing publicly.</span>
                                </div>

                                <div class="field field--full">
                                    <label id="rating-label">Your Rating <span aria-hidden="true">*</span></label>
                                    <div class="rating-input" role="radiogroup" aria-labelledby="rating-label">
                                        <?php foreach (testimonial_rating_options() as $rating_value => $rating_label): ?>
                                            <label class="rating-option">
                                                <input type="radio" name="rating" value="<?= (int) $rating_value ?>" <?= $form['rating'] === (int) $rating_value ? 'checked' : '' ?> required>
                                                <span class="rating-option__box">
                                                    <?= icon('star') ?>
                                                    <strong><?= (int) $rating_value ?></strong>
                                                    <small><?= e($rating_label) ?></small>
                                                </span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="field field--full">
                                    <label for="title">Review Title <span class="optional">(optional)</span></label>
                                    <input type="text" id="title" name="title" value="<?= e($form['title']) ?>" maxlength="140" placeholder="e.g. Great tiles and helpful delivery">
                                </div>

                                <div class="field field--full">
                                    <label for="message">Your Review <span aria-hidden="true">*</span></label>
                                    <textarea id="message" name="message" required minlength="20" maxlength="1600" placeholder="Tell us about the products, service, delivery or pickup experience."><?= e($form['message']) ?></textarea>
                                    <span class="field-hint">At least 20 characters. Please do not include bank details or other sensitive information.</span>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button class="btn btn--gold btn--block" type="submit"><?= icon('star') ?> Submit Testimonial</button>
                                <p class="field-hint" style="margin-top:12px;text-align:center;">
                                    Reviews are moderated before publishing. Submitting does not change your order.
                                </p>
                            </div>

                            <p class="field-hint" style="margin-top:16px;text-align:center;">
                                <a class="text-link" href="<?= e(url('testimonial.php')) ?>">Not your order? Start over</a>
                            </p>
                        </form>
                    <?php else: ?>
                        <form class="form-card testimonial-lookup" method="post" action="<?= e(url('testimonial.php')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="lookup">
                            <p class="eyebrow">Order Verification</p>
                            <h2>Find Your Order</h2>
                            <p class="form-intro">
                                Enter your order reference and the phone number used at checkout. For privacy, both
                                must match the order before you can write a review.
                            </p>

                            <div class="form-grid">
                                <div class="field field--full">
                                    <label for="order_ref">Order Reference <span aria-hidden="true">*</span></label>
                                    <input type="text" id="order_ref" name="order_ref" value="<?= e($lookup_ref) ?>" required maxlength="30" placeholder="e.g. NT-260101-A1B2C3" autocomplete="off">
                                    <span class="field-hint">You will find this on your order confirmation page or WhatsApp message.</span>
                                </div>

                                <div class="field field--full">
                                    <label for="phone">Checkout Phone Number <span aria-hidden="true">*</span></label>
                                    <input type="tel" id="phone" name="phone" value="<?= e($manual_phone) ?>" required maxlength="40" placeholder="e.g. 0712 345 678" autocomplete="tel">
                                    <span class="field-hint">Use the same Kenyan mobile number you entered when ordering.</span>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button class="btn btn--gold btn--block" type="submit"><?= icon('search') ?> Find My Order</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <aside class="testimonial-aside">
                    <div class="testimonial-aside__card">
                        <p class="eyebrow">How It Works</p>
                        <h2>Real orders. Honest feedback.</h2>
                        <p>
                            Every published testimonial comes from a customer with a verified NOVA TILES order, so
                            you can trust what you read.
                        </p>
                        <ol class="testimonial-steps">
                            <li><span>1</span> Verify your completed order using its private link or your order reference and phone number.</li>
                            <li><span>2</span> Choose a star rating and write a short review.</li>
                            <li><span>3</span> Our team approves your review before it appears on the website.</li>
                        </ol>
                        <a class="text-link" href="<?= e(url('testimonials.php')) ?>">Read customer stories <?= icon('arrow-right') ?></a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
