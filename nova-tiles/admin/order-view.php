<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$id = safe_int($_GET['id'] ?? 0);
if ($id < 1) {
    flash('error', 'No order was specified.');
    redirect('admin/orders.php');
}

$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'That order could not be found.');
    redirect('admin/orders.php');
}

if (is_post()) {
    require_csrf();

    $new_status = clean_input($_POST['status'] ?? '', 30);
    $admin_notes = clean_input($_POST['admin_notes'] ?? '', 5000);

    if (!in_array($new_status, order_statuses(), true)) {
        flash('error', 'Please choose a valid order status.');
    } else {
        $update = db()->prepare('UPDATE orders SET status = ?, admin_notes = ? WHERE id = ?');
        $update->execute([$new_status, $admin_notes !== '' ? $admin_notes : null, $id]);
        flash('success', 'Order updated.');
    }

    redirect('admin/order-view.php?id=' . $id);
}

$items = get_order_items($id);
$fulfillment_method = order_fulfillment_method($order);
$order_testimonial = get_order_testimonial($id);
$customer_whatsapp = whatsapp_url(
    'Hello ' . (string) $order['customer_name'] . ', this is NOVA TILES regarding your order ' . (string) $order['order_ref'] . '.',
    (string) $order['phone_normalized']
);

$page_title = 'Order ' . $order['order_ref'];
$active_admin = 'orders';

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Orders / <?= e((string) $order['order_ref']) ?></p>
        <h1>Order <?= e((string) $order['order_ref']) ?></h1>
        <div class="badge-row mt-16">
            <span class="pill <?= e(order_status_class($order['status'] ?? null)) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span>
            <span class="muted small">Placed <?= e(format_datetime($order['created_at'] ?? null)) ?></span>
        </div>
    </div>
    <div class="admin-head__actions">
        <a class="btn btn--outline" href="<?= e(url('admin/orders.php')) ?>"><?= icon('arrow-right') ?> All Orders</a>
        <?php if ($customer_whatsapp): ?>
            <a class="btn btn--gold" href="<?= e($customer_whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp Customer</a>
        <?php endif; ?>
    </div>
</div>

