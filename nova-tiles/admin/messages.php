<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$page_title = 'Messages';
$active_admin = 'messages';

$q = trim(clean_input($_GET['q'] ?? '', 120));
$filter = clean_input($_GET['filter'] ?? '', 20);
$page = max(1, safe_int($_GET['page'] ?? 1, 1));
$per_page = 20;

$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

if ($filter === 'unread') {
    $where[] = 'is_read = 0';
}

$where_sql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

$total = 0;
$unread = unread_messages_count();
$messages = [];

try {
    $count = db()->prepare('SELECT COUNT(*) FROM contact_messages' . $where_sql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / $per_page));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per_page;

    $stmt = db()->prepare(
        'SELECT * FROM contact_messages' . $where_sql . '
         ORDER BY is_read ASC, created_at DESC, id DESC
         LIMIT ' . $per_page . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $messages = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('[NOVA TILES] Message list failed: ' . $e->getMessage());
    flash('error', 'The message list could not be loaded.');
}

$pages = $pages ?? 1;
$query_params = array_filter(
    ['q' => $q, 'filter' => $filter],
    static fn ($value): bool => $value !== ''
);
$page_link = static function (int $target) use ($query_params): string {
    $query_params['page'] = $target;
    return url('admin/messages.php?' . http_build_query($query_params));
};

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Enquiries</p>
        <h1>Messages</h1>
        <p><?= (int) $total ?> message<?= $total === 1 ? '' : 's' ?><?= $filter === 'unread' ? ' unread' : '' ?> · <?= (int) $unread ?> unread in total.</p>
    </div>
</div>

<div class="admin-card">
    <div class="admin-toolbar">
        <form method="get" action="<?= e(url('admin/messages.php')) ?>">
            <label class="search-input">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email or message" aria-label="Search messages">
            </label>

            <?php if ($filter === 'unread'): ?>
                <input type="hidden" name="filter" value="unread">
            <?php endif; ?>

            <button class="btn btn--dark btn--sm" type="submit"><?= icon('search') ?> Search</button>

            <?php if ($q !== '' || $filter !== ''): ?>
                <a class="btn btn--outline btn--sm" href="<?= e(url('admin/messages.php')) ?>">Reset</a>
            <?php endif; ?>

            <span class="spacer"></span>

            <a class="btn btn--outline btn--sm" href="<?= e(url('admin/messages.php' . ($filter === 'unread' ? '' : '?filter=unread'))) ?>">
                <?= icon('filter') ?> <?= $filter === 'unread' ? 'Show all messages' : 'Show unread only' ?>
            </a>
        </form>
    </div>

    <?php if ($messages): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Subject</th>
                        <th>Received</th>
                        <th>Status</th>
                        <th class="align-right">View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $message): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) $message['name']) ?></strong>
                                <br><span class="muted small"><?= e((string) $message['email']) ?></span>
                            </td>
                            <td>
                                <?= e((string) ($message['subject'] !== null && trim((string) $message['subject']) !== '' ? $message['subject'] : 'Website enquiry')) ?>
                                <br><span class="muted small"><?= e(mb_strimwidth(trim((string) $message['message']), 0, 90, '…')) ?></span>
                            </td>
                            <td class="muted"><?= e(format_datetime($message['created_at'] ?? null)) ?></td>
                            <td>
                                <span class="pill pill--<?= (int) $message['is_read'] === 1 ? 'active' : 'new' ?>">
                                    <?= (int) $message['is_read'] === 1 ? 'Read' : 'Unread' ?>
                                </span>
                            </td>
                            <td class="cell-actions">
                                <a class="icon-btn" href="<?= e(url('admin/message-view.php?id=' . (int) $message['id'])) ?>" aria-label="Read message from <?= e((string) $message['name']) ?>"><?= icon('eye') ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Message pages">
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
            <?= icon('messages') ?>
            <p><?= ($q !== '' || $filter !== '') ? 'No messages match these filters.' : 'No messages yet. Contact form enquiries will appear here.' ?></p>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
