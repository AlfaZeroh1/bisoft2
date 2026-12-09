<?php
/**
 * Invoice generator: schema, numbering, totals, history and the printable document.
 * Used by admin/invoices.php, admin/invoice.php and admin/invoice-edit.php.
 */

const INV_STORAGE = ROOT . '/storage/invoices';

/** Creates the invoice tables the first time the module is opened. */
function invoice_schema(): void
{
    if (setting('inv_schema') === '1') return;
    $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS invoices (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        invoice_no VARCHAR(40) NOT NULL,
        doc_type VARCHAR(20) NOT NULL DEFAULT 'invoice',
        title VARCHAR(200) NOT NULL DEFAULT '',
        summary TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'draft',
        currency CHAR(3) NOT NULL DEFAULT 'KES',
        issue_date DATE NOT NULL,
        due_date DATE NULL,
        reference VARCHAR(120) NOT NULL DEFAULT '',
        client_name VARCHAR(160) NOT NULL,
        client_company VARCHAR(160) NOT NULL DEFAULT '',
        client_email VARCHAR(160) NOT NULL DEFAULT '',
        client_phone VARCHAR(60) NOT NULL DEFAULT '',
        client_address TEXT NULL,
        client_tax_id VARCHAR(60) NOT NULL DEFAULT '',
        discount_type VARCHAR(10) NOT NULL DEFAULT 'percent',
        discount_value DECIMAL(14,2) NOT NULL DEFAULT 0,
        tax_label VARCHAR(40) NOT NULL DEFAULT 'VAT',
        tax_rate DECIMAL(6,3) NOT NULL DEFAULT 0,
        subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
        discount_total DECIMAL(14,2) NOT NULL DEFAULT 0,
        tax_total DECIMAL(14,2) NOT NULL DEFAULT 0,
        total DECIMAL(14,2) NOT NULL DEFAULT 0,
        amount_paid DECIMAL(14,2) NOT NULL DEFAULT 0,
        notes TEXT NULL,
        terms TEXT NULL,
        payment_info TEXT NULL,
        version INT UNSIGNED NOT NULL DEFAULT 1,
        created_by INT UNSIGNED NULL,
        updated_by INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_invoice_no (invoice_no),
        KEY idx_inv_status (status),
        KEY idx_inv_issue (issue_date)
    ) $opts");
    db()->exec("CREATE TABLE IF NOT EXISTS invoice_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        invoice_id INT UNSIGNED NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        kind VARCHAR(10) NOT NULL DEFAULT 'item',
        description VARCHAR(500) NOT NULL DEFAULT '',
        details TEXT NULL,
        unit VARCHAR(30) NOT NULL DEFAULT '',
        qty DECIMAL(14,3) NOT NULL DEFAULT 1,
        rate DECIMAL(14,2) NOT NULL DEFAULT 0,
        amount DECIMAL(14,2) NOT NULL DEFAULT 0,
        KEY idx_item_invoice (invoice_id),
        CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
    ) $opts");
    db()->exec("CREATE TABLE IF NOT EXISTS invoice_revisions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        invoice_id INT UNSIGNED NOT NULL,
        version INT UNSIGNED NOT NULL,
        action VARCHAR(20) NOT NULL,
        user_id INT UNSIGNED NULL,
        user_name VARCHAR(120) NOT NULL DEFAULT '',
        changes TEXT NULL,
        snapshot MEDIUMTEXT NOT NULL,
        file VARCHAR(255) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_rev_invoice (invoice_id, version),
        CONSTRAINT fk_rev_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
    ) $opts");
    set_setting('inv_schema', '1');
}

function set_setting(string $key, string $value): void
{
    q('DELETE FROM settings WHERE `key` = ?', [$key]);
    q('INSERT INTO settings (`key`, `value`) VALUES (?, ?)', [$key, $value]);
}

/* ---------------------------------------------------------------
 * Reference lists
 * ------------------------------------------------------------- */

