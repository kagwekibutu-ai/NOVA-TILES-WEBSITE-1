<?php
require_once dirname(__DIR__) . '/includes/init.php';
require_admin();

$id = safe_int($_GET['id'] ?? 0);
if ($id < 1) {
    flash('error', 'No message was specified.');
    redirect('admin/messages.php');
}

$stmt = db()->prepare('SELECT * FROM contact_messages WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$message = $stmt->fetch();

if (!$message) {
    flash('error', 'That message could not be found.');
    redirect('admin/messages.php');
}

if (is_post()) {
    require_csrf();

    $action = clean_input($_POST['action'] ?? '', 30);

    if ($action === 'delete') {
        $delete = db()->prepare('DELETE FROM contact_messages WHERE id = ?');
        $delete->execute([$id]);
        flash('success', 'Message deleted.');
        redirect('admin/messages.php');
    }

    if ($action === 'mark_unread') {
        $update = db()->prepare('UPDATE contact_messages SET is_read = 0 WHERE id = ?');
        $update->execute([$id]);
        flash('success', 'Message marked as unread.');
        redirect('admin/messages.php');
    }
}

if ((int) $message['is_read'] === 0) {
    $update = db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?');
    $update->execute([$id]);
    $message['is_read'] = 1;
}

$subject = trim((string) ($message['subject'] ?? '')) !== '' ? (string) $message['subject'] : 'Website enquiry';
$email = trim((string) ($message['email'] ?? ''));
$phone = trim((string) ($message['phone'] ?? ''));
$reply_subject = 'Re: ' . $subject;
$mailto = $email !== ''
    ? 'mailto:' . $email . '?subject=' . rawurlencode($reply_subject)
    : null;
$whatsapp = $phone !== ''
    ? whatsapp_url('Hello ' . (string) $message['name'] . ', this is NOVA TILES. Thank you for contacting us — we would be glad to assist with your enquiry.', $phone)
    : null;

$page_title = 'Message from ' . $message['name'];
$active_admin = 'messages';

require __DIR__ . '/includes/header.php';
?>

<div class="admin-head">
    <div>
        <p class="admin-head__eyebrow">Messages / Enquiry</p>
        <h1><?= e($subject) ?></h1>
        <div class="badge-row mt-16">
            <span class="pill pill--<?= (int) $message['is_read'] === 1 ? 'active' : 'new' ?>"><?= (int) $message['is_read'] === 1 ? 'Read' : 'Unread' ?></span>
            <span class="muted small"><?= e(format_datetime($message['created_at'] ?? null)) ?></span>
        </div>
    </div>
    <div class="admin-head__actions">
        <a class="btn btn--outline" href="<?= e(url('admin/messages.php')) ?>"><?= icon('arrow-right') ?> All Messages</a>
        <?php if ($mailto): ?>
            <a class="btn btn--gold" href="<?= e($mailto) ?>"><?= icon('mail') ?> Reply by Email</a>
        <?php elseif ($whatsapp): ?>
            <a class="btn btn--gold" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Reply on WhatsApp</a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-card">
    <div class="message-meta">
        <span>From <strong><?= e((string) $message['name']) ?></strong></span>
        <span>Email <a href="mailto:<?= e($email) ?>"><strong><?= e($email) ?></strong></a></span>
        <?php if ($phone !== ''): ?>
            <span>Phone <a href="tel:<?= e($phone) ?>"><strong><?= e($phone) ?></strong></a></span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="message-full"><?= e((string) $message['message']) ?></div>
    </div>
</div>

<div class="admin-card">
    <div class="card-body">
        <div class="form-actions" style="margin-top:0;align-items:center;flex-wrap:wrap;gap:9px;">
            <?php if ($whatsapp): ?>
                <a class="btn btn--gold btn--sm" href="<?= e($whatsapp) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp <?= e((string) $message['name']) ?></a>
            <?php endif; ?>
            <?php if ($mailto): ?>
                <a class="btn btn--outline btn--sm" href="<?= e($mailto) ?>"><?= icon('mail') ?> Email Reply</a>
            <?php endif; ?>

            <form method="post" action="<?= e(url('admin/message-view.php?id=' . (int) $message['id'])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mark_unread">
                <button class="btn btn--outline btn--sm" type="submit"><?= icon('messages') ?> Mark as Unread</button>
            </form>

            <form method="post" action="<?= e(url('admin/message-view.php?id=' . (int) $message['id'])) ?>" data-confirm="Delete this message permanently? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button class="btn btn--danger btn--sm" type="submit"><?= icon('trash') ?> Delete Message</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
