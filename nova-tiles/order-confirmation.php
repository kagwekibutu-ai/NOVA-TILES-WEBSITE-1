<?php
require_once __DIR__ . '/includes/init.php';

$ref = clean_input($_GET['ref'] ?? '', 30);
$token = clean_input($_GET['token'] ?? '', 64);
$order = $ref !== '' ? get_order_by_ref($ref) : null;

if ($order === null || $token === '' || !hash_equals((string) $order['view_token'], $token)) {
    http_response_code(404);
    $page_title = 'Order not found — NOVA TILES';
    $page_description = 'This order confirmation link is invalid or has expired.';
    $active_nav = 'products';
    $page_robots = 'noindex,nofollow';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main">
        <section class="page-hero page-hero--center">
            <div class="container">
                <p class="eyebrow eyebrow--center">Order Lookup</p>
                <h1>We could not find that order.</h1>
                <p class="page-hero__text">The confirmation link may be incomplete or no longer valid. If you have just placed an order, return to your order list or contact us on WhatsApp.</p>
                <div class="hero__actions" style="justify-content:center;">
                    <a class="btn btn--gold" href="<?= e(url('products.php')) ?>">Browse the collection</a>
                    <a class="btn btn--outline" href="<?= e(url('contact.php')) ?>">Contact us</a>
                </div>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$items = get_order_items((int) $order['id']);
$message = build_order_whatsapp_message($order, $items);
$wa_url = whatsapp_url($message);
$subtotal_display = $order['subtotal'] !== null ? format_price($order['subtotal']) : 'Request Quotation';
$fulfillment_method = order_fulfillment_method($order);
$testimonial = get_order_testimonial((int) $order['id']);

$page_title = 'Order Prepared — ' . $order['order_ref'] . ' — NOVA TILES';
$page_description = 'Your NOVA TILES order list has been prepared. Send it to our team on WhatsApp to complete your enquiry.';
$active_nav = 'products';
$page_robots = 'noindex,nofollow';
$body_class = 'page-confirmation';

$inline_script = 'window.setTimeout(function () {'
    . ' try { window.localStorage.removeItem(' . json_encode(CART_STORAGE_KEY) . '); } catch (error) {}'
    . ' document.querySelectorAll("[data-cart-count]").forEach(function (badge) { badge.textContent = "0"; badge.hidden = true; });'
    . ($wa_url !== null
        ? ' try { window.open(' . json_encode($wa_url) . ', "_blank", "noopener"); } catch (error) {}'
        : '')
    . ' }, 900);';

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="confirm-section">
        <div class="container">
            <div class="confirm-head">
                <span class="confirm-icon"><?= icon('check') ?></span>
                <p class="eyebrow eyebrow--center">Order Prepared</p>
                <h1>Your order is ready for WhatsApp.</h1>
                <p>
                    We have saved your order details. To deliver them to our team, please send the prepared WhatsApp
                    message so we can confirm availability, pricing and next steps with you.
                </p>
                <div class="confirm-ref">
                    <span>Order Reference</span>
                    <strong><?= e((string) $order['order_ref']) ?></strong>
                </div>
            </div>

            <div class="confirm-layout">
                <div class="confirm-wa">
                    <div class="confirm-instruction">
                        <?= icon('whatsapp') ?>
                        <span>
                            Your order details are ready in WhatsApp. Please press <strong>SEND</strong> in the
                            WhatsApp chat so our team receives the order.
                        </span>
                    </div>

                    <?php if ($wa_url !== null): ?>
                        <a class="btn btn--gold btn--block" id="wa-open" href="<?= e($wa_url) ?>" target="_blank" rel="noopener">
                            <?= icon('whatsapp') ?> Open WhatsApp &amp; Send Order
                        </a>
                        <p class="field-hint" style="margin-top:10px;">
                            If WhatsApp does not open automatically, tap the button above.
                        </p>
                    <?php else: ?>
                        <div class="form-alert form-alert--info">
                            <?= icon('clock') ?>
                            <div>WhatsApp ordering is not available at the moment. Please call or email our office and we will assist you with this order reference.</div>
                        </div>
                        <a class="btn btn--dark btn--block" href="<?= e(url('contact.php')) ?>">Contact our office</a>
                    <?php endif; ?>

                    <div class="modal__actions" style="margin-top:12px;">
                        <button class="btn btn--outline btn--block" type="button" data-copy-target="#order-message">
                            Copy Order Message
                        </button>
                        <a class="btn btn--outline btn--block" href="<?= e(url('products.php')) ?>">Continue Shopping</a>
                    </div>

                    <?php if (($order['status'] ?? '') === 'completed'): ?>
                        <div class="confirm-review">
                            <?php if ($testimonial === null): ?>
                                <p class="eyebrow">Share Your Experience</p>
                                <h2>How did we do?</h2>
                                <p>Your order is complete. Leave a star rating and a short review to help other homeowners choose with confidence.</p>
                                <a class="btn btn--gold btn--block" href="<?= e(testimonial_page_url($order)) ?>">
                                    <?= icon('star') ?> Leave a Testimonial
                                </a>
                            <?php else: ?>
                                <p class="eyebrow">Thank You</p>
                                <h2>Your review is with our team.</h2>
                                <p>
                                    <?= (int) $testimonial['is_approved'] === 1
                                        ? 'Your testimonial has been published on our website.'
                                        : 'We have received your testimonial and will publish it after a quick review.' ?>
                                </p>
                                <a class="btn btn--outline btn--block" href="<?= e(url('testimonials.php')) ?>">Read Customer Stories</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <p class="confirm-wa__preview-label" style="margin-top:24px;font-size:10px;letter-spacing:.16em;text-transform:uppercase;color:var(--stone);">
                        Message Preview
                    </p>
                    <pre class="message-preview" id="order-message"><?= e($message) ?></pre>
                </div>

                <aside class="confirm-order">
                    <h2>Order Summary</h2>

                    <?php if ($items): ?>
                        <div class="confirm-order__items">
                            <?php foreach ($items as $index => $item): ?>
                                <div class="confirm-order__item">
                                    <strong><?= $index + 1 ?>. <?= e((string) $item['product_name']) ?></strong>
                                    <span>
                                        <?= e((string) $item['category_name']) ?> · Qty <?= (int) $item['quantity'] ?>
                                        <?php if (trim((string) ($item['specifications'] ?? '')) !== ''): ?>
                                            · <?= e((string) $item['specifications']) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span><?= e(format_price($item['unit_price'] ?? null)) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="muted">No items are attached to this order.</p>
                    <?php endif; ?>

                    <div class="confirm-details">
                        <dl>
                            <div>
                                <dt>Subtotal</dt>
                                <dd style="display:flex;justify-content:space-between;gap:12px;">
                                    <span><?= e($subtotal_display) ?></span>
                                    <?php if ((int) $order['has_unpriced_items'] === 1): ?>
                                        <span style="font-size:11px;color:var(--stone);">Some items priced on request</span>
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div>
                                <dt>Name</dt>
                                <dd><?= e((string) $order['customer_name']) ?></dd>
                            </div>
                            <div>
                                <dt>Phone</dt>
                                <dd><?= e((string) $order['customer_phone']) ?></dd>
                            </div>
                            <?php if (trim((string) ($order['customer_email'] ?? '')) !== ''): ?>
                                <div>
                                    <dt>Email</dt>
                                    <dd><?= e((string) $order['customer_email']) ?></dd>
                                </div>
                            <?php endif; ?>
                            <div>
                                <dt>Preferred Contact</dt>
                                <dd><?= e(preferred_contact_label($order['preferred_contact'] ?? 'whatsapp')) ?></dd>
                            </div>
                            <div>
                                <dt>Fulfilment</dt>
                                <dd><?= e(fulfillment_method_label($fulfillment_method)) ?></dd>
                            </div>
                            <?php if ($fulfillment_method === 'pickup'): ?>
                                <div>
                                    <dt>Pickup Point</dt>
                                    <dd><?= e(pickup_location_text()) ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if (trim((string) ($order['customer_location'] ?? '')) !== ''): ?>
                                <div>
                                    <dt><?= $fulfillment_method === 'pickup' ? 'Customer Location' : 'Delivery Location' ?></dt>
                                    <dd><?= e((string) $order['customer_location']) ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if (trim((string) ($order['notes'] ?? '')) !== ''): ?>
                                <div>
                                    <dt>Additional Instructions</dt>
                                    <dd><?= nl2br(e((string) $order['notes'])) ?></dd>
                                </div>
                            <?php endif; ?>
                            <div>
                                <dt>Order Status</dt>
                                <dd><?= e(order_status_label($order['status'] ?? 'new')) ?></dd>
                            </div>
                        </dl>

                        <p class="checkout-summary__note" style="margin-top:16px;">
                            No payment has been taken. Our team will confirm pricing, availability and
                            <?= $fulfillment_method === 'pickup'
                                ? 'a collection time at ' . e(pickup_location_text()) . ' with you directly on WhatsApp.'
                                : 'delivery arrangements with you directly on WhatsApp.' ?>
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