function inv_currencies(): array
{
    return [
        'KES' => ['Kenya Shillings', 'KSh'],
        'USD' => ['US Dollars', '$'],
        'EUR' => ['Euros', '€'],
        'GBP' => ['Pounds Sterling', '£'],
        'UGX' => ['Uganda Shillings', 'USh'],
        'TZS' => ['Tanzania Shillings', 'TSh'],
        'RWF' => ['Rwanda Francs', 'FRw'],
        'ZAR' => ['South African Rand', 'R'],
        'NGN' => ['Nigerian Naira', '₦'],
        'AED' => ['UAE Dirhams', 'AED'],
        'CAD' => ['Canadian Dollars', 'C$'],
        'AUD' => ['Australian Dollars', 'A$'],
        'INR' => ['Indian Rupees', '₹'],
        'CNY' => ['Chinese Yuan', '¥'],
    ];
}

function inv_types(): array
{
    return ['invoice' => 'Invoice', 'proforma' => 'Proforma invoice', 'quotation' => 'Quotation'];
}

function inv_statuses(): array
{
    return ['draft' => 'Draft', 'sent' => 'Sent', 'partial' => 'Partially paid', 'paid' => 'Paid', 'cancelled' => 'Cancelled'];
}

/** Status shown to people: "overdue" is worked out from the due date. */
function inv_display_status(array $inv): string
{
    if (in_array($inv['status'], ['sent', 'partial'], true) && !empty($inv['due_date']) && $inv['due_date'] < date('Y-m-d')) {
        return 'overdue';
    }
    return $inv['status'];
}

function inv_status_pill(array $inv): string
{
    $s = inv_display_status($inv);
    $label = $s === 'overdue' ? 'Overdue' : (inv_statuses()[$s] ?? ucfirst($s));
    return '<span class="pill inv-pill inv-' . e($s) . '">' . e($label) . '</span>';
}

function inv_money($amount, string $cur, bool $code = true): string
{
    $n = number_format((float)$amount, 2);
    return $code ? $cur . ' ' . $n : $n;
}

function inv_qty($q): string
{
    $s = rtrim(rtrim(number_format((float)$q, 3, '.', ','), '0'), '.');
    return $s === '' ? '0' : $s;
}

function inv_prefix(string $type): string
{
    $p = ['invoice' => setting('inv_prefix', 'INV'), 'proforma' => 'PF', 'quotation' => 'QT'][$type] ?? 'INV';
    return preg_replace('/[^A-Za-z0-9-]/', '', $p) ?: 'INV';
}

/** Next number for a type, e.g. INV-2026-0007. */
function inv_next_number(string $type): string
{
    $base = inv_prefix($type) . '-' . date('Y') . '-';
    $max = 0;
    foreach (rows('SELECT invoice_no FROM invoices WHERE invoice_no LIKE ?', [$base . '%']) as $r) {
        $max = max($max, (int)substr($r['invoice_no'], strlen($base)));
    }
    return $base . str_pad((string)($max + 1), 4, '0', STR_PAD_LEFT);
}

/* ---------------------------------------------------------------
 * Totals
 * ------------------------------------------------------------- */

/** Fills subtotal, discount_total, tax_total, total and each item's amount. */
function inv_calculate(array &$inv, array &$items): void
{
    $sub = 0.0;
    foreach ($items as &$it) {
        if ($it['kind'] === 'section') { $it['qty'] = 0; $it['rate'] = 0; $it['amount'] = 0; continue; }
        $it['amount'] = round((float)$it['qty'] * (float)$it['rate'], 2);
        $sub += $it['amount'];
    }
    unset($it);
    $sub = round($sub, 2);
    $dv = max(0, (float)$inv['discount_value']);
    $disc = $inv['discount_type'] === 'amount' ? min($dv, $sub) : round($sub * min($dv, 100) / 100, 2);
    $tax = round(($sub - $disc) * max(0, (float)$inv['tax_rate']) / 100, 2);
    $inv['subtotal'] = $sub;
    $inv['discount_total'] = $disc;
    $inv['tax_total'] = $tax;
    $inv['total'] = round($sub - $disc + $tax, 2);
}

/* ---------------------------------------------------------------
 * Loading, snapshots and history
 * ------------------------------------------------------------- */

const INV_FIELDS = [
    'invoice_no', 'doc_type', 'title', 'summary', 'status', 'currency', 'issue_date', 'due_date', 'reference',
    'client_name', 'client_company', 'client_email', 'client_phone', 'client_address', 'client_tax_id',
    'discount_type', 'discount_value', 'tax_label', 'tax_rate', 'subtotal', 'discount_total', 'tax_total',
    'total', 'amount_paid', 'notes', 'terms', 'payment_info',
];