<div class="order-layout">
    <div>
        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>Order Details</h2>
                    <p><?= (int) $order['total_items'] ?> item<?= (int) $order['total_items'] === 1 ? '' : 's' ?> requested by <?= e((string) $order['customer_name']) ?>.</p>
                </div>
            </div>

            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="align-right">Qty</th>
                            <th>Specifications</th>
                            <th class="align-right">Unit Price</th>
                            <th class="align-right">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <div class="cell-product">
                                        <div>
                                            <strong><?= e((string) $item['product_name']) ?></strong>
                                            <small>
                                                <?= e((string) $item['category_name']) ?>
                                                <?php if (!empty($item['subcategory'])): ?>
                                                    · <?= e((string) $item['subcategory']) ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-right"><?= (int) $item['quantity'] ?></td>
                                <td class="muted">
                                    <?= $item['specifications'] !== null && trim((string) $item['specifications']) !== '' ? e((string) $item['specifications']) : '—' ?>
                                </td>
                                <td class="align-right"><?= e($item['unit_price'] !== null ? format_price($item['unit_price']) : 'Request Price') ?></td>
                                <td class="align-right"><?= e($item['line_total'] !== null ? format_price($item['line_total']) : 'Request Price') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card-body">
                <div class="order-total-line">
                    <span>Subtotal</span>
                    <strong><?= e($order['subtotal'] !== null ? format_price($order['subtotal']) : 'Request Quotation') ?></strong>
                </div>
                <?php if ((int) $order['has_unpriced_items'] === 1): ?>
                    <p class="field-help mt-0">This order includes items priced on request. Prepare a full quotation before confirming totals.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (trim((string) ($order['notes'] ?? '')) !== ''): ?>
            <div class="admin-card">
                <div class="card-head">
                    <div>
                        <h2>Customer Instructions</h2>
                        <p>Notes supplied at checkout.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="order-notes"><?= e((string) $order['notes']) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>Customer's Order Message</h2>
                    <p>The exact message shared with the store on WhatsApp.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="order-notes"><?= e(build_order_whatsapp_message($order, $items)) ?></div>
            </div>
        </div>
    </div>

    <div>
        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>Customer</h2>
                    <p>Contact details captured at checkout.</p>
                </div>
            </div>
            <div class="card-body">
                <dl class="detail-list">
                    <div><dt>Name</dt><dd><?= e((string) $order['customer_name']) ?></dd></div>
                    <div><dt>Phone</dt><dd><a href="tel:<?= e((string) $order['customer_phone']) ?>"><?= e((string) $order['customer_phone']) ?></a></dd></div>
                    <?php if (trim((string) ($order['customer_email'] ?? '')) !== ''): ?>
                        <div><dt>Email</dt><dd><a href="mailto:<?= e((string) $order['customer_email']) ?>"><?= e((string) $order['customer_email']) ?></a></dd></div>
                    <?php endif; ?>
                    <div><dt>Preferred Contact</dt><dd><?= e(preferred_contact_label($order['preferred_contact'] ?? null)) ?></dd></div>
                    <div><dt>Fulfilment</dt><dd><?= e(fulfillment_method_label($fulfillment_method)) ?></dd></div>
                    <?php if ($fulfillment_method === 'pickup'): ?>
                        <div><dt>Pickup Point</dt><dd><?= e(pickup_location_text()) ?></dd></div>
                    <?php endif; ?>
                    <div>
                        <dt><?= $fulfillment_method === 'pickup' ? 'Customer Location' : 'Delivery Location' ?></dt>
                        <dd><?= e((string) ($order['customer_location'] ?? '') !== '' ? (string) $order['customer_location'] : 'Not provided') ?></dd>
                    </div>
                    <div><dt>Order Reference</dt><dd><?= e((string) $order['order_ref']) ?></dd></div>
                    <div><dt>Placed</dt><dd><?= e(format_datetime($order['created_at'] ?? null)) ?></dd></div>
                </dl>

                <?php if ($customer_whatsapp): ?>
                    <div class="mt-16">
                        <a class="btn btn--gold btn--block" href="<?= e($customer_whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Reply on WhatsApp</a>
                    </div>
                <?php else: ?>
                    <p class="field-help mt-16">The customer's number could not be validated for WhatsApp. Use the phone number above.</p>
                <?php endif; ?>

                <p class="field-help"><a href="<?= e(url('order-confirmation.php?ref=' . rawurlencode((string) $order['order_ref']) . '&token=' . rawurlencode((string) $order['view_token']))) ?>" target="_blank" rel="noopener">Open customer confirmation page</a></p>
            </div>
        </div>

        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>Customer Testimonial</h2>
                    <p>Collect feedback once the order has been fulfilled.</p>
                </div>
            </div>
            <div class="card-body">
                <?php if (($order['status'] ?? '') !== 'completed'): ?>
                    <p class="field-help mt-0">Mark this order as <strong>Completed</strong> to enable the customer testimonial form.</p>
                <?php elseif ($order_testimonial === null): ?>
                    <p>Send the customer their private testimonial link. Only orders marked completed can submit a review.</p>
                    <p class="field-help"><a href="<?= e(testimonial_page_url($order)) ?>" target="_blank" rel="noopener">Open customer testimonial form <?= icon('external') ?></a></p>
                    <a class="btn btn--outline btn--block" href="<?= e(url('admin/testimonials.php?status=all')) ?>">Manage Testimonials</a>
                <?php else: ?>
                    <div class="testimonial-admin-preview">
                        <div class="badge-row">
                            <?= rating_stars((int) $order_testimonial['rating']) ?>
                            <span class="pill <?= (int) $order_testimonial['is_approved'] === 1 ? 'pill--completed' : 'pill--new' ?>">
                                <?= (int) $order_testimonial['is_approved'] === 1 ? 'Published' : 'Pending approval' ?>
                            </span>
                        </div>
                        <?php if (trim((string) ($order_testimonial['title'] ?? '')) !== ''): ?>
                            <p><strong><?= e((string) $order_testimonial['title']) ?></strong></p>
                        <?php endif; ?>
                        <blockquote class="order-notes"><?= e((string) $order_testimonial['message']) ?></blockquote>
                        <p class="field-help">Submitted <?= e(format_datetime($order_testimonial['created_at'] ?? null)) ?> as <?= e((string) $order_testimonial['display_name']) ?>.</p>
                    </div>
                    <a class="btn btn--dark btn--block" href="<?= e(url('admin/testimonials.php')) ?>">Moderate Testimonials</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>Update Order</h2>
                    <p>Track progress and keep internal notes.</p>
                </div>
            </div>
            <div class="card-body">
                <form class="order-status-form admin-form" method="post" action="<?= e(url('admin/order-view.php?id=' . (int) $order['id'])) ?>">
                    <?= csrf_field() ?>
                    <div>
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <?php foreach (order_statuses() as $option): ?>
                                <option value="<?= e($option) ?>" <?= $order['status'] === $option ? 'selected' : '' ?>><?= e(order_status_label($option)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="admin_notes">Internal Notes</label>
                        <textarea id="admin_notes" name="admin_notes" placeholder="Quotation prepared, delivery date agreed, follow-up notes…" maxlength="5000"><?= e((string) ($order['admin_notes'] ?? '')) ?></textarea>
                        <p class="field-help">Only visible to administrators.</p>
                    </div>
                    <button class="btn btn--dark" type="submit"><?= icon('check') ?> Save Update</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
