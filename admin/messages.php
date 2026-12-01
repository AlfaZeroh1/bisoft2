<?php
require __DIR__ . '/includes/auth.php';
require_login();
guard_post();

$self = url('admin/messages.php');

if (is_post()) {
    $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [$_POST['id'] ?? 0])));
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        switch ($_POST['op'] ?? '') {
            case 'delete': q("DELETE FROM messages WHERE id IN ($in)", $ids); flash('success', 'Deleted.'); break;
            case 'read':   q("UPDATE messages SET is_read = 1 WHERE id IN ($in)", $ids); break;
            case 'unread': q("UPDATE messages SET is_read = 0 WHERE id IN ($in)", $ids); break;
        }
    }
    redirect($self . (($_POST['op'] ?? '') === 'unread' || ($_POST['op'] ?? '') === 'delete' ? '' : (isset($_POST['id']) ? '?id=' . (int)$_POST['id'] : '')));
}

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="messages-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Name', 'Email', 'Phone', 'Service', 'Budget', 'Message']);
    foreach (rows('SELECT * FROM messages ORDER BY created_at DESC') as $m) {
        fputcsv($out, [$m['created_at'], $m['name'], $m['email'], $m['phone'], $m['service'], $m['budget'], $m['message']]);
    }
    exit;
}

$filter = (string)($_GET['filter'] ?? 'all');
$where = $filter === 'unread' ? 'WHERE is_read = 0' : '';
$list = rows("SELECT * FROM messages $where ORDER BY created_at DESC LIMIT 200");
$open = null;
if (!empty($_GET['id'])) {
    $open = row('SELECT * FROM messages WHERE id = ?', [(int)$_GET['id']]);
    if ($open && !$open['is_read']) {
        q('UPDATE messages SET is_read = 1 WHERE id = ?', [$open['id']]);
        $open['is_read'] = 1;
    }
}

admin_header('Inbox', 'messages');
?>
<div class="page-actions">
  <div class="tabs">
    <a href="<?= $self ?>" class="<?= $filter !== 'unread' ? 'active' : '' ?>">All</a>
    <a href="<?= $self ?>?filter=unread" class="<?= $filter === 'unread' ? 'active' : '' ?>">Unread</a>
  </div>
  <a href="<?= $self ?>?export=1" class="btn btn-ghost btn-sm"><i class="ri-download-2-line"></i> Export CSV</a>
</div>

<div class="inbox <?= $open ? 'has-open' : '' ?>">
  <div class="panel inbox-list">
    <?php if (!$list): ?><p class="muted empty-sm">No messages yet.</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($list as $m): ?>
        <li class="<?= $m['is_read'] ? '' : 'unread' ?> <?= $open && $open['id'] == $m['id'] ? 'current' : '' ?>">
          <a href="<?= $self ?>?id=<?= $m['id'] ?><?= $filter === 'unread' ? '&filter=unread' : '' ?>">
            <span class="av sm"><?= e(initials($m['name'])) ?></span>
            <span class="grow"><strong><?= e($m['name']) ?></strong><small><?= e($m['service'] ?: excerpt($m['message'], 50)) ?></small></span>
            <span class="mono tiny muted"><?= e(fmt_date($m['created_at'], 'M j')) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="panel inbox-read">
    <?php if ($open): ?>
      <a href="<?= $self ?>" class="mono tiny back-link"><i class="ri-arrow-left-line"></i> back</a>
      <div class="msg-head">
        <span class="av"><?= e(initials($open['name'])) ?></span>
        <div class="grow">
          <h2><?= e($open['name']) ?></h2>
          <a href="mailto:<?= e($open['email']) ?>" class="mono tiny"><?= e($open['email']) ?></a>
        </div>
        <span class="mono tiny muted"><?= e(fmt_date($open['created_at'], 'M j, Y · H:i')) ?></span>
      </div>
      <dl class="msg-meta">
        <?php if ($open['phone']): ?><dt>Phone</dt><dd><a href="tel:<?= e($open['phone']) ?>"><?= e($open['phone']) ?></a></dd><?php endif; ?>
        <?php if ($open['service']): ?><dt>Service</dt><dd><?= e($open['service']) ?></dd><?php endif; ?>
        <?php if ($open['budget']): ?><dt>Budget</dt><dd><?= e($open['budget']) ?></dd><?php endif; ?>
      </dl>
      <div class="msg-body"><?= nl2br(e($open['message'])) ?></div>
      <div class="msg-actions">
        <a class="btn btn-primary btn-sm" href="mailto:<?= e($open['email']) ?>?subject=<?= rawurlencode('Re: your enquiry to ' . setting('site_name')) ?>"><i class="ri-reply-line"></i> Reply by email</a>
        <?php if ($open['phone']): $wa = preg_replace('/\D/', '', $open['phone']); ?>
          <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="https://wa.me/<?= e($wa) ?>"><i class="ri-whatsapp-line"></i> WhatsApp</a>
        <?php endif; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $open['id'] ?>"><button class="btn btn-ghost btn-sm" name="op" value="unread"><i class="ri-mail-unread-line"></i> Mark unread</button></form>
        <form method="post" onsubmit="return confirm('Delete this message?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $open['id'] ?>"><button class="btn btn-danger btn-sm" name="op" value="delete"><i class="ri-delete-bin-6-line"></i></button></form>
      </div>
    <?php else: ?>
      <div class="empty"><i class="ri-mail-open-line"></i><p>Select a message to read it.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php admin_footer(); ?>
