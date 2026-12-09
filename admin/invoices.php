<?php
require __DIR__ . '/includes/auth.php';
require_admin();
guard_post();
invoice_schema();

$self = url('admin/invoices.php');

/* ---------- actions ---------- */
if (is_post()) {
    $id = (int)($_POST['id'] ?? 0);
    $inv = $id ? inv_load($id) : null;
    $op = (string)($_POST['op'] ?? '');
    if (!$inv) {
        flash('error', 'Invoice not found.');
        redirect($self);
    }
    if ($op === 'delete') {
        q('DELETE FROM invoice_items WHERE invoice_id = ?', [$id]);
        q('DELETE FROM invoice_revisions WHERE invoice_id = ?', [$id]);
        q('DELETE FROM invoices WHERE id = ?', [$id]);
        flash('success', $inv['invoice_no'] . ' deleted. Its saved copies remain in storage/invoices on the server.');
        redirect($self);
    }
    if ($op === 'duplicate') {
        $type = isset(inv_types()[$_POST['as'] ?? '']) ? (string)$_POST['as'] : $inv['doc_type'];
        $copy = $inv;
        $items = $inv['items'];
        $copy['doc_type'] = $type;
        $copy['invoice_no'] = inv_next_number($type);
        $copy['status'] = 'draft';
        $copy['amount_paid'] = 0;
        $copy['issue_date'] = date('Y-m-d');
        $days = (int)setting('inv_due_days', '14');
        $copy['due_date'] = $days > 0 ? date('Y-m-d', strtotime("+$days days")) : null;
        inv_calculate($copy, $items);
        $what = $type === $inv['doc_type'] ? 'Duplicated' : 'Converted';
        $res = inv_create($copy, $items, ["$what from {$inv['invoice_no']}"]);
        flash('success', "$what {$inv['invoice_no']} into {$copy['invoice_no']}.");
        redirect(url('admin/invoice-edit.php?id=' . $res['id']));
    }
    redirect($self);
}

/* ---------- filters ---------- */
$tab    = (string)($_GET['tab'] ?? 'all');
$type   = (string)($_GET['doc'] ?? '');
$search = trim((string)($_GET['q'] ?? ''));
$today  = date('Y-m-d');
$where = ['1=1'];
$params = [];
switch ($tab) {
    case 'draft':     $where[] = "status = 'draft'"; break;
    case 'unpaid':    $where[] = "status IN ('sent','partial')"; break;
    case 'overdue':   $where[] = "status IN ('sent','partial') AND due_date IS NOT NULL AND due_date < ?"; $params[] = $today; break;
    case 'paid':      $where[] = "status = 'paid'"; break;
    case 'cancelled': $where[] = "status = 'cancelled'"; break;
    default: $tab = 'all';
}
if (isset(inv_types()[$type])) { $where[] = 'doc_type = ?'; $params[] = $type; } else { $type = ''; }
if ($search !== '') {
    $where[] = '(invoice_no LIKE ? OR client_name LIKE ? OR client_company LIKE ? OR title LIKE ? OR reference LIKE ?)';
    array_push($params, ...array_fill(0, 5, "%$search%"));
}
$sqlWhere = implode(' AND ', $where);

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="invoices-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Number', 'Type', 'Status', 'Issue date', 'Due date', 'Client', 'Company', 'Headline', 'Currency', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Balance', 'Version']);
    foreach (rows("SELECT * FROM invoices WHERE $sqlWhere ORDER BY issue_date DESC, id DESC", $params) as $r) {
        fputcsv($out, [$r['invoice_no'], inv_types()[$r['doc_type']] ?? $r['doc_type'], inv_display_status($r), $r['issue_date'], $r['due_date'],
            $r['client_name'], $r['client_company'], $r['title'], $r['currency'], $r['subtotal'], $r['discount_total'], $r['tax_total'],
            $r['total'], $r['amount_paid'], round($r['total'] - $r['amount_paid'], 2), $r['version']]);
    }
    exit;
}

