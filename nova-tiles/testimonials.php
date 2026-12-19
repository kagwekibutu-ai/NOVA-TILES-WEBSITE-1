<?php
require_once __DIR__ . '/includes/init.php';

$testimonials = get_approved_testimonials(24);
$summary = testimonial_summary($testimonials);

$page_title = 'Customer Testimonials & Reviews — NOVA TILES';
$page_description = 'Read verified customer testimonials and star ratings from NOVA TILES customers in Ruiru and across Kenya. Share your own experience after a completed order.';
$active_nav = '';
$body_class = 'page-testimonials';

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <span>Testimonials</span>
            </nav>
            <p class="eyebrow">Customer Stories</p>
            <h1>Trusted Tiles, Taps &amp; Bathroom Finishes</h1>
            <p class="page-hero__text">
                Read honest feedback from customers who have completed an order with NOVA TILES.
                Every review is linked to a verified order and published after moderation.
            </p>

            <?php if ((int) $summary['count'] > 0): ?>
                <div class="testimonials-summary">
                    <?= rating_stars((int) round((float) $summary['average'])) ?>
                    <span>
                        <strong><?= e(number_format((float) $summary['average'], 1)) ?> out of 5</strong>
                        from <?= (int) $summary['count'] ?> verified review<?= (int) $summary['count'] === 1 ? '' : 's' ?>
                    </span>
                </div>
            <?php endif; ?>

            <div class="hero__actions" style="margin-top:24px;">
                <a class="btn btn--gold" href="<?= e(url('testimonial.php')) ?>"><?= icon('star') ?> Share Your Experience</a>
                <a class="btn btn--outline" href="<?= e(url('products.php')) ?>">Browse the Catalogue</a>
            </div>
        </div>
    </section>

    <section class="testimonial-section">
        <div class="container">
            <?php if ($testimonials): ?>
                <div class="testimonial-grid">
                    <?php foreach ($testimonials as $testimonial): ?>
                        <?php
                        $created_ts = strtotime((string) ($testimonial['created_at'] ?? ''));
                        $created_label = $created_ts ? date('M Y', $created_ts) : '';
                        ?>
                        <article class="testimonial-card">
                            <div class="testimonial-card__top">
                                <?= rating_stars((int) $testimonial['rating']) ?>
                                <span class="testimonial-card__verified">
                                    <?= icon('shield') ?> Verified order
                                </span>
                            </div>

                            <?php if (trim((string) ($testimonial['title'] ?? '')) !== ''): ?>
                                <h2><?= e((string) $testimonial['title']) ?></h2>
                            <?php endif; ?>

                            <blockquote><?= nl2br(e((string) $testimonial['message'])) ?></blockquote>

                            <footer class="testimonial-card__footer">
                                <span class="testimonial-card__avatar" aria-hidden="true">
                                    <?= e(mb_strtoupper(mb_substr(trim((string) $testimonial['display_name']), 0, 1))) ?>
                                </span>
                                <div>
                                    <strong><?= e((string) $testimonial['display_name']) ?></strong>
                                    <span>
                                        Verified customer<?= $created_label !== '' ? ' · ' . e($created_label) : '' ?>
                                    </span>
                                </div>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="testimonial-cta">
                    <div>
                        <p class="eyebrow">Bought from us recently?</p>
                        <h2>Your feedback helps the next homeowner choose well.</h2>
                    </div>
                    <a class="btn btn--gold" href="<?= e(url('testimonial.php')) ?>"><?= icon('star') ?> Leave a Review</a>
                </div>
            <?php else: ?>
                <div class="form-card testimonial-empty">
                    <?= icon('star') ?>
                    <p class="eyebrow eyebrow--center">Customer Stories</p>
                    <h2>Be the first to share your experience.</h2>
                    <p>
                        We are collecting verified reviews from customers whose orders have been completed.
                        If you have ordered from NOVA TILES, we would love to hear how it went.
                    </p>
                    <div class="hero__actions" style="justify-content:center;margin-top:22px;">
                        <a class="btn btn--gold" href="<?= e(url('testimonial.php')) ?>"><?= icon('star') ?> Share Your Experience</a>
                        <a class="btn btn--outline" href="<?= e(url('products.php')) ?>">Browse the Catalogue</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
