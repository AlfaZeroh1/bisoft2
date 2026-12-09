<?php
require __DIR__ . '/includes/auth.php';
require_admin();
guard_post();
invoice_schema();

$id = (int)($_GET['id'] ?? 0);
$inv = $id ? inv_load($id) : null;
if (!$inv) {
    flash('error', 'Invoice not found.');
    redirect(url('admin/invoices.php'));
}
$self = url('admin/invoice.php?id=' . $id);

/* ---------- download a stored copy ---------- */
if (isset($_GET['file'])) {
    $rev = row('SELECT file FROM invoice_revisions WHERE id = ? AND invoice_id = ?', [(int)$_GET['file'], $id]);
    $path = $rev && $rev['file'] ? realpath(INV_STORAGE . '/' . $rev['file']) : false;
    $root = realpath(INV_STORAGE);
    if (!$path || !$root || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
        flash('error', 'That saved copy is no longer on the server.');
        redirect($self);
    }
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="' . basename($path) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

/* ---------- quick status / payment actions ---------- */
if (is_post()) {
    $op = (string)($_POST['op'] ?? '');
    $new = $inv;
    $extra = [];
    $today = date('Y-m-d');
    switch ($op) {
        case 'sent':
            $new['status'] = 'sent';
            break;
        case 'paid':
            $new['status'] = 'paid';
            $new['amount_paid'] = $inv['total'];
            break;
        case 'cancel':
            $new['status'] = 'cancelled';
            break;
        case 'reopen':
            $new['status'] = (float)$inv['amount_paid'] > 0 ? 'partial' : 'sent';
            break;
        case 'payment':
            $amt = round((float)str_replace(',', '', (string)($_POST['amount'] ?? 0)), 2);
            if ($amt <= 0) { flash('error', 'Enter the amount received.'); redirect($self); }
            $new['amount_paid'] = round((float)$inv['amount_paid'] + $amt, 2);
            $new['status'] = $new['amount_paid'] >= (float)$inv['total'] ? 'paid' : 'partial';
            $how = mb_substr(trim((string)($_POST['method'] ?? '')), 0, 120);
            $extra[] = 'Payment received: ' . inv_money($amt, $inv['currency']) . ($how !== '' ? " ($how)" : '');
            break;
        default:
            redirect($self);
    }
    $res = inv_update($inv, $new, $inv['items'], $op === 'payment' ? 'payment' : 'status', $extra);
    if (empty($res['stored'])) flash('error', 'Saved, but the copy could not be written to storage/invoices. Make that folder writable by the web server.');
    if ($res['changed']) flash('success', $op === 'payment' ? 'Payment recorded.' : 'Status updated.');
    redirect($self);
}

/* ---------- which version to show ---------- */
$revs = rows('SELECT id, version, action, user_name, changes, file, created_at FROM invoice_revisions WHERE invoice_id = ? ORDER BY version DESC, id DESC', [$id]);
$showV = (int)($_GET['v'] ?? 0);
$snap = inv_snapshot($inv);
$isOld = false;
if ($showV && $showV !== (int)$inv['version']) {
    $json = val('SELECT snapshot FROM invoice_revisions WHERE invoice_id = ? AND version = ? ORDER BY id DESC LIMIT 1', [$id, $showV]);
    $old = $json ? json_decode((string)$json, true) : null;
    if ($old) { $snap = $old; $isOld = true; }
}
$snap['from'] ??= inv_company();
$balance = round((float)$inv['total'] - (float)$inv['amount_paid'], 2);
$st = $inv['status'];
$fileName = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$snap['invoice_no']) . ($isOld ? '-v' . $showV : '');

admin_header($inv['invoice_no'], 'invoices', [admin_asset('invoice.css')]);
?>
<div class="page-actions inv-toolbar">
  <a href="<?= url('admin/invoices.php') ?>" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> Invoices</a>
  <div class="quick">
    <a href="<?= url('admin/invoice-edit.php?id=' . $id) ?>" class="btn btn-ghost btn-sm"><i class="ri-pencil-line"></i> Edit</a>
    <button type="button" class="btn btn-ghost btn-sm" onclick="window.print()"><i class="ri-printer-line"></i> Print</button>
    <button type="button" class="btn btn-primary btn-sm" data-pdf="<?= e($fileName) ?>.pdf"><i class="ri-file-pdf-2-line"></i> Download PDF</button>
  </div>
</div>

<?php if ($isOld): ?>
  <div class="alert alert-info">You are looking at version <?= $showV ?>. <a href="<?= $self ?>">Show the current version (v<?= (int)$inv['version'] ?>)</a></div>
<?php endif; ?>

