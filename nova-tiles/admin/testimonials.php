<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Testimonials';
$active_admin = 'testimonials';

$allowed_statuses = ['pending', 'approved', 'all'];

if (is_post()) {
    require_csrf();

    $action = clean_input($_POST['action'] ?? '', 20);
    $testimonial_id = safe_int($_POST['id'] ?? 0);
    $return_status = clean_input($_POST['return_status'] ?? 'pending', 20);
    if (!in_array($return_status, $allowed_statuses, true)) {
        $return_status = 'pending';
    }

    if ($testimonial_id < 1) {
        flash('error', 'No testimonial was specified.');
    } else {
        try {
            if ($action === 'approve' || $action === 'unapprove') {
                $approved = $action === 'approve' ? 1 : 0;
                $stmt = db()->prepare('UPDATE testimonials SET is_approved = ? WHERE id = ?');
                $stmt->execute([$approved, $testimonial_id]);
                if ($stmt->rowCount() > 0) {
                    flash('success', $approved === 1 ? 'Testimonial published.' : 'Testimonial moved back to pending.');
                } else {
                    flash('error', 'That testimonial could not be found.');
                }
            } elseif ($action === 'delete') {
                $stmt = db()->prepare('DELETE FROM testimonials WHERE id = ?');
                $stmt->execute([$testimonial_id]);
                if ($stmt->rowCount() > 0) {
                    flash('success', 'Testimonial deleted.');
                } else {
                    flash('error', 'That testimonial could not be found.');
                }
            } else {
                flash('error', 'Unknown testimonial action.');
            }
        } catch (Throwable $e) {
            error_log('[NOVA TILES] Testimonial update failed: ' . $e->getMessage());
            flash('error', 'The testimonial could not be updated. Please try again.');
        }
    }

    redirect('admin/testimonials.php?status=' . $return_status);
}

$status = clean_input($_GET['status'] ?? 'pending', 20);
if (!in_array($status, $allowed_statuses, true)) {
    $status = 'pending';
}

$where = '';
if ($status === 'pending') {
    $where = ' WHERE t.is_approved = 0';
} elseif ($status === 'approved') {
    $where = ' WHERE t.is_approved = 1';
}

$testimonials = [];
$counts = ['pending' => 0, 'approved' => 0, 'all' => 0];

try {
    $count_row = db()->query(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) AS approved
         FROM testimonials'
    )->fetch();
    if ($count_row) {
        $counts = [
            'pending'  => (int) ($count_row['pending'] ?? 0),
            'approved' => (int) ($count_row['approved'] ?? 0),
            'all'      => (int) ($count_row['total'] ?? 0),
        ];
    }

    $stmt = db()->query(
        'SELECT t.*, o.order_ref, o.customer_name, o.customer_phone, o.status AS order_status, o.subtotal
         FROM testimonials t
         INNER JOIN orders o ON o.id = t.order_id' . $where . '
         ORDER BY t.is_approved ASC, t.created_at DESC, t.id DESC'
    );
    $testimonials = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Testimonial list failed: ' . $e->getMessage());
    flash('error', 'The testimonial list could not be loaded.');
}

$filter_labels = [
    'pending'  => 'Pending',
    'approved' => 'Published',
    'all'      => 'All',
];

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Customer Feedback</p>
        <h1>Testimonials</h1>
        <p><?= (int) $counts['pending'] ?> awaiting review · <?= (int) $counts['approved'] ?> published</p>
    </div>
    <div class="admin-head__actions">
        <a class="btn btn--outline" href="<?= e(url('testimonials.php')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> View Public Page</a>
    </div>
</div>

<div class="admin-card">
    <div class="admin-toolbar">
        <div class="filter-tabs" role="group" aria-label="Filter testimonials">
            <?php foreach ($allowed_statuses as $filter_key): ?>
                <a class="filter-tab<?= $status === $filter_key ? ' is-active' : '' ?>" href="<?= e(url('admin/testimonials.php?status=' . $filter_key)) ?>">
                    <?= e($filter_labels[$filter_key]) ?> <span><?= (int) $counts[$filter_key] ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($testimonials): ?>
        <div class="card-body testimonial-admin-list">
            <?php foreach ($testimonials as $testimonial): ?>
                <article class="testimonial-admin-card">
                    <div class="testimonial-admin-card__head">
                        <div>
                            <div class="badge-row">
                                <?= rating_stars((int) $testimonial['rating']) ?>
                                <span class="pill <?= (int) $testimonial['is_approved'] === 1 ? 'pill--completed' : 'pill--new' ?>">
                                    <?= (int) $testimonial['is_approved'] === 1 ? 'Published' : 'Pending' ?>
                                </span>
                            </div>
                            <h2><?= e((string) $testimonial['display_name']) ?></h2>
                            <p class="muted small">
                                Order
                                <a href="<?= e(url('admin/order-view.php?id=' . (int) $testimonial['order_id'])) ?>"><strong><?= e((string) $testimonial['order_ref']) ?></strong></a>
                                · Checkout name: <?= e((string) $testimonial['customer_name']) ?>
                                · Submitted <?= e(format_datetime($testimonial['created_at'] ?? null)) ?>
                            </p>
                        </div>
                        <div class="testimonial-admin-card__actions">
                            <?php if ((int) $testimonial['is_approved'] !== 1): ?>
                                <form method="post" action="<?= e(url('admin/testimonials.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?= (int) $testimonial['id'] ?>">
                                    <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                    <button class="btn btn--gold btn--sm" type="submit"><?= icon('check') ?> Publish</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('admin/testimonials.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="unapprove">
                                    <input type="hidden" name="id" value="<?= (int) $testimonial['id'] ?>">
                                    <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                    <button class="btn btn--outline btn--sm" type="submit">Unpublish</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('admin/testimonials.php')) ?>" data-confirm="Delete this testimonial permanently?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $testimonial['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                <button class="btn btn--outline btn--sm" type="submit"><?= icon('trash') ?> Delete</button>
                            </form>
                        </div>
                    </div>
                    <?php if (trim((string) ($testimonial['title'] ?? '')) !== ''): ?>
                        <h3><?= e((string) $testimonial['title']) ?></h3>
                    <?php endif; ?>
                    <blockquote class="order-notes"><?= nl2br(e((string) $testimonial['message'])) ?></blockquote>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="table-empty">
            <?= icon('star') ?>
            <p>
                <?= $status === 'pending'
                    ? 'No testimonials are waiting for review.'
                    : ($status === 'approved' ? 'No published testimonials yet.' : 'No testimonials have been submitted yet.') ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