function inv_load(int $id): ?array
{
    $inv = row('SELECT * FROM invoices WHERE id = ?', [$id]);
    if (!$inv) return null;
    $inv['items'] = rows('SELECT kind, description, details, unit, qty, rate, amount FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id', [$id]);
    return $inv;
}

/** A frozen copy of everything that appears on the document. */
function inv_snapshot(array $inv): array
{
    $s = [];
    foreach (INV_FIELDS as $f) $s[$f] = $inv[$f] ?? null;
    $s['items'] = array_map(fn($it) => [
        'kind' => $it['kind'], 'description' => (string)$it['description'], 'details' => (string)($it['details'] ?? ''),
        'unit' => (string)$it['unit'], 'qty' => (float)$it['qty'], 'rate' => (float)$it['rate'], 'amount' => (float)$it['amount'],
    ], $inv['items'] ?? []);
    $s['from'] = inv_company();
    return $s;
}

/** The sender block printed on the invoice (frozen into every version). */
function inv_company(): array
{
    return [
        'name'    => setting('inv_company', 'Bisoft Systems Limited'),
        'address' => setting('inv_address', setting('address', 'Thika Road, Ruiru, Kenya')),
        'email'   => setting('inv_email', setting('email')),
        'phone'   => setting('inv_phone', setting('phone')),
        'tax_id'  => setting('inv_tax_id'),
        'website' => preg_replace('~^https?://~', '', rtrim((string)($GLOBALS['config']['base_url'] ?? ''), '/')),
        'footer'  => setting('inv_footer', 'Thank you for your business.'),
    ];
}

/** Human-readable list of what changed between two snapshots. */
function inv_diff(array $old, array $new): array
{
    $labels = [
        'invoice_no' => 'Number', 'doc_type' => 'Document type', 'title' => 'Headline', 'summary' => 'Details',
        'status' => 'Status', 'currency' => 'Currency', 'issue_date' => 'Issue date', 'due_date' => 'Due date',
        'reference' => 'Reference', 'client_name' => 'Client name', 'client_company' => 'Client company',
        'client_email' => 'Client email', 'client_phone' => 'Client phone', 'client_address' => 'Client address',
        'client_tax_id' => 'Client tax PIN', 'discount_type' => 'Discount type', 'discount_value' => 'Discount',
        'tax_label' => 'Tax name', 'tax_rate' => 'Tax rate', 'amount_paid' => 'Amount paid',
        'notes' => 'Notes', 'terms' => 'Terms', 'payment_info' => 'Payment details',
    ];
    $long = ['summary', 'client_address', 'notes', 'terms', 'payment_info'];
    $num = ['discount_value', 'tax_rate', 'amount_paid'];
    $out = [];
    foreach ($labels as $f => $label) {
        $a = $old[$f] ?? ''; $b = $new[$f] ?? '';
        if (in_array($f, $num, true) ? (float)$a === (float)$b : trim((string)$a) === trim((string)$b)) continue;
        if (in_array($f, $long, true)) { $out[] = "$label edited"; continue; }
        if ($f === 'status') { $a = inv_statuses()[$a] ?? $a; $b = inv_statuses()[$b] ?? $b; }
        if ($f === 'doc_type') { $a = inv_types()[$a] ?? $a; $b = inv_types()[$b] ?? $b; }
        if (in_array($f, $num, true)) { $a = inv_qty($a); $b = inv_qty($b); }
        $out[] = sprintf('%s: %s → %s', $label, $a === '' ? '—' : $a, $b === '' ? '—' : $b);
    }

    $key = fn($it) => $it['kind'] . '|' . mb_strtolower(trim($it['description']));
    $oldItems = []; foreach ($old['items'] ?? [] as $it) $oldItems[$key($it)] = $it;
    $newItems = []; foreach ($new['items'] ?? [] as $it) $newItems[$key($it)] = $it;
    foreach ($newItems as $k => $it) {
        $what = $it['kind'] === 'section' ? 'section' : 'item';
        if (!isset($oldItems[$k])) { $out[] = "Added $what “{$it['description']}”"; continue; }
        $o = $oldItems[$k];
        $bits = [];
        if ((float)$o['qty'] !== (float)$it['qty']) $bits[] = 'qty ' . inv_qty($o['qty']) . ' → ' . inv_qty($it['qty']);
        if ((float)$o['rate'] !== (float)$it['rate']) $bits[] = 'rate ' . inv_qty($o['rate']) . ' → ' . inv_qty($it['rate']);
        if ((string)$o['unit'] !== (string)$it['unit']) $bits[] = 'unit';
        if (trim((string)$o['details']) !== trim((string)$it['details'])) $bits[] = 'details';
        if ($bits) $out[] = "Changed “{$it['description']}”: " . implode(', ', $bits);
    }
    foreach ($oldItems as $k => $it) {
        if (!isset($newItems[$k])) $out[] = 'Removed ' . ($it['kind'] === 'section' ? 'section' : 'item') . " “{$it['description']}”";
    }
    if (!$out && array_keys($oldItems) !== array_keys($newItems)) $out[] = 'Reordered items';
    if ((float)($old['total'] ?? 0) !== (float)($new['total'] ?? 0)) {
        $out[] = 'Total: ' . inv_money($old['total'], (string)$old['currency']) . ' → ' . inv_money($new['total'], (string)$new['currency']);
    }
    if (($old['from'] ?? null) != ($new['from'] ?? null) && $out) $out[] = 'Company details updated from settings';
    return $out;
}

