<?php
/**
 * Public site footer. Closes the page and loads shared scripts.
 *
 * Optional variables before include:
 *   $page_scripts  array<string>  extra JS files inside assets/js
 *   $inline_script string         inline JS appended after the shared scripts
 */

$wa_link = whatsapp_configured() ? whatsapp_url(setting('whatsapp_greeting')) : null;
$phone_display = office_phone_display();
$phone_href = office_phone_href();
$email = office_email();
$whatsapp_display = whatsapp_display();
$footer_address = trim((string) setting('address'));
if ($footer_address === '') {
    $footer_address = 'Ruiru, Kiambu County, Kenya';
}
$year = date('Y');
$page_scripts = $page_scripts ?? [];
$inline_script = $inline_script ?? '';
?>
<footer class="site-footer site-footer--arta">
    <div class="container footer-strip">
        <a class="footer-strip__item" href="<?= e(url('contact.php')) ?>">
            <span class="footer-strip__icon"><?= icon('pin') ?></span>
            <span class="footer-strip__text"><?= e($footer_address) ?></span>
        </a>

        <?php if ($phone_display !== '' && $phone_href !== null): ?>
            <a class="footer-strip__item" href="<?= e($phone_href) ?>">
                <span class="footer-strip__icon"><?= icon('phone') ?></span>
                <span class="footer-strip__text"><?= e($phone_display) ?></span>
            </a>
        <?php endif; ?>

        <?php if ($wa_link !== null): ?>
            <a class="footer-strip__item" href="<?= e($wa_link) ?>" target="_blank" rel="noopener">
                <span class="footer-strip__icon"><?= icon('whatsapp') ?></span>
                <span class="footer-strip__text"><?= e($whatsapp_display !== '' ? $whatsapp_display : 'Chat on WhatsApp') ?></span>
            </a>
        <?php endif; ?>

        <?php if ($email !== null): ?>
            <a class="footer-strip__item" href="mailto:<?= e($email) ?>">
                <span class="footer-strip__icon"><?= icon('mail') ?></span>
                <span class="footer-strip__text"><?= e($email) ?></span>
            </a>
        <?php endif; ?>

        <a class="footer-strip__item footer-strip__item--icon" href="<?= e(url('cart.php')) ?>" aria-label="View your order list">
            <span class="footer-strip__icon"><?= icon('bag') ?></span>
            <span class="footer-strip__text">Order List</span>
        </a>
    </div>

    <div class="container footer-legal">
        <p>
            &copy; <?= e($year) ?> NOVA TILES &mdash; Tiles, taps &amp; bathroom finishes. All rights reserved.
            <span aria-hidden="true">·</span>
            <a class="footer-legal__link" href="<?= e(url('testimonials.php')) ?>">Testimonials</a>
        </p>
        <a class="footer-admin" href="<?= e(url('admin/login.php')) ?>">Admin</a>
    </div>
</footer>

<?php if ($wa_link !== null): ?>
    <a class="whatsapp-fab" href="<?= e($wa_link) ?>" target="_blank" rel="noopener" aria-label="Chat with NOVA TILES on WhatsApp">
        <?= icon('whatsapp') ?>
        <span class="whatsapp-fab__label">Chat with us</span>
    </a>
<?php endif; ?>

<div class="modal" id="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-modal-title" hidden>
    <div class="modal__overlay" data-modal-close></div>
    <div class="modal__panel">
        <button class="icon-btn modal__close" type="button" data-modal-close aria-label="Close">
            <?= icon('close') ?>
        </button>
        <div class="modal__media">
            <img src="<?= e(url('assets/images/placeholder.svg')) ?>" alt="" data-modal-image>
        </div>
        <div class="modal__body">
            <p class="modal__category" data-modal-category></p>
            <h2 id="order-modal-title" data-modal-name>Product</h2>
            <p class="modal__price" data-modal-price>Request Price</p>
            <p class="modal__desc" data-modal-desc></p>

            <div class="modal__row">
                <span>Quantity</span>
                <div class="qty-control">
                    <button type="button" data-modal-qty-minus aria-label="Decrease quantity"><?= icon('minus') ?></button>
                    <input type="number" min="1" max="99" value="1" inputmode="numeric" data-modal-qty aria-label="Quantity">
                    <button type="button" data-modal-qty-plus aria-label="Increase quantity"><?= icon('plus') ?></button>
                </div>
            </div>

            <div class="modal__field">
                <label for="modal-size">Size / Dimensions <span class="optional">(optional)</span></label>
                <input type="text" id="modal-size" maxlength="60" placeholder="e.g. 60 × 60 cm" data-modal-size>
            </div>
            <div class="modal__field">
                <label for="modal-finish">Colour / Finish <span class="optional">(optional)</span></label>
                <input type="text" id="modal-finish" maxlength="60" placeholder="e.g. Matte black" data-modal-finish>
            </div>
            <div class="modal__field">
                <label for="modal-notes">Notes <span class="optional">(optional)</span></label>
                <textarea id="modal-notes" maxlength="300" placeholder="Anything our team should know?" data-modal-notes></textarea>
            </div>

            <div class="modal__actions">
                <button class="btn btn--gold btn--block" type="button" data-modal-add><?= icon('bag') ?> Add to Order</button>
                <a class="btn btn--outline btn--block" href="#" data-modal-details>View Full Details</a>
            </div>
            <p class="modal__hint">You can review your order list before checkout. No account or payment is required online.</p>
        </div>
    </div>
</div>

<script>
    window.NOVA = {
        base: <?= json_encode(app_base_path(), JSON_UNESCAPED_SLASHES) ?>,
        storageKey: <?= json_encode(CART_STORAGE_KEY) ?>,
        orderingEnabled: <?= whatsapp_configured() ? 'true' : 'false' ?>
    };
</script>
<script src="<?= e(url('assets/js/vendor/gsap.min.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/vendor/ScrollTrigger.min.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/animations.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/cart.js')) ?>" defer></script>
<script src="<?= e(url('assets/js/order.js')) ?>" defer></script>
<?php foreach ($page_scripts as $script): ?>
    <script src="<?= e(url('assets/js/' . $script)) ?>" defer></script>
<?php endforeach; ?>
<?php if ($inline_script !== ''): ?>
    <script><?= $inline_script ?></script>
<?php endif; ?>
</body>
</html>
