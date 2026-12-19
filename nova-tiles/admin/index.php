<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Dashboard';
$active_admin = 'dashboard';

$stats = [
    'products' => 0,
    'active_products' => 0,
    'orders' => 0,
    'new_orders' => 0,
    'unread_messages' => 0,
    'customers' => 0,
];
$recent_orders = [];
$recent_messages = [];

try {
    $row = db()->query(
        "SELECT
            (SELECT COUNT(*) FROM products) AS products,
            (SELECT COUNT(*) FROM products WHERE is_active = 1) AS active_products,
            (SELECT COUNT(*) FROM orders) AS orders,
            (SELECT COUNT(*) FROM orders WHERE status = 'new') AS new_orders,
            (SELECT COUNT(*) FROM contact_messages WHERE is_read = 0) AS unread_messages,
            (SELECT COUNT(*) FROM customers) AS customers"
    )->fetch();

    if ($row) {
        $stats = array_map('intval', $row);
    }

    $recent_orders = db()->query(
        'SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 6'
    )->fetchAll();

    $recent_messages = db()->query(
        'SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT 5'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Dashboard failed: ' . $e->getMessage());
}

$wa_ready = whatsapp_configured();

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Overview</p>
        <h1>Dashboard</h1>
        <p>A quick view of the storefront, recent orders and new enquiries.</p>
    </div>
    <div class="admin-head__actions">
        <a class="btn btn--outline" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> View Store</a>
        <a class="btn btn--gold" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('plus') ?> Add Product</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-card__label"><?= icon('box') ?> Products</p>
        <p class="stat-card__value"><?= (int) $stats['products'] ?></p>
        <p class="stat-card__meta"><?= (int) $stats['active_products'] ?> active in the catalogue</p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label"><?= icon('clipboard') ?> Orders</p>
        <p class="stat-card__value"><?= (int) $stats['orders'] ?></p>
        <p class="stat-card__meta"><?= (int) $stats['new_orders'] ?> new enquiry<?= (int) $stats['new_orders'] === 1 ? '' : 'ies' ?> to review</p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label"><?= icon('messages') ?> Messages</p>
        <p class="stat-card__value"><?= (int) $stats['unread_messages'] ?></p>
        <p class="stat-card__meta">Unread contact enquiries</p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label"><?= icon('user') ?> Customers</p>
        <p class="stat-card__value"><?= (int) $stats['customers'] ?></p>
        <p class="stat-card__meta">Captured through checkout</p>
    </div>
</div>

<div class="dashboard-grid">
    <div class="admin-card">
        <div class="card-head">
            <div>
                <h2>Recent Orders</h2>
                <p>Latest checkout enquiries from the storefront.</p>
            </div>
            <a class="btn btn--outline btn--sm" href="<?= e(url('admin/orders.php')) ?>">View all</a>
        </div>

        <?php if ($recent_orders): ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th class="align-right">Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $order['order_ref']) ?></strong><br>
                                    <span class="muted small"><?= e(format_datetime($order['created_at'] ?? null)) ?></span>
                                </td>
                                <td>
                                    <?= e((string) $order['customer_name']) ?><br>
                                    <span class="muted small"><?= e((string) $order['customer_phone']) ?></span>
                                </td>
                                <td><?= (int) $order['total_items'] ?></td>
                                <td>
                                    <span class="pill pill--<?= e((string) $order['status']) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span>
                                </td>
                                <td class="align-right">
                                    <?= e($order['subtotal'] !== null ? format_price($order['subtotal']) : 'Request Quotation') ?>
                                </td>
                                <td class="cell-actions">
                                    <a class="icon-btn" href="<?= e(url('admin/order-view.php?id=' . (int) $order['id'])) ?>" aria-label="View order <?= e((string) $order['order_ref']) ?>"><?= icon('eye') ?></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="table-empty">
                <?= icon('clipboard') ?>
                <p>No orders yet. Orders will appear here once customers send their lists on WhatsApp.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="dashboard-side">
        <div class="admin-card">
            <div class="card-head">
                <div>
                    <h2>New Enquiries</h2>
                    <p>Contact messages from the website.</p>
                </div>
                <a class="icon-btn" href="<?= e(url('admin/messages.php')) ?>" aria-label="View all messages"><?= icon('arrow-right') ?></a>
            </div>

            <?php if ($recent_messages): ?>
                <div class="stack-list">
                    <?php foreach ($recent_messages as $message): ?>
                        <a class="stack-item<?= (int) $message['is_read'] === 0 ? ' unread' : '' ?>" href="<?= e(url('admin/message-view.php?id=' . (int) $message['id'])) ?>">
                            <div class="stack-item__main">
                                <p class="stack-item__title"><?= e((string) ($message['subject'] !== null && $message['subject'] !== '' ? $message['subject'] : 'Website enquiry')) ?></p>
                                <p class="stack-item__meta"><?= e((string) $message['name']) ?> · <?= e((string) $message['email']) ?></p>
                            </div>
                            <span class="stack-item__side"><?= e(date('j M', strtotime((string) $message['created_at']))) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="table-empty">
                    <p>No messages yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-card">
            <div class="card-head">
                <h2>Quick Actions</h2>
            </div>
            <div class="card-body">
                <div class="quick-links">
                    <a class="quick-link" href="<?= e(url('admin/product-form.php')) ?>"><?= icon('plus') ?> Add Product</a>
                    <a class="quick-link" href="<?= e(url('admin/orders.php')) ?>"><?= icon('clipboard') ?> Orders</a>
                    <a class="quick-link" href="<?= e(url('admin/messages.php')) ?>"><?= icon('messages') ?> Messages</a>
                    <a class="quick-link" href="<?= e(url('admin/testimonials.php')) ?>"><?= icon('star') ?> Testimonials</a>
                    <a class="quick-link" href="<?= e(url('admin/settings.php')) ?>"><?= icon('settings') ?> Settings</a>
                </div>

                <div class="setup-note" style="margin-top:16px;">
                    <?= icon($wa_ready ? 'check' : 'whatsapp') ?>
                    <div>
                        <strong><?= $wa_ready ? 'WhatsApp ordering is live' : 'WhatsApp ordering is not configured' ?></strong>
                        <?php if ($wa_ready): ?>
                            <?= e(whatsapp_display()) ?> — customers are sending order messages to this number.
                        <?php else: ?>
                            Set the office WhatsApp number so customers can send orders.
                            <a href="<?= e(url('admin/settings.php')) ?>">Open settings</a>.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