/**
 * Records a version: the snapshot goes into invoice_revisions and a standalone
 * HTML copy is written to storage/invoices/<number>/v<version>.html.
 * Returns false if the file could not be written (the DB copy is always kept).
 */
function inv_record(int $id, int $version, string $action, array $changes, array $snapshot): bool
{
    $u = current_user();
    $file = null;
    $dir = INV_STORAGE . '/' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$snapshot['invoice_no']);
    $ok = (is_dir($dir) || @mkdir($dir, 0775, true));
    if ($ok) {
        $name = 'v' . $version . '-' . date('Ymd-His') . '.html';
        $ok = @file_put_contents($dir . '/' . $name, inv_standalone_html($snapshot, $version)) !== false;
        if ($ok) $file = basename($dir) . '/' . $name;
    }
    q('INSERT INTO invoice_revisions (invoice_id, version, action, user_id, user_name, changes, snapshot, file, created_at) VALUES (?,?,?,?,?,?,?,?,?)', [
        $id, $version, $action, $u['id'] ?? null, $u['name'] ?? '', json_encode(array_values($changes), JSON_UNESCAPED_UNICODE),
        json_encode($snapshot, JSON_UNESCAPED_UNICODE), $file, date('Y-m-d H:i:s'),
    ]);
    return $ok;
}

/** Writes header fields + items for an invoice (insert when $id is 0). Returns the id. */
function inv_save(int $id, array $inv, array $items, int $version): int
{
    $u = current_user();
    $now = date('Y-m-d H:i:s');
    $cols = INV_FIELDS;
    $vals = array_map(fn($c) => $inv[$c] ?? null, $cols);
    if ($id) {
        $set = implode(', ', array_map(fn($c) => "`$c` = ?", $cols));
        q("UPDATE invoices SET $set, version = ?, updated_by = ?, updated_at = ? WHERE id = ?", array_merge($vals, [$version, $u['id'] ?? null, $now, $id]));
        q('DELETE FROM invoice_items WHERE invoice_id = ?', [$id]);
    } else {
        $list = implode(', ', array_map(fn($c) => "`$c`", $cols));
        $marks = implode(', ', array_fill(0, count($cols), '?'));
        q("INSERT INTO invoices ($list, version, created_by, updated_by, created_at, updated_at) VALUES ($marks, ?, ?, ?, ?, ?)",
            array_merge($vals, [$version, $u['id'] ?? null, $u['id'] ?? null, $now, $now]));
        $id = (int)db()->lastInsertId();
    }
    $st = db()->prepare('INSERT INTO invoice_items (invoice_id, sort_order, kind, description, details, unit, qty, rate, amount) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach (array_values($items) as $i => $it) {
        $st->execute([$id, $i, $it['kind'], $it['description'], $it['details'], $it['unit'], $it['qty'], $it['rate'], $it['amount']]);
    }
    return $id;
}

