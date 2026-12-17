<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Orders';
$active_admin = 'orders';

$q = trim(clean_input($_GET['q'] ?? '', 120));
$status = clean_input($_GET['status'] ?? '', 20);
$page = max(1, safe_int($_GET['page'] ?? 1, 1));
$per_page = 20;

if (!in_array($status, order_statuses(), true)) {
    $status = '';
}

$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(o.order_ref LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.customer_email LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

if ($status !== '') {
    $where[] = 'o.status = ?';
    $params[] = $status;
}

$where_sql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

$total = 0;
$orders = [];

try {
    $count = db()->prepare('SELECT COUNT(*) FROM orders o' . $where_sql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / $per_page));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per_page;

    $stmt = db()->prepare(
        'SELECT o.*
         FROM orders o' . $where_sql . '
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT ' . $per_page . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Order list failed: ' . $e->getMessage());
    flash('error', 'The order list could not be loaded.');
}

$pages = $pages ?? 1;
$query_params = array_filter(
    ['q' => $q, 'status' => $status],
    static fn ($value): bool => $value !== ''
);
$page_link = static function (int $target) use ($query_params): string {
    $query_params['page'] = $target;
    return url('admin/orders.php?' . http_build_query($query_params));
};

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Sales</p>
        <h1>Orders</h1>
        <p><?= (int) $total ?> order<?= $total === 1 ? '' : 's' ?><?= $status !== '' ? ' with status “' . e(order_status_label($status)) . '”' : '' ?>. Customer messages are sent through WhatsApp; update each order as you progress.</p>
    </div>
</div>

<div class="admin-card">
    <div class="admin-toolbar">
        <form method="get" action="<?= e(url('admin/orders.php')) ?>">
            <label class="search-input">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search reference, name, phone" aria-label="Search orders">
            </label>

            <select name="status" aria-label="Filter by status">
                <option value="">Any status</option>
                <?php foreach (order_statuses() as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(order_status_label($option)) ?></option>
                <?php endforeach; ?>
            </select>

            <button class="btn btn--dark btn--sm" type="submit"><?= icon('filter') ?> Filter</button>

            <?php if ($q !== '' || $status !== ''): ?>
                <a class="btn btn--outline btn--sm" href="<?= e(url('admin/orders.php')) ?>">Reset</a>
            <?php endif; ?>

            <span class="spacer"></span>
        </form>
    </div>

    <?php if ($orders): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th class="align-right">Items</th>
                        <th class="align-right">Subtotal</th>
                        <th>Status</th>
                        <th>Placed</th>
                        <th class="align-right">View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $order['order_ref']) ?></strong>
                                <?php if ((int) $order['has_unpriced_items'] === 1): ?>
                                    <br><span class="muted small">Includes quoted items</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e((string) $order['customer_name']) ?>
                                <br><span class="muted small"><?= e((string) $order['customer_phone']) ?></span>
                            </td>
                            <td class="muted"><?= e(preferred_contact_label($order['preferred_contact'] ?? null)) ?></td>
                            <td class="align-right"><?= (int) $order['total_items'] ?></td>
                            <td class="align-right"><?= e($order['subtotal'] !== null ? format_price($order['subtotal']) : 'Request Quotation') ?></td>
                            <td><span class="pill <?= e(order_status_class($order['status'] ?? null)) ?>"><?= e(order_status_label($order['status'] ?? null)) ?></span></td>
                            <td class="muted"><?= e(format_datetime($order['created_at'] ?? null)) ?></td>
                            <td class="cell-actions">
                                <a class="icon-btn" href="<?= e(url('admin/order-view.php?id=' . (int) $order['id'])) ?>" aria-label="View order <?= e((string) $order['order_ref']) ?>"><?= icon('eye') ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Order pages">
                <?php if ($page > 1): ?>
                    <a href="<?= e($page_link($page - 1)) ?>" aria-label="Previous page">‹</a>
                <?php else: ?>
                    <span class="is-disabled">‹</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="is-current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= e($page_link($i)) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <a href="<?= e($page_link($page + 1)) ?>" aria-label="Next page">›</a>
                <?php else: ?>
                    <span class="is-disabled">›</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="table-empty">
            <?= icon('clipboard') ?>
            <p><?= ($q !== '' || $status !== '') ? 'No orders match these filters.' : 'No orders yet. Customer checkout enquiries will appear here.' ?></p>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