<div class="inv-layout">
  <div class="inv-paper-wrap">
    <div class="inv-paper" id="invPaper">
      <?= inv_document($snap, asset('img/logo-dark-text.svg')) ?>
    </div>
  </div>

  <aside class="inv-side">
    <section class="panel">
      <div class="panel-head">
        <h3 class="panel-title">Status</h3>
        <?= inv_status_pill($inv) ?>
      </div>
      <dl class="sum-lines compact">
        <div><dt>Total</dt><dd><?= e(inv_money($inv['total'], $inv['currency'])) ?></dd></div>
        <?php if ($inv['doc_type'] !== 'quotation'): ?>
          <div><dt>Paid</dt><dd><?= e(inv_money($inv['amount_paid'], $inv['currency'])) ?></dd></div>
          <div class="sum-balance"><dt>Balance</dt><dd><?= e(inv_money(max(0, $balance), $inv['currency'])) ?></dd></div>
        <?php endif; ?>
      </dl>

      <div class="status-actions">
        <?php $btn = function (string $op, string $label, string $icon, string $cls = 'btn-ghost', string $confirm = '') { ?>
          <form method="post" <?= $confirm ? 'data-confirm="' . e($confirm) . '"' : '' ?>>
            <?= csrf_field() ?><input type="hidden" name="op" value="<?= $op ?>">
            <button class="btn <?= $cls ?> btn-sm btn-block"><i class="<?= $icon ?>"></i> <?= e($label) ?></button>
          </form>
        <?php };
        if ($st === 'draft') $btn('sent', 'Mark as sent', 'ri-send-plane-line');
        if ($inv['doc_type'] !== 'quotation' && in_array($st, ['draft', 'sent', 'partial'], true)) $btn('paid', 'Mark as fully paid', 'ri-checkbox-circle-line');
        if (in_array($st, ['paid', 'cancelled'], true)) $btn('reopen', 'Reopen', 'ri-arrow-go-back-line');
        if ($st !== 'cancelled') $btn('cancel', 'Cancel ' . strtolower(inv_types()[$inv['doc_type']]), 'ri-close-circle-line', 'btn-danger', 'Mark this document as cancelled?');
        ?>
      </div>

      <?php if ($inv['doc_type'] !== 'quotation' && in_array($st, ['draft', 'sent', 'partial'], true)): ?>
        <form method="post" class="pay-form">
          <?= csrf_field() ?><input type="hidden" name="op" value="payment">
          <label class="mono tiny muted" for="payAmt">Record a payment</label>
          <div class="pay-row">
            <input id="payAmt" name="amount" inputmode="decimal" placeholder="<?= e($inv['currency']) ?> amount" value="<?= $balance > 0 ? e(number_format($balance, 2, '.', '')) : '' ?>">
            <input name="method" placeholder="M-Pesa, bank…" aria-label="Payment method">
          </div>
          <button class="btn btn-ghost btn-sm btn-block"><i class="ri-money-dollar-circle-line"></i> Add payment</button>
        </form>
      <?php endif; ?>

      <div class="status-actions">
        <?php if ($inv['doc_type'] !== 'invoice'): ?>
          <form method="post" action="<?= url('admin/invoices.php') ?>">
            <?= csrf_field() ?><input type="hidden" name="op" value="duplicate"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="as" value="invoice">
            <button class="btn btn-ghost btn-sm btn-block"><i class="ri-exchange-line"></i> Convert to invoice</button>
          </form>
        <?php endif; ?>
        <form method="post" action="<?= url('admin/invoices.php') ?>">
          <?= csrf_field() ?><input type="hidden" name="op" value="duplicate"><input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn btn-ghost btn-sm btn-block"><i class="ri-file-copy-line"></i> Duplicate</button>
        </form>
      </div>
    </section>

    <section class="panel">
      <h3 class="panel-title">History</h3>
      <ol class="history">
        <?php foreach ($revs as $r): $changes = json_decode((string)$r['changes'], true) ?: []; $isCur = (int)$r['version'] === (int)$inv['version']; ?>
          <li class="<?= ($isOld ? (int)$r['version'] === $showV : $isCur) ? 'current' : '' ?>">
            <div class="h-head">
              <strong>v<?= (int)$r['version'] ?></strong>
              <span class="muted"><?= e(ucfirst($r['action'])) ?> · <?= e($r['user_name'] ?: 'System') ?></span>
            </div>
            <span class="mono tiny muted"><?= e(fmt_date($r['created_at'], 'M j, Y · H:i')) ?></span>
            <?php if ($changes): ?>
              <ul><?php foreach (array_slice($changes, 0, 8) as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
                <?php if (count($changes) > 8): ?><li class="muted">+<?= count($changes) - 8 ?> more</li><?php endif; ?></ul>
            <?php endif; ?>
            <div class="h-links">
              <a href="<?= $isCur ? $self : $self . '&v=' . (int)$r['version'] ?>">View</a>
              <?php if ($r['file']): ?><a href="<?= $self ?>&file=<?= (int)$r['id'] ?>" target="_blank">Saved copy</a><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  </aside>
</div>
<?php admin_footer(['https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js', admin_asset('invoice-view.js')]);