/** Applies a change to an existing invoice and records it as a new version. */
function inv_update(array $current, array $inv, array $items, string $action, array $extraChanges = []): array
{
    $before = inv_snapshot($current);
    $inv['items'] = $items;
    $after = inv_snapshot($inv);
    $diff = inv_diff($before, $after);
    if (!$diff) return ['changed' => false, 'stored' => true];
    $changes = array_merge($extraChanges, $diff);
    $version = (int)$current['version'] + 1;
    db()->beginTransaction();
    try {
        inv_save((int)$current['id'], $inv, $items, $version);
        $stored = inv_record((int)$current['id'], $version, $action, $changes, $after);
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
    return ['changed' => true, 'stored' => $stored, 'version' => $version];
}

function inv_create(array $inv, array $items, array $changes): array
{
    $inv['items'] = $items;
    db()->beginTransaction();
    try {
        $id = inv_save(0, $inv, $items, 1);
        $stored = inv_record($id, 1, 'created', $changes, inv_snapshot($inv));
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
    return ['id' => $id, 'stored' => $stored];
}

/* ---------------------------------------------------------------
 * Amount in words
 * ------------------------------------------------------------- */

function inv_words(int $n): string
{
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
        'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    if ($n === 0) return 'Zero';
    $chunk = function (int $n) use ($ones, $tens): string {
        $w = [];
        if ($n >= 100) { $w[] = $ones[intdiv($n, 100)] . ' Hundred'; $n %= 100; if ($n) $w[] = 'and'; }
        if ($n >= 20) { $w[] = $tens[intdiv($n, 10)] . ($n % 10 ? '-' . $ones[$n % 10] : ''); }
        elseif ($n) { $w[] = $ones[$n]; }
        return implode(' ', $w);
    };
    $out = [];
    foreach ([1000000000 => 'Billion', 1000000 => 'Million', 1000 => 'Thousand', 1 => ''] as $size => $name) {
        if ($n >= $size) {
            $out[] = trim($chunk(intdiv($n, $size)) . ' ' . $name);
            $n %= $size;
        }
    }
    return implode(' ', $out);
}

function inv_amount_words(float $amount, string $cur): string
{
    $amount = round(max(0, $amount), 2);
    $whole = (int)floor($amount);
    $cents = (int)round(($amount - $whole) * 100);
    $name = inv_currencies()[$cur][0] ?? $cur;
    return $name . ' ' . inv_words($whole) . ($cents ? ' and ' . str_pad((string)$cents, 2, '0', STR_PAD_LEFT) . '/100' : '') . ' only';
}

/* ---------------------------------------------------------------
 * The document
 * ------------------------------------------------------------- */

/** Renders the invoice paper from a snapshot (see inv_snapshot). */
function inv_document(array $s, string $logoSrc): string
{
    $cur = (string)$s['currency'];
    $from = $s['from'] ?? inv_company();
    $type = inv_types()[$s['doc_type']] ?? 'Invoice';
    $isQuote = $s['doc_type'] === 'quotation';
    $balance = round((float)$s['total'] - (float)$s['amount_paid'], 2);
    $status = inv_display_status($s);
    $stamp = ['paid' => 'Paid', 'cancelled' => 'Cancelled', 'draft' => 'Draft', 'overdue' => 'Overdue'][$status] ?? '';
    $nl = fn($t) => nl2br(e(trim((string)$t)));

    $sections = count(array_filter($s['items'], fn($i) => $i['kind'] === 'section'));
    $hasUnits = (bool)array_filter($s['items'], fn($i) => trim((string)$i['unit']) !== '');

    ob_start(); ?>
<article class="inv-doc">
  <?php if ($stamp): ?><div class="inv-stamp inv-stamp-<?= e($status) ?>"><?= e($stamp) ?></div><?php endif; ?>
  <header class="inv-top">
    <div class="inv-brand">
      <img src="<?= e($logoSrc) ?>" alt="<?= e($from['name']) ?>">
    </div>
    <div class="inv-title">
      <h1><?= e($type) ?></h1>
      <p class="inv-no"><?= e($s['invoice_no']) ?></p>
    </div>
  </header>

  <section class="inv-parties">
    <div>
      <h4>From</h4>
      <strong><?= e($from['name']) ?></strong>
      <p><?= $nl($from['address']) ?></p>
      <p><?= e(implode(' · ', array_filter([$from['phone'], $from['email']]))) ?></p>
      <?php if ($from['tax_id']): ?><p>PIN: <?= e($from['tax_id']) ?></p><?php endif; ?>
    </div>
    <div>
      <h4><?= $isQuote ? 'Prepared for' : 'Bill to' ?></h4>
      <strong><?= e($s['client_company'] ?: $s['client_name']) ?></strong>
      <?php if ($s['client_company']): ?><p>Attn: <?= e($s['client_name']) ?></p><?php endif; ?>
      <?php if (trim((string)$s['client_address']) !== ''): ?><p><?= $nl($s['client_address']) ?></p><?php endif; ?>
      <p><?= e(implode(' · ', array_filter([$s['client_phone'], $s['client_email']]))) ?></p>
      <?php if ($s['client_tax_id']): ?><p>PIN: <?= e($s['client_tax_id']) ?></p><?php endif; ?>
    </div>
    <dl class="inv-meta">
      <div><dt><?= $isQuote ? 'Quote date' : 'Issue date' ?></dt><dd><?= e(fmt_date($s['issue_date'], 'd M Y')) ?></dd></div>
      <?php if ($s['due_date']): ?><div><dt><?= $isQuote ? 'Valid until' : 'Due date' ?></dt><dd><?= e(fmt_date($s['due_date'], 'd M Y')) ?></dd></div><?php endif; ?>
      <?php if ($s['reference']): ?><div><dt>Reference</dt><dd><?= e($s['reference']) ?></dd></div><?php endif; ?>
      <div><dt>Currency</dt><dd><?= e($cur) ?></dd></div>
    </dl>
  </section>

  <?php if ($s['title'] || trim((string)$s['summary']) !== ''): ?>
  <section class="inv-intro">
    <?php if ($s['title']): ?><h2><?= e($s['title']) ?></h2><?php endif; ?>
    <?php if (trim((string)$s['summary']) !== ''): ?><p><?= $nl($s['summary']) ?></p><?php endif; ?>
  </section>
  <?php endif; ?>

  <table class="inv-table">
    <thead>
      <tr>
        <th class="c-n">#</th><th>Description</th>
        <?php if ($hasUnits): ?><th class="c-unit">Unit</th><?php endif; ?>
        <th class="c-num">Qty</th><th class="c-num">Rate</th><th class="c-num">Amount</th>
      </tr>
    </thead>
    <tbody>
    <?php
    $n = 0; $secTotal = null; $secName = '';
    $cols = $hasUnits ? 6 : 5;
    $closeSection = function () use (&$secTotal, &$secName, $sections, $cols) {
        if ($secTotal !== null && $sections > 1) {
            echo '<tr class="inv-subtotal"><td colspan="' . ($cols - 1) . '">Subtotal · ' . e($secName) . '</td><td class="c-num">' . e(number_format($secTotal, 2)) . '</td></tr>';
        }
    };
    foreach ($s['items'] as $it):
        if ($it['kind'] === 'section'):
            $closeSection(); $secTotal = 0.0; $secName = $it['description']; ?>
      <tr class="inv-section"><td colspan="<?= $cols ?>"><?= e($it['description']) ?><?php if (trim((string)$it['details']) !== ''): ?><small><?= $nl($it['details']) ?></small><?php endif; ?></td></tr>
        <?php else: $n++; if ($secTotal !== null) $secTotal += (float)$it['amount']; ?>
      <tr>
        <td class="c-n"><?= $n ?></td>
        <td><strong><?= e($it['description']) ?></strong><?php if (trim((string)$it['details']) !== ''): ?><small><?= $nl($it['details']) ?></small><?php endif; ?></td>
        <?php if ($hasUnits): ?><td class="c-unit"><?= e($it['unit']) ?></td><?php endif; ?>
        <td class="c-num"><?= e(inv_qty($it['qty'])) ?></td>
        <td class="c-num"><?= e(number_format((float)$it['rate'], 2)) ?></td>
        <td class="c-num"><?= e(number_format((float)$it['amount'], 2)) ?></td>
      </tr>
        <?php endif;
    endforeach;
    $closeSection(); ?>
    </tbody>
  </table>

  <section class="inv-bottom">
    <div class="inv-words">
      <h4>Amount in words</h4>
      <p><?= e(inv_amount_words((float)$s['total'], $cur)) ?></p>
    </div>
    <table class="inv-totals">
      <tr><th>Subtotal</th><td><?= e(inv_money($s['subtotal'], $cur)) ?></td></tr>
      <?php if ((float)$s['discount_total'] > 0): ?>
        <tr><th>Discount<?= $s['discount_type'] === 'percent' ? ' (' . e(inv_qty($s['discount_value'])) . '%)' : '' ?></th><td>− <?= e(inv_money($s['discount_total'], $cur)) ?></td></tr>
      <?php endif; ?>
      <?php if ((float)$s['tax_rate'] > 0): ?>
        <tr><th><?= e($s['tax_label'] ?: 'Tax') ?> (<?= e(inv_qty($s['tax_rate'])) ?>%)</th><td><?= e(inv_money($s['tax_total'], $cur)) ?></td></tr>
      <?php endif; ?>
      <tr class="inv-grand"><th>Total</th><td><?= e(inv_money($s['total'], $cur)) ?></td></tr>
      <?php if (!$isQuote && (float)$s['amount_paid'] > 0): ?>
        <tr><th>Paid</th><td>− <?= e(inv_money($s['amount_paid'], $cur)) ?></td></tr>
        <tr class="inv-balance"><th>Balance due</th><td><?= e(inv_money(max(0, $balance), $cur)) ?></td></tr>
      <?php endif; ?>
    </table>
  </section>

  <?php if (trim((string)$s['payment_info']) !== '' || trim((string)$s['notes']) !== '' || trim((string)$s['terms']) !== ''): ?>
  <section class="inv-notes">
    <?php if (trim((string)$s['payment_info']) !== ''): ?><div><h4>Payment details</h4><p><?= $nl($s['payment_info']) ?></p></div><?php endif; ?>
    <?php if (trim((string)$s['notes']) !== ''): ?><div><h4>Notes</h4><p><?= $nl($s['notes']) ?></p></div><?php endif; ?>
    <?php if (trim((string)$s['terms']) !== ''): ?><div><h4>Terms &amp; conditions</h4><p><?= $nl($s['terms']) ?></p></div><?php endif; ?>
  </section>
  <?php endif; ?>

  <footer class="inv-foot">
    <span><?= e($from['footer']) ?></span>
    <span><?= e(implode(' · ', array_filter([$from['website'], $from['email'], $from['phone']]))) ?></span>
  </footer>
</article>
    <?php
    return (string)ob_get_clean();
}

/** A self-contained HTML file of one version (styles and logo inlined). */
function inv_standalone_html(array $s, int $version): string
{
    $css = (string)@file_get_contents(ROOT . '/admin/assets/invoice.css');
    $logo = (string)@file_get_contents(ROOT . '/assets/img/logo-dark-text.svg');
    $src = $logo !== '' ? 'data:image/svg+xml;base64,' . base64_encode($logo) : '';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($s['invoice_no'] . ' · v' . $version) . '</title>'
        . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@300;400;600&display=swap" rel="stylesheet">'
        . '<style>' . $css . '</style></head><body class="inv-page">'
        . inv_document($s, $src) . '</body></html>';
}

/** Turns posted form data into [$invoice, $items, $errors]. */
function inv_from_post(array $p): array
{
    $t = fn($k, $max = 500) => mb_substr(trim((string)($p[$k] ?? '')), 0, $max);
    $num = fn($k) => round((float)str_replace(',', '', (string)($p[$k] ?? 0)), 3);
    $date = function ($k) use ($p) {
        $v = trim((string)($p[$k] ?? ''));
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : null;
    };
    $inv = [
        'invoice_no' => $t('invoice_no', 40), 'doc_type' => $t('doc_type', 20), 'title' => $t('title', 200),
        'summary' => $t('summary', 5000), 'status' => $t('status', 20), 'currency' => strtoupper($t('currency', 3)),
        'issue_date' => $date('issue_date'), 'due_date' => $date('due_date'), 'reference' => $t('reference', 120),
        'client_name' => $t('client_name', 160), 'client_company' => $t('client_company', 160),
        'client_email' => $t('client_email', 160), 'client_phone' => $t('client_phone', 60),
        'client_address' => $t('client_address', 1000), 'client_tax_id' => $t('client_tax_id', 60),
        'discount_type' => ($p['discount_type'] ?? '') === 'amount' ? 'amount' : 'percent',
        'discount_value' => max(0, $num('discount_value')), 'tax_label' => $t('tax_label', 40),
        'tax_rate' => min(100, max(0, $num('tax_rate'))), 'amount_paid' => max(0, $num('amount_paid')),
        'notes' => $t('notes', 5000), 'terms' => $t('terms', 5000), 'payment_info' => $t('payment_info', 3000),
    ];
    $items = [];
    foreach ((array)($p['items'] ?? []) as $r) {
        if (!is_array($r)) continue;
        $kind = ($r['kind'] ?? '') === 'section' ? 'section' : 'item';
        $desc = mb_substr(trim((string)($r['description'] ?? '')), 0, 500);
        $qty = round((float)str_replace(',', '', (string)($r['qty'] ?? 0)), 3);
        $rate = round((float)str_replace(',', '', (string)($r['rate'] ?? 0)), 2);
        if ($desc === '' && ($kind === 'section' || $rate == 0)) continue;
        $items[] = ['kind' => $kind, 'description' => $desc === '' ? 'Item' : $desc,
            'details' => mb_substr(trim((string)($r['details'] ?? '')), 0, 2000), 'unit' => mb_substr(trim((string)($r['unit'] ?? '')), 0, 30),
            'qty' => $qty, 'rate' => $rate, 'amount' => 0];
    }

    $errors = [];
    if (!isset(inv_types()[$inv['doc_type']])) $inv['doc_type'] = 'invoice';
    if (!isset(inv_statuses()[$inv['status']])) $inv['status'] = 'draft';
    if (!isset(inv_currencies()[$inv['currency']])) $errors[] = 'Choose a currency.';
    if ($inv['client_name'] === '') $errors[] = 'Client name is required.';
    if (!$inv['issue_date']) $errors[] = 'Enter a valid issue date.';
    if ($inv['due_date'] && $inv['issue_date'] && $inv['due_date'] < $inv['issue_date']) $errors[] = 'The due date is before the issue date.';
    if ($inv['client_email'] !== '' && !filter_var($inv['client_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Client email looks wrong.';
    if ($inv['invoice_no'] !== '' && !preg_match('/^[A-Za-z0-9\/_.-]+$/', $inv['invoice_no'])) $errors[] = 'Use only letters, numbers, - / _ . in the invoice number.';
    if (!array_filter($items, fn($i) => $i['kind'] === 'item')) $errors[] = 'Add at least one line item.';

    inv_calculate($inv, $items);
    return [$inv, $items, $errors];
}

/** Defaults for a new invoice. */
function inv_blank(string $type = 'invoice'): array
{
    $days = (int)setting('inv_due_days', '14');
    return [
        'id' => 0, 'invoice_no' => '', 'doc_type' => $type, 'title' => '', 'summary' => '', 'status' => 'draft',
        'currency' => setting('inv_currency', 'KES'), 'issue_date' => date('Y-m-d'),
        'due_date' => $days > 0 ? date('Y-m-d', strtotime("+$days days")) : null, 'reference' => '',
        'client_name' => '', 'client_company' => '', 'client_email' => '', 'client_phone' => '', 'client_address' => '', 'client_tax_id' => '',
        'discount_type' => 'percent', 'discount_value' => 0, 'tax_label' => setting('inv_tax_label', 'VAT'),
        'tax_rate' => (float)setting('inv_tax_rate', '0'), 'subtotal' => 0, 'discount_total' => 0, 'tax_total' => 0, 'total' => 0,
        'amount_paid' => 0, 'notes' => setting('inv_notes'), 'terms' => setting('inv_terms'), 'payment_info' => setting('inv_payment_info'),
        'version' => 0, 'items' => [['kind' => 'item', 'description' => '', 'details' => '', 'unit' => '', 'qty' => 1, 'rate' => 0, 'amount' => 0]],
    ];
}
