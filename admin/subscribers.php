<?php
require __DIR__ . '/includes/auth.php';
require_login();
guard_post();

$self = url('admin/subscribers.php');
if (is_post() && ($_POST['op'] ?? '') === 'delete') {
    q('DELETE FROM subscribers WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    flash('success', 'Subscriber removed.');
    redirect($self);
}
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscribers-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Email', 'Subscribed']);
    foreach (rows('SELECT email, created_at FROM subscribers ORDER BY created_at DESC') as $r) fputcsv($out, [$r['email'], $r['created_at']]);
    exit;
}
$subs = rows('SELECT * FROM subscribers ORDER BY created_at DESC');

admin_header('Subscribers', 'subscribers');
?>
<div class="page-actions">
  <span class="mono tiny muted"><?= count($subs) ?> subscriber(s)</span>
  <a href="<?= $self ?>?export=1" class="btn btn-ghost btn-sm"><i class="ri-download-2-line"></i> Export CSV</a>
</div>
<div class="panel table-panel">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Email</th><th>Subscribed</th><th class="w-actions"></th></tr></thead>
    <tbody>
      <?php if (!$subs): ?><tr><td colspan="3" class="empty"><i class="ri-mail-star-line"></i><p>No subscribers yet. The footer signup form feeds this list.</p></td></tr><?php endif; ?>
      <?php foreach ($subs as $s): ?>
        <tr>
          <td><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></td>
          <td class="mono tiny"><?= e(fmt_date($s['created_at'], 'M j, Y H:i')) ?></td>
          <td class="row-actions">
            <form method="post" onsubmit="return confirm('Remove this subscriber?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="icon-btn danger" name="op" value="delete" title="Remove"><i class="ri-delete-bin-6-line"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php admin_footer(); ?>
