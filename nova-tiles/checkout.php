<?php
require_once __DIR__ . '/includes/init.php';

$errors = [];
$ordering_enabled = whatsapp_configured();

$form = [
    'full_name'         => '',
    'phone'             => '',
    'email'              => '',
    'fulfillment_method' => 'delivery',
    'location'           => '',
    'preferred_contact'  => 'whatsapp',
    'notes'              => '',
];

if (is_post()) {
    require_csrf();

    $form['full_name'] = clean_input($_POST['full_name'] ?? '', 120);
    $form['phone'] = clean_input($_POST['phone'] ?? '', 40);
    $form['email'] = clean_input($_POST['email'] ?? '', 190);
    $form['fulfillment_method'] = clean_input($_POST['fulfillment_method'] ?? 'delivery', 20);
    $form['location'] = clean_input($_POST['location'] ?? '', 190);
    $form['preferred_contact'] = clean_input($_POST['preferred_contact'] ?? 'whatsapp', 30);
    $form['notes'] = clean_input($_POST['notes'] ?? '', 1000);

    $phone_normalized = normalize_ke_whatsapp($form['phone']);
    $preferred_options = preferred_contact_options();

    if (mb_strlen($form['full_name']) < 2) {
        $errors[] = 'Please enter your full name.';
    }

    if ($phone_normalized === null) {
        $errors[] = 'Please enter a valid Kenyan mobile number, for example 0712 345 678.';
    }

    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address, or leave the email field empty.';
    }

    if (!array_key_exists($form['fulfillment_method'], fulfillment_method_options())) {
        $form['fulfillment_method'] = 'delivery';
        $errors[] = 'Please choose whether you would like delivery or shop pickup.';
    } elseif ($form['fulfillment_method'] === 'delivery' && $form['location'] === '') {
        $errors[] = 'Please enter your delivery location, estate or town so we can arrange delivery.';
    }

    if (!array_key_exists($form['preferred_contact'], $preferred_options)) {
        $form['preferred_contact'] = 'whatsapp';
    }

    if ($form['preferred_contact'] === 'email' && $form['email'] === '') {
        $errors[] = 'You selected email as your preferred contact method. Please provide an email address.';
    }

    if (!$ordering_enabled) {
        $errors[] = 'Online WhatsApp ordering is not available at the moment. Please contact our office directly so we can assist you.';
    }

    $cart = cart_items_from_json($_POST['cart_json'] ?? null);
    if ($cart['error'] !== null) {
        $errors[] = 'We could not read your order list. Please return to the catalogue and try again.';
    } elseif ($cart['items'] === []) {
        $errors[] = 'Your order list is empty. Please add at least one product before checking out.';
    }

    if ($errors === []) {
        try {
            $product_ids = array_column($cart['items'], 'id');
            $products = fetch_products_by_ids($product_ids);

            $order_lines = [];
            $subtotal = 0.0;
            $has_unpriced = false;
            $total_items = 0;
            $missing = [];

            foreach ($cart['items'] as $item) {
                $product = $products[$item['id']] ?? null;

                if ($product === null) {
                    $missing[] = 'One of the selected products is no longer available.';
                    continue;
                }

                if (!product_is_orderable($product)) {
                    $missing[] = '“' . $product['name'] . '” is currently unavailable. Please remove it from your order list.';
                    continue;
                }

                $unit_price = $product['price'] !== null ? (float) $product['price'] : null;
                $line_total = $unit_price !== null ? $unit_price * $item['qty'] : null;

                if ($unit_price === null) {
                    $has_unpriced = true;
                } else {
                    $subtotal += (float) $line_total;
                }

                $order_lines[] = [
                    'product_id'     => (int) $product['id'],
                    'product_name'   => (string) $product['name'],
                    'category_name'  => (string) $product['category_name'],
                    'subcategory'    => $product['subcategory'] !== null ? (string) $product['subcategory'] : null,
                    'quantity'       => (int) $item['qty'],
                    'specifications' => compose_item_specs($item),
                    'unit_price'     => $unit_price,
                    'line_total'     => $line_total,
                ];

                $total_items += (int) $item['qty'];
            }

            if ($missing !== []) {
                $errors = array_merge($errors, array_unique($missing));
            }

            if ($order_lines === []) {
                $errors[] = 'No valid items were found in your order list.';
            }

            if ($errors === []) {
                $subtotal_value = $has_unpriced ? null : number_format($subtotal, 2, '.', '');

                $pdo = db();
                $pdo->beginTransaction();

                try {
                    $customer_stmt = $pdo->prepare(
                        'INSERT INTO customers (full_name, phone, phone_normalized, email, location, preferred_contact)
                         VALUES (?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                            full_name = VALUES(full_name),
                            phone = VALUES(phone),
                            email = VALUES(email),
                            location = VALUES(location),
                            preferred_contact = VALUES(preferred_contact)'
                    );
                    $customer_stmt->execute([
                        $form['full_name'],
                        $form['phone'],
                        $phone_normalized,
                        $form['email'] !== '' ? $form['email'] : null,
                        $form['location'] !== '' ? $form['location'] : null,
                        $form['preferred_contact'],
                    ]);

                    $lookup = $pdo->prepare('SELECT id FROM customers WHERE phone_normalized = ? LIMIT 1');
                    $lookup->execute([$phone_normalized]);
                    $customer_id = (int) $lookup->fetchColumn();

                    do {
                        $order_ref = 'NT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        $check = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_ref = ?');
                        $check->execute([$order_ref]);
                    } while ((int) $check->fetchColumn() > 0);

                    $view_token = bin2hex(random_bytes(16));

                    $order_stmt = $pdo->prepare(
                        'INSERT INTO orders
                            (order_ref, view_token, customer_id, customer_name, customer_phone, phone_normalized,
                             customer_email, customer_location, preferred_contact, fulfillment_method, notes,
                             subtotal, total_items, has_unpriced_items, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $order_stmt->execute([
                        $order_ref,
                        $view_token,
                        $customer_id ?: null,
                        $form['full_name'],
                        $form['phone'],
                        $phone_normalized,
                        $form['email'] !== '' ? $form['email'] : null,
                        $form['location'] !== '' ? $form['location'] : null,
                        $form['preferred_contact'],
                        $form['fulfillment_method'],
                        $form['notes'] !== '' ? $form['notes'] : null,
                        $subtotal_value,
                        $total_items,
                        $has_unpriced ? 1 : 0,
                        'new',
                    ]);

                    $order_id = (int) $pdo->lastInsertId();

                    $item_stmt = $pdo->prepare(
                        'INSERT INTO order_items
                            (order_id, product_id, product_name, category_name, subcategory, quantity,
                             specifications, unit_price, line_total)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    foreach ($order_lines as $line) {
                        $item_stmt->execute([
                            $order_id,
                            $line['product_id'],
                            $line['product_name'],
                            $line['category_name'],
                            $line['subcategory'],
                            $line['quantity'],
                            $line['specifications'] !== '' ? $line['specifications'] : null,
                            $line['unit_price'] !== null ? number_format((float) $line['unit_price'], 2, '.', '') : null,
                            $line['line_total'] !== null ? number_format((float) $line['line_total'], 2, '.', '') : null,
                        ]);
                    }

                    $pdo->commit();

                    redirect('order-confirmation.php?ref=' . urlencode($order_ref) . '&token=' . urlencode($view_token));
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $e;
                }
            }
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Checkout failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while saving your order. Please try again, or contact us on WhatsApp.';
        }
    }
}

$page_title = 'Checkout — NOVA TILES';
$page_description = 'Complete your NOVA TILES order details, then send your order list directly to our team on WhatsApp. No account or online payment required.';
$active_nav = 'products';
$body_class = 'page-checkout';
$is_delivery = $form['fulfillment_method'] !== 'pickup';

require __DIR__ . '/includes/header.php';
?>

<main id="main">
    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url('index.php')) ?>">Home</a>
                <span class="breadcrumb__sep">/</span>
                <a href="<?= e(url('cart.php')) ?>">Your Order List</a>
                <span class="breadcrumb__sep">/</span>
                <span>Checkout</span>
            </nav>
            <p class="eyebrow">Almost There</p>
            <h1>Complete Your Order Details</h1>
            <p class="page-hero__text">
                Share a few details so our team can confirm availability, pricing and next steps. Your order list is
                prepared for WhatsApp once you submit this form.
            </p>
        </div>
    </section>

    <section class="checkout-section">
        <div class="container" data-checkout-page>
            <?php if ($errors): ?>
                <div class="form-alert" role="alert">
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <p style="margin:0 0 4px;"><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="checkout-layout" data-checkout-layout>
                <form class="form-card" method="post" action="<?= e(url('checkout.php')) ?>" data-checkout-form data-pickup-point="<?= e(pickup_location_text()) ?>" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="cart_json" value="" data-cart-json>

                    <h2>Your Details</h2>
                    <p class="form-intro">We only use these details to respond to your enquiry. No account is created.</p>

                    <?php if (!$ordering_enabled): ?>
                        <div class="form-alert form-alert--info">
                            <?= icon('clock') ?>
                            <div>Online WhatsApp ordering is not available at the moment. You can still send us an enquiry through the contact page.</div>
                        </div>
                    <?php endif; ?>

                    <div class="form-grid">
                        <div class="field">
                            <label for="full_name">Full Name <span aria-hidden="true">*</span></label>
                            <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required autocomplete="name" maxlength="120" placeholder="e.g. Jane Wanjiku">
                        </div>

                        <div class="field">
                            <label for="phone">Phone / WhatsApp Number <span aria-hidden="true">*</span></label>
                            <input type="tel" id="phone" name="phone" value="<?= e($form['phone']) ?>" required autocomplete="tel" maxlength="40" placeholder="e.g. 0712 345 678">
                            <span class="field-hint">Kenyan mobile number, for example 0712 345 678 or +254 712 345 678.</span>
                        </div>

                        <div class="field">
                            <label for="email">Email <span class="optional">(optional)</span></label>
                            <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email" maxlength="190" placeholder="you@example.com">
                        </div>

                        <div class="field field--full">
                            <label>Fulfilment Method <span aria-hidden="true">*</span></label>
                            <div class="choice-grid choice-grid--two">
                                <?php foreach (fulfillment_method_options() as $value => $label): ?>
                                    <label class="choice">
                                        <input type="radio" name="fulfillment_method" value="<?= e($value) ?>" <?= $form['fulfillment_method'] === $value ? 'checked' : '' ?>>
                                        <span><?= e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <p class="field-hint" data-fulfillment-hint>
                                <?= $is_delivery
                                    ? 'We will confirm the delivery fee and timing on WhatsApp before you commit.'
                                    : 'Collect from our shop at ' . e(pickup_location_text()) . '. We will confirm when your order is ready.' ?>
                            </p>
                        </div>

                        <div class="field field--full">
                            <label for="location">
                                <span data-location-label><?= $is_delivery ? 'Delivery Location / Address' : 'Location / Collection Note' ?></span>
                                <span data-location-required <?= $is_delivery ? '' : 'hidden' ?> aria-hidden="true">*</span>
                                <span class="optional" data-location-optional <?= $is_delivery ? 'hidden' : '' ?>>(optional)</span>
                            </label>
                            <input type="text" id="location" name="location" value="<?= e($form['location']) ?>" maxlength="190" <?= $is_delivery ? 'required' : '' ?> placeholder="<?= $is_delivery ? 'Estate, road, town or nearest landmark' : 'Area, estate or town (optional)' ?>" data-location-input>
                            <span class="field-hint" data-location-hint>
                                <?= $is_delivery ? 'Include the estate, road, town or nearest landmark.' : 'Used only if we need to reach you about collection.' ?>
                            </span>
                        </div>

                        <div class="field field--full">
                            <label>Preferred Contact Method</label>
                            <div class="choice-grid">
                                <?php foreach (preferred_contact_options() as $value => $label): ?>
                                    <label class="choice">
                                        <input type="radio" name="preferred_contact" value="<?= e($value) ?>" <?= $form['preferred_contact'] === $value ? 'checked' : '' ?>>
                                        <span><?= e($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="field field--full">
                            <label for="notes">Additional Instructions <span class="optional">(optional)</span></label>
                            <textarea id="notes" name="notes" maxlength="1000" placeholder="Quantities, preferred sizes, finishes, project timelines or anything else we should know."><?= e($form['notes']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--gold btn--block" type="submit" data-checkout-submit <?= !$ordering_enabled ? 'disabled' : '' ?>>
                            <?= icon('whatsapp') ?> Submit &amp; Send on WhatsApp
                        </button>
                        <p class="field-hint" style="margin-top:12px;text-align:center;">
                            You will be taken to WhatsApp with your order details ready to send. No payment is taken online.
                        </p>
                    </div>
                </form>

                <aside class="checkout-summary" data-checkout-summary>
                    <h2>Your Order</h2>
                    <div class="checkout-summary__items" data-checkout-items></div>
                    <div class="checkout-summary__totals">
                        <div class="summary-row">
                            <span>Items</span>
                            <strong data-cart-count-label>0</strong>
                        </div>
                        <div class="summary-row summary-row--total">
                            <span>Subtotal</span>
                            <strong data-cart-subtotal>Request Price</strong>
                        </div>
                    </div>
                    <p class="checkout-summary__note" data-checkout-priced-note>
                        Final pricing and availability are confirmed by our team on WhatsApp before any commitment.
                    </p>
                    <div class="checkout-summary__wa">
                        <?= icon('whatsapp') ?>
                        <span>Your selected products and contact details are included in the WhatsApp message.</span>
                    </div>
                    <a class="cart-continue" href="<?= e(url('cart.php')) ?>"><?= icon('arrow-right') ?> Edit your order list</a>
                </aside>
            </div>

            <div class="cart-empty-page" data-checkout-empty hidden>
                <?= icon('bag') ?>
                <h2>Your order list is empty</h2>
                <p>Add a few products to your order list before checking out.</p>
                <a class="btn btn--gold" href="<?= e(url('products.php')) ?>">Browse the collection</a>
            </div>

            <noscript>
                <p class="form-alert form-alert--info" style="margin-top:24px;">
                    JavaScript is required to prepare your order list for checkout. Please enable it, or contact us directly to enquire.
                </p>
            </noscript>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
