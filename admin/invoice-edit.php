<?php
require __DIR__ . '/includes/auth.php';
require_admin();
guard_post();
invoice_schema();

$id = (int)($_GET['id'] ?? 0);
$current = $id ? inv_load($id) : null;
if ($id && !$current) {
    flash('error', 'Invoice not found.');
    redirect(url('admin/invoices.php'));
}
$type = isset(inv_types()[$_GET['type'] ?? '']) ? (string)$_GET['type'] : 'invoice';
$inv = $current ?: inv_blank($type);
$errors = [];

if (is_post()) {
    [$data, $items, $errors] = inv_from_post($_POST);
    if ($data['invoice_no'] === '') {
        $data['invoice_no'] = $current ? $current['invoice_no'] : inv_next_number($data['doc_type']);
    }
    if (val('SELECT COUNT(*) FROM invoices WHERE invoice_no = ? AND id <> ?', [$data['invoice_no'], $id])) {
        $errors[] = "Number {$data['invoice_no']} is already used by another document.";
    }
    if ($data['amount_paid'] > 0 && $data['amount_paid'] >= $data['total'] && $data['status'] === 'partial') $data['status'] = 'paid';

    if (!$errors) {
        $note = mb_substr(trim((string)($_POST['change_note'] ?? '')), 0, 300);
        if ($current) {
            $res = inv_update($current, $data, $items, 'updated', $note !== '' ? ["Note: $note"] : []);
            flash($res['changed'] ? 'success' : 'info', $res['changed'] ? "Saved {$data['invoice_no']} as version {$res['version']}." : 'No changes to save.');
            $target = $id;
        } else {
            $res = inv_create($data, $items, array_filter([inv_types()[$data['doc_type']] . ' created', $note !== '' ? "Note: $note" : '']));
            flash('success', "Created {$data['invoice_no']}.");
            $target = $res['id'];
        }
        if (empty($res['stored'])) {
            flash('error', 'Saved in the database, but the server could not write the invoice copy to storage/invoices. Make that folder writable by the web server.');
        }
        redirect(url(isset($_POST['stay']) ? 'admin/invoice-edit.php?id=' . $target : 'admin/invoice.php?id=' . $target));
    }
    $inv = array_merge($inv, $data, ['items' => $items ?: inv_blank()['items']]);
}

/* past clients for autofill */
$clients = [];
foreach (rows('SELECT client_name, client_company, client_email, client_phone, client_address, client_tax_id FROM invoices ORDER BY id DESC LIMIT 400') as $c) {
    $k = mb_strtolower($c['client_name'] . '|' . $c['client_company']);
    if (!isset($clients[$k])) $clients[$k] = $c;
}
$clients = array_values($clients);

$isNew = !$current;
$title = $isNew ? 'New ' . strtolower(inv_types()[$inv['doc_type']]) : 'Edit ' . $current['invoice_no'];
$cur = $inv['currency'];
$lastRev = $current ? row('SELECT user_name, created_at FROM invoice_revisions WHERE invoice_id = ? ORDER BY version DESC LIMIT 1', [$id]) : null;

/** One row of the bill-of-quantities editor. */
function boq_row(array $it): string
{
    $v = fn($k) => e((string)($it[$k] ?? ''));
    $num = fn($k, $dec) => e(rtrim(rtrim(number_format((float)($it[$k] ?? 0), $dec, '.', ''), '0'), '.') ?: '0');
    if (($it['kind'] ?? 'item') === 'section') {
        return '<tr class="boq-row boq-section"><td class="boq-handle" title="Drag to reorder"><i class="ri-draggable"></i></td>'
            . '<td colspan="5" class="boq-desc"><input type="hidden" data-f="kind" value="section">'
            . '<input data-f="description" value="' . $v('description') . '" placeholder="Section heading, e.g. Phase 1 — Design" aria-label="Section heading">'
            . '<textarea data-f="details" rows="1" placeholder="Section note (optional)" aria-label="Section note">' . $v('details') . '</textarea></td>'
            . '<td class="boq-act"><button type="button" class="icon-btn danger" data-act="del" title="Remove"><i class="ri-close-line"></i></button></td></tr>';
    }
    return '<tr class="boq-row"><td class="boq-handle" title="Drag to reorder"><i class="ri-draggable"></i></td>'
        . '<td class="boq-desc"><input type="hidden" data-f="kind" value="item">'
        . '<input data-f="description" value="' . $v('description') . '" placeholder="Item or service" aria-label="Description">'
        . '<textarea data-f="details" rows="1" placeholder="Details (optional)" aria-label="Details">' . $v('details') . '</textarea></td>'
        . '<td class="boq-unit"><input data-f="unit" value="' . $v('unit') . '" placeholder="Unit" aria-label="Unit"></td>'
        . '<td class="boq-qty"><input data-f="qty" value="' . $num('qty', 3) . '" inputmode="decimal" aria-label="Quantity"></td>'
        . '<td class="boq-rate"><input data-f="rate" value="' . $num('rate', 2) . '" inputmode="decimal" aria-label="Rate"></td>'
        . '<td class="boq-amt" data-label="Amount">0.00</td>'
        . '<td class="boq-act"><button type="button" class="icon-btn" data-act="dup" title="Duplicate line"><i class="ri-file-copy-line"></i></button>'
        . '<button type="button" class="icon-btn danger" data-act="del" title="Remove"><i class="ri-close-line"></i></button></td></tr>';
}