$perPage = 25;
$total = (int)val("SELECT COUNT(*) FROM invoices WHERE $sqlWhere", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$list = rows("SELECT * FROM invoices WHERE $sqlWhere ORDER BY issue_date DESC, id DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params);

/* ---------- summary (invoices only, grouped by currency) ---------- */
$sum = [];
foreach (rows("SELECT currency, status, due_date, issue_date, total, amount_paid FROM invoices WHERE doc_type = 'invoice' AND status <> 'cancelled'") as $r) {
    $c = $r['currency'];
    $sum[$c] ??= ['outstanding' => 0, 'overdue' => 0, 'paid_year' => 0, 'count' => 0];
    $bal = (float)$r['total'] - (float)$r['amount_paid'];
    if (in_array($r['status'], ['sent', 'partial'], true)) {
        $sum[$c]['outstanding'] += $bal;
        if ($r['due_date'] && $r['due_date'] < $today) $sum[$c]['overdue'] += $bal;
    }
    if (substr((string)$r['issue_date'], 0, 4) === date('Y')) $sum[$c]['paid_year'] += (float)$r['amount_paid'];
    $sum[$c]['count']++;
}
uasort($sum, fn($a, $b) => $b['count'] <=> $a['count']);
$overdueCount = (int)val("SELECT COUNT(*) FROM invoices WHERE status IN ('sent','partial') AND due_date IS NOT NULL AND due_date < ?", [$today]);
$draftCount = (int)val("SELECT COUNT(*) FROM invoices WHERE status = 'draft'");
$money = function (string $k) use ($sum): string {
    $parts = [];
    foreach ($sum as $c => $v) if ($v[$k] > 0 || !$parts) $parts[] = inv_money($v[$k], $c);
    return $parts ? implode('<br>', array_map('e', array_slice($parts, 0, 3))) : e(inv_money(0, setting('inv_currency', 'KES')));
};

$link = fn(array $over) => rtrim($self . '?' . http_build_query(array_filter(array_merge(['tab' => $tab, 'doc' => $type, 'q' => $search], $over), fn($v) => $v !== '' && $v !== 'all')), '?');

admin_header('Invoices', 'invoices');
?>
<div class="kpis inv-kpis">
  <div class="panel kpi"><i class="ri-hourglass-line"></i><strong class="kpi-money"><?= $money('outstanding') ?></strong><span class="mono tiny">Outstanding</span></div>
  <div class="panel kpi"><i class="ri-alarm-warning-line"></i><strong class="kpi-money"><?= $money('overdue') ?></strong><span class="mono tiny">Overdue · <?= $overdueCount ?></span></div>
  <div class="panel kpi"><i class="ri-checkbox-circle-line"></i><strong class="kpi-money"><?= $money('paid_year') ?></strong><span class="mono tiny">Received in <?= date('Y') ?></span></div>
  <div class="panel kpi"><i class="ri-draft-line"></i><strong><?= $draftCount ?></strong><span class="mono tiny">Drafts</span></div>
</div>

<div class="page-actions">
  <form class="search-box" method="get">
    <?php if ($tab !== 'all'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?>
    <?php if ($type): ?><input type="hidden" name="doc" value="<?= e($type) ?>"><?php endif; ?>
    <i class="ri-search-line"></i><input name="q" value="<?= e($search) ?>" placeholder="Search number, client, headline…">
  </form>
  <div class="quick">
    <a href="<?= e($link(['export' => 1])) ?>" class="btn btn-ghost btn-sm"><i class="ri-download-2-line"></i> CSV</a>
    <a href="<?= url('admin/invoice-edit.php?type=quotation') ?>" class="btn btn-ghost btn-sm"><i class="ri-file-text-line"></i> New quotation</a>
    <a href="<?= url('admin/invoice-edit.php') ?>" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> New invoice</a>
  </div>
</div>

<div class="page-actions">
  <nav class="tabs">
    <?php foreach (['all' => 'All', 'draft' => 'Drafts', 'unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'cancelled' => 'Cancelled'] as $k => $l): ?>
      <a href="<?= e($link(['tab' => $k, 'page' => ''])) ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </nav>
  <nav class="tabs">
    <a href="<?= e($link(['doc' => '', 'page' => ''])) ?>" class="<?= $type === '' ? 'active' : '' ?>">All types</a>
    <?php foreach (inv_types() as $k => $l): ?>
      <a href="<?= e($link(['doc' => $k, 'page' => ''])) ?>" class="<?= $type === $k ? 'active' : '' ?>"><?= e(explode(' ', $l)[0]) ?></a>
    <?php endforeach; ?>
  </nav>
</div>

<div class="panel table-panel">
  <div class="table-wrap">
  <table class="table inv-list">
    <thead>
      <tr><th>Number</th><th>Client</th><th>Issued</th><th>Due</th><th class="num">Total</th><th class="num">Balance</th><th>Status</th><th class="w-actions"></th></tr>
    </thead>
    <tbody>
    <?php if (!$list): ?>
      <tr><td colspan="8" class="empty">
        <i class="ri-file-list-3-line"></i>
        <p><?= $search !== '' || $tab !== 'all' || $type ? 'Nothing matches these filters.' : 'No invoices yet.' ?></p>
        <a href="<?= url('admin/invoice-edit.php') ?>" class="btn btn-primary btn-sm">Create an invoice</a>
      </td></tr>
    <?php endif; ?>
    <?php foreach ($list as $r): $view = url('admin/invoice.php?id=' . $r['id']); $bal = (float)$r['total'] - (float)$r['amount_paid']; ?>
      <tr>
        <td class="nowrap">
          <a href="<?= $view ?>" class="row-title"><?= e($r['invoice_no']) ?></a>
          <small class="block muted"><?= e(inv_types()[$r['doc_type']] ?? '') ?><?= $r['version'] > 1 ? ' · v' . (int)$r['version'] : '' ?></small>
        </td>
        <td>
          <?= e($r['client_company'] ?: $r['client_name']) ?>
          <?php if ($r['title']): ?><small class="block muted"><?= e(excerpt($r['title'], 48)) ?></small><?php endif; ?>
        </td>
        <td class="mono tiny nowrap"><?= e(fmt_date($r['issue_date'], 'd M Y')) ?></td>
        <td class="mono tiny nowrap"><?= e(fmt_date($r['due_date'], 'd M Y')) ?: '—' ?></td>
        <td class="num nowrap"><?= e(inv_money($r['total'], $r['currency'])) ?></td>
        <td class="num nowrap"><?= $r['doc_type'] === 'invoice' && $r['status'] !== 'cancelled' ? e(inv_money(max(0, $bal), $r['currency'])) : '<span class="muted">—</span>' ?></td>
        <td><?= inv_status_pill($r) ?></td>
        <td class="row-actions">
          <a href="<?= $view ?>" class="icon-btn" title="View &amp; download"><i class="ri-eye-line"></i></a>
          <a href="<?= url('admin/invoice-edit.php?id=' . $r['id']) ?>" class="icon-btn" title="Edit"><i class="ri-pencil-line"></i></a>
          <form method="post" data-confirm="Make a copy of <?= e($r['invoice_no']) ?> as a new draft?">
            <?= csrf_field() ?><input type="hidden" name="op" value="duplicate"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn" title="Duplicate"><i class="ri-file-copy-line"></i></button>
          </form>
          <form method="post" data-confirm="Delete <?= e($r['invoice_no']) ?> and its history permanently? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn danger" title="Delete"><i class="ri-delete-bin-6-line"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if ($pages > 1): ?>
  <nav class="pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a href="<?= e($link(['page' => $i])) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php admin_footer();