admin_header($title, 'invoices');
?>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="edit-form inv-form" id="invForm" data-dirty-check novalidate>
  <?= csrf_field() ?>
  <div class="form-main stack-panels">

    <section class="panel">
      <h3 class="panel-title">Document</h3>
      <div class="grid-3">
        <div class="fld">
          <label for="f_doc_type">Type</label>
          <select id="f_doc_type" name="doc_type">
            <?php foreach (inv_types() as $k => $l): ?><option value="<?= $k ?>" <?= $inv['doc_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="fld">
          <label for="f_invoice_no">Number</label>
          <input id="f_invoice_no" name="invoice_no" value="<?= e($inv['invoice_no']) ?>" placeholder="Automatic, e.g. <?= e(inv_prefix($inv['doc_type'])) ?>-<?= date('Y') ?>-0001">
        </div>
        <div class="fld">
          <label for="f_currency">Currency</label>
          <select id="f_currency" name="currency" data-currency>
            <?php foreach (inv_currencies() as $k => [$name]): ?><option value="<?= $k ?>" <?= $cur === $k ? 'selected' : '' ?>><?= $k ?> — <?= e($name) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="fld">
          <label for="f_issue_date">Issue date <b class="req">*</b></label>
          <input type="date" id="f_issue_date" name="issue_date" value="<?= e($inv['issue_date']) ?>" required>
        </div>
        <div class="fld">
          <label for="f_due_date" data-due-label>Due date</label>
          <input type="date" id="f_due_date" name="due_date" value="<?= e((string)$inv['due_date']) ?>">
        </div>
        <div class="fld">
          <label for="f_reference">Reference / PO</label>
          <input id="f_reference" name="reference" value="<?= e($inv['reference']) ?>" placeholder="Optional">
        </div>
      </div>
      <div class="fld">
        <label for="f_title">Headline</label>
        <input id="f_title" name="title" value="<?= e($inv['title']) ?>" placeholder="e.g. School management system — phase 1">
      </div>
      <div class="fld">
        <label for="f_summary">Details</label>
        <textarea id="f_summary" name="summary" rows="3" placeholder="A short description of the work this covers (optional)"><?= e((string)$inv['summary']) ?></textarea>
      </div>
    </section>

    <section class="panel">
      <h3 class="panel-title">Client</h3>
      <div class="grid-2">
        <div class="fld">
          <label for="f_client_name">Contact name <b class="req">*</b></label>
          <input id="f_client_name" name="client_name" value="<?= e($inv['client_name']) ?>" list="clientList" autocomplete="off" required>
          <datalist id="clientList">
            <?php foreach ($clients as $c): ?><option value="<?= e($c['client_name']) ?>"><?= e($c['client_company']) ?></option><?php endforeach; ?>
          </datalist>
          <small class="help">Pick a previous client to fill in their details.</small>
        </div>
        <div class="fld"><label for="f_client_company">Company</label><input id="f_client_company" name="client_company" value="<?= e($inv['client_company']) ?>"></div>
        <div class="fld"><label for="f_client_email">Email</label><input type="email" id="f_client_email" name="client_email" value="<?= e($inv['client_email']) ?>"></div>
        <div class="fld"><label for="f_client_phone">Phone</label><input id="f_client_phone" name="client_phone" value="<?= e($inv['client_phone']) ?>"></div>
        <div class="fld"><label for="f_client_address">Address</label><textarea id="f_client_address" name="client_address" rows="2"><?= e((string)$inv['client_address']) ?></textarea></div>
        <div class="fld"><label for="f_client_tax_id">KRA PIN / tax ID</label><input id="f_client_tax_id" name="client_tax_id" value="<?= e($inv['client_tax_id']) ?>"></div>
      </div>
    </section>

    <section class="panel boq-panel">
      <div class="panel-head">
        <h3 class="panel-title">Bill of quantities</h3>
        <span class="mono tiny muted">Paste rows from Excel into any description box</span>
      </div>
      <div class="boq-wrap">
        <table class="boq" id="boq">
          <thead><tr><th></th><th>Description</th><th>Unit</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th><th></th></tr></thead>
          <tbody id="boqBody">
            <?php foreach ($inv['items'] as $it) echo boq_row($it); ?>
          </tbody>
        </table>
      </div>
      <div class="boq-add">
        <button type="button" class="btn btn-ghost btn-sm" data-add="item"><i class="ri-add-line"></i> Add item</button>
        <button type="button" class="btn btn-ghost btn-sm" data-add="section"><i class="ri-heading"></i> Add section</button>
      </div>
      <template id="tplItem"><?= boq_row(['kind' => 'item', 'qty' => 1, 'rate' => 0]) ?></template>
      <template id="tplSection"><?= boq_row(['kind' => 'section']) ?></template>
    </section>

    <section class="panel">
      <h3 class="panel-title">Payment &amp; notes</h3>
      <div class="fld"><label for="f_payment_info">Payment details</label><textarea id="f_payment_info" name="payment_info" rows="3" placeholder="Bank name, account, M-Pesa paybill…"><?= e((string)$inv['payment_info']) ?></textarea></div>
      <div class="grid-2">
        <div class="fld"><label for="f_notes">Notes</label><textarea id="f_notes" name="notes" rows="3"><?= e((string)$inv['notes']) ?></textarea></div>
        <div class="fld"><label for="f_terms">Terms &amp; conditions</label><textarea id="f_terms" name="terms" rows="3"><?= e((string)$inv['terms']) ?></textarea></div>
      </div>
      <small class="help">Set the defaults for new invoices in <a href="<?= url('admin/settings.php#invoices') ?>">Site settings → Invoices</a>.</small>
    </section>
  </div>

  <aside class="form-side">
    <section class="panel inv-sum">
      <h3 class="panel-title">Summary</h3>
      <div class="fld">
        <label for="f_status">Status</label>
        <select id="f_status" name="status">
          <?php foreach (inv_statuses() as $k => $l): ?><option value="<?= $k ?>" <?= $inv['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <dl class="sum-lines">
        <div><dt>Subtotal</dt><dd data-out="subtotal">0.00</dd></div>
        <div class="sum-input">
          <dt>Discount</dt>
          <dd>
            <input name="discount_value" value="<?= e(inv_qty($inv['discount_value'])) ?>" inputmode="decimal" aria-label="Discount" data-calc>
            <select name="discount_type" aria-label="Discount type" data-calc>
              <option value="percent" <?= $inv['discount_type'] !== 'amount' ? 'selected' : '' ?>>%</option>
              <option value="amount" <?= $inv['discount_type'] === 'amount' ? 'selected' : '' ?>><?= e($cur) ?></option>
            </select>
          </dd>
        </div>
        <div class="sum-input">
          <dt><input name="tax_label" value="<?= e($inv['tax_label']) ?>" aria-label="Tax name" class="tax-label"></dt>
          <dd><input name="tax_rate" value="<?= e(inv_qty($inv['tax_rate'])) ?>" inputmode="decimal" aria-label="Tax rate" data-calc><span class="unit">%</span></dd>
        </div>
        <div class="sum-muted"><dt>Discount</dt><dd data-out="discount">0.00</dd></div>
        <div class="sum-muted"><dt>Tax</dt><dd data-out="tax">0.00</dd></div>
        <div class="sum-total"><dt>Total</dt><dd><span data-cur><?= e($cur) ?></span> <span data-out="total">0.00</span></dd></div>
        <div class="sum-input">
          <dt>Amount paid</dt>
          <dd><input name="amount_paid" value="<?= e(inv_qty($inv['amount_paid'])) ?>" inputmode="decimal" aria-label="Amount paid" data-calc></dd>
        </div>
        <div class="sum-balance"><dt>Balance</dt><dd><span data-cur><?= e($cur) ?></span> <span data-out="balance">0.00</span></dd></div>
      </dl>
      <p class="mono tiny muted words" data-out="words"></p>
    </section>

    <section class="panel">
      <?php if (!$isNew): ?>
        <div class="fld">
          <label for="f_change_note">What changed? <span class="muted">(optional)</span></label>
          <input id="f_change_note" name="change_note" placeholder="e.g. Client approved extra module" maxlength="300">
          <small class="help">Every save is kept as a new version with a list of changes.</small>
        </div>
      <?php endif; ?>
      <div class="btn-stack">
        <button class="btn btn-primary btn-block"><i class="ri-save-3-line"></i> <?= $isNew ? 'Create & preview' : 'Save & preview' ?></button>
        <button class="btn btn-ghost btn-block" name="stay" value="1"><?= $isNew ? 'Create & keep editing' : 'Save & keep editing' ?></button>
        <?php if (!$isNew): ?><a href="<?= url('admin/invoice.php?id=' . $id) ?>" class="btn btn-ghost btn-block">Cancel</a><?php endif; ?>
      </div>
      <?php if ($current): ?>
        <p class="mono tiny muted ver-line">Version <?= (int)$current['version'] ?><?= $lastRev ? ' · ' . e($lastRev['user_name']) . ' · ' . e(fmt_date($lastRev['created_at'], 'M j, H:i')) : '' ?></p>
      <?php endif; ?>
    </section>
  </aside>
</form>

<script type="application/json" id="invClients"><?= json_encode($clients, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="invMeta"><?= json_encode(['names' => array_map(fn($c) => $c[0], inv_currencies()), 'prefix' => array_combine(array_keys(inv_types()), array_map('inv_prefix', array_keys(inv_types()))), 'year' => date('Y')], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?></script>
<?php admin_footer(['https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js', admin_asset('invoice.js')]);
