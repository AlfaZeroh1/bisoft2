<?php
/**
 * Generic content manager: list / create / edit / delete for every entity in entities.php.
 */
require __DIR__ . '/includes/auth.php';
$user = require_login();
guard_post();

$type = (string)($_GET['type'] ?? '');
$all  = entities();
if (!isset($all[$type])) {
    flash('error', 'Unknown content type.');
    redirect(url('admin/'));
}
$ent    = $all[$type];
$table  = $type; // entity keys are table names
$fields = $ent['fields'];
$self   = url('admin/manage.php?type=' . $type);
$action = (string)($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);

/* ---------------------------------------------------------------
 * POST: delete / toggle / bulk
 * ------------------------------------------------------------- */
if (is_post() && isset($_POST['op'])) {
    $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? [$_POST['id'] ?? 0])));
    $op = $_POST['op'];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($op === 'delete') {
            $imgCols = array_keys(array_filter($fields, fn($f) => $f['type'] === 'image'));
            if ($imgCols) {
                foreach (rows("SELECT `" . implode('`,`', $imgCols) . "` FROM `$table` WHERE id IN ($in)", $ids) as $r) {
                    foreach ($r as $file) delete_upload($file);
                }
            }
            q("DELETE FROM `$table` WHERE id IN ($in)", $ids);
            flash('success', count($ids) . ' ' . $ent['singular'] . '(s) deleted.');
        } elseif ($op === 'publish' || $op === 'unpublish') {
            q("UPDATE `$table` SET status = ? WHERE id IN ($in)", array_merge([$op === 'publish' ? 1 : 0], $ids));
            flash('success', 'Status updated.');
        } elseif ($op === 'toggle') {
            q("UPDATE `$table` SET status = 1 - status WHERE id IN ($in)", $ids);
            flash('success', 'Status updated.');
        }
    }
    redirect($self);
}

/* ---------------------------------------------------------------
 * POST: save (create / update)
 * ------------------------------------------------------------- */
$errors = [];
$record = null;
if ($action === 'edit') {
    $record = row("SELECT * FROM `$table` WHERE id = ?", [$id]);
    if (!$record) {
        flash('error', ucfirst($ent['singular']) . ' not found.');
        redirect($self);
    }
}

if (is_post()) {
    $data = [];
    $newUploads = [];
    foreach ($fields as $col => $f) {
        $raw = $_POST[$col] ?? null;
        switch ($f['type']) {
            case 'checkbox':
                $data[$col] = isset($_POST[$col]) ? 1 : 0;
                break;
            case 'number':
            case 'select':
                $data[$col] = (int)$raw;
                break;
            case 'datetime':
                $ts = $raw ? strtotime((string)$raw) : false;
                $data[$col] = date('Y-m-d H:i:s', $ts ?: time());
                break;
            case 'image':
                try {
                    $up = handle_upload($col);
                } catch (RuntimeException $ex) {
                    $errors[] = $f['label'] . ': ' . $ex->getMessage();
                    $up = null;
                }
                if ($up) {
                    $data[$col] = $up;
                    $newUploads[] = $up;
                } elseif (!empty($_POST['remove_' . $col])) {
                    $data[$col] = null;
                }
                break;
            case 'url':
                $v = trim((string)$raw);
                if ($v !== '' && !preg_match('~^(https?://|mailto:|tel:|#|/)~i', $v)) $v = 'https://' . $v;
                $data[$col] = $v !== '' ? $v : null;
                break;
            case 'slug':
                $v = trim((string)$raw);
                $data[$col] = slugify($v !== '' ? $v : (string)($_POST[$f['from']] ?? ''));
                break;
            default:
                $v = is_string($raw) ? trim($raw) : '';
                if ($f['type'] === 'richtext' && trim(strip_tags($v, '<img>')) === '') $v = '';
                $data[$col] = $v;
        }
        if (!empty($f['required']) && ($data[$col] ?? '') === '') {
            $errors[] = $f['label'] . ' is required.';
        }
    }

    // unique slug
    foreach ($fields as $col => $f) {
        if ($f['type'] !== 'slug') continue;
        $base = $data[$col];
        $n = 2;
        while ((int)val("SELECT COUNT(*) FROM `$table` WHERE `$col` = ? AND id <> ?", [$data[$col], $id])) {
            $data[$col] = $base . '-' . $n++;
        }
    }

    if ($errors) {
        foreach ($newUploads as $f) delete_upload($f);
        $record = array_merge($record ?? [], $data);
    } else {
        $cols = array_keys($data);
        if ($action === 'edit') {
            // remove replaced/removed images
            foreach ($fields as $col => $f) {
                if ($f['type'] === 'image' && array_key_exists($col, $data) && $record[$col] && $record[$col] !== $data[$col]) {
                    delete_upload($record[$col]);
                }
            }
            $set = implode(', ', array_map(fn($c) => "`$c` = ?", $cols));
            q("UPDATE `$table` SET $set WHERE id = ?", array_merge(array_values($data), [$id]));
            flash('success', ucfirst($ent['singular']) . ' updated.');
        } else {
            $ph = implode(', ', array_fill(0, count($cols), '?'));
            q("INSERT INTO `$table` (`" . implode('`, `', $cols) . "`) VALUES ($ph)", array_values($data));
            $id = (int)db()->lastInsertId();
            flash('success', ucfirst($ent['singular']) . ' created.');
        }
        redirect(isset($_POST['save_close']) ? $self : $self . '&action=edit&id=' . $id);
    }
}

/* ---------------------------------------------------------------
 * Render: form
 * ------------------------------------------------------------- */
if ($action === 'new' || $action === 'edit') {
    $isEdit = $action === 'edit';
    if (!$record) {
        $record = [];
        foreach ($fields as $col => $f) {
            $record[$col] = !empty($f['default_user']) ? $user['name'] : ($f['default'] ?? ($f['type'] === 'datetime' ? date('Y-m-d H:i:s') : ''));
        }
    }
    admin_header(($isEdit ? 'Edit ' : 'New ') . $ent['singular'], $type);
    ?>
    <div class="page-actions">
      <a href="<?= $self ?>" class="btn btn-ghost btn-sm"><i class="ri-arrow-left-line"></i> All <?= e(strtolower($ent['label'])) ?></a>
      <?php if ($isEdit && !empty($ent['view']) && !empty($record['slug'])): ?>
        <a href="<?= url($ent['view'] . urlencode($record['slug'])) ?>" target="_blank" class="btn btn-ghost btn-sm"><i class="ri-eye-line"></i> View on site</a>
      <?php endif; ?>
    </div>
    <?php if ($errors): ?><div class="alert alert-error"><?= implode('<br>', array_map('e', $errors)) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="edit-form" data-dirty-check>
      <?= csrf_field() ?>
      <div class="form-main panel">
        <?php foreach ($fields as $col => $f): if (in_array($f['type'], ['checkbox', 'image'], true) || $col === 'sort_order' || $f['type'] === 'datetime') continue; ?>
          <?php render_field($col, $f, $record[$col] ?? ''); ?>
        <?php endforeach; ?>
      </div>
      <aside class="form-side">
        <div class="panel">
          <h3 class="panel-title">Publish</h3>
          <?php foreach ($fields as $col => $f): if ($f['type'] === 'checkbox' || $f['type'] === 'datetime' || $col === 'sort_order') render_field($col, $f, $record[$col] ?? ''); endforeach; ?>
          <div class="btn-stack">
            <button class="btn btn-primary btn-block" name="save"><i class="ri-save-3-line"></i> Save</button>
            <button class="btn btn-ghost btn-block" name="save_close" value="1">Save &amp; close</button>
          </div>
          <?php if ($isEdit): ?>
            <p class="mono tiny muted">id #<?= (int)$record['id'] ?> · created <?= e(fmt_date($record['created_at'] ?? null, 'M j, Y H:i')) ?></p>
          <?php endif; ?>
        </div>
        <?php foreach ($fields as $col => $f): if ($f['type'] !== 'image') continue; ?>
          <div class="panel"><?php render_field($col, $f, $record[$col] ?? ''); ?></div>
        <?php endforeach; ?>
      </aside>
    </form>
    <?php if ($isEdit): ?>
      <form method="post" class="danger-zone" onsubmit="return confirm('Delete this <?= e($ent['singular']) ?> permanently?')">
        <?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int)$record['id'] ?>">
        <button class="btn btn-danger btn-sm"><i class="ri-delete-bin-6-line"></i> Delete <?= e($ent['singular']) ?></button>
      </form>
    <?php endif;
    admin_footer();
    exit;
}

/* ---------------------------------------------------------------
 * Render: list
 * ------------------------------------------------------------- */
$search  = trim((string)($_GET['q'] ?? ''));
$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));
$where   = '1';
$params  = [];
if ($search !== '' && !empty($ent['search'])) {
    $where = '(' . implode(' OR ', array_map(fn($c) => "`$c` LIKE ?", $ent['search'])) . ')';
    $params = array_fill(0, count($ent['search']), "%$search%");
}
$total = (int)val("SELECT COUNT(*) FROM `$table` WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$items = rows("SELECT * FROM `$table` WHERE $where ORDER BY {$ent['order']} LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params);

admin_header($ent['label'], $type);
?>
<div class="page-actions">
  <form class="search-box" method="get">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <i class="ri-search-line"></i><input name="q" value="<?= e($search) ?>" placeholder="Search <?= e(strtolower($ent['label'])) ?>…">
  </form>
  <a href="<?= $self ?>&action=new" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> New <?= e($ent['singular']) ?></a>
</div>

<form method="post" class="panel table-panel" id="bulkForm">
  <?= csrf_field() ?>
  <div class="bulk-bar">
    <span class="mono tiny muted"><?= $total ?> item<?= $total === 1 ? '' : 's' ?></span>
    <div class="bulk-actions">
      <select name="op" aria-label="Bulk action">
        <option value="">Bulk action…</option>
        <option value="publish">Publish</option>
        <option value="unpublish">Unpublish</option>
        <option value="delete">Delete</option>
      </select>
      <button class="btn btn-ghost btn-sm" data-bulk-apply>Apply</button>
    </div>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead>
      <tr>
        <th class="w-check"><input type="checkbox" data-check-all aria-label="Select all"></th>
        <?php foreach ($ent['list'] as $col => $label): ?><th><?= e($label) ?></th><?php endforeach; ?>
        <th class="w-actions"></th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$items): ?>
      <tr><td colspan="<?= count($ent['list']) + 2 ?>" class="empty">
        <i class="ri-inbox-line"></i><p>No <?= e(strtolower($ent['label'])) ?> yet.</p>
        <a href="<?= $self ?>&action=new" class="btn btn-primary btn-sm">Create the first one</a>
      </td></tr>
    <?php endif; ?>
    <?php foreach ($items as $it): $edit = $self . '&action=edit&id=' . $it['id']; ?>
      <tr>
        <td><input type="checkbox" name="ids[]" value="<?= (int)$it['id'] ?>" aria-label="Select"></td>
        <?php foreach ($ent['list'] as $col => $label): $v = $it[$col]; $ft = $fields[$col]['type'] ?? 'text'; ?>
          <td class="<?= $ft === 'image' ? 'w-thumb' : '' ?>">
            <?php if ($col === 'status'): ?>
              <button type="button" class="pill <?= $v ? 'pill-on' : 'pill-off' ?>" data-toggle-id="<?= (int)$it['id'] ?>"><?= $v ? 'Published' : 'Draft' ?></button>
            <?php elseif ($ft === 'image'): ?>
              <?php if ($v): ?><img src="<?= upload_url($v) ?>" class="thumb" alt=""><?php else: ?><span class="thumb thumb-empty"><i class="ri-image-line"></i></span><?php endif; ?>
            <?php elseif ($ft === 'checkbox'): ?>
              <?= $v ? '<i class="ri-checkbox-circle-fill ok"></i>' : '<i class="ri-subtract-line muted"></i>' ?>
            <?php elseif ($ft === 'datetime'): ?>
              <span class="mono tiny"><?= e(fmt_date($v, 'M j, Y')) ?></span><?php if (strtotime((string)$v) > time()): ?> <span class="pill pill-warn">scheduled</span><?php endif; ?>
            <?php elseif ($col === array_key_first(array_diff_key($ent['list'], ['image' => 1, 'photo' => 1]))): ?>
              <a href="<?= $edit ?>" class="row-title"><?= e(excerpt((string)$v, 80)) ?></a>
            <?php elseif ($ft === 'select' && isset($fields[$col]['options'][$v])): ?>
              <?= e($fields[$col]['options'][$v]) ?>
            <?php else: ?>
              <?= e(excerpt((string)$v, 60)) ?>
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
        <td class="row-actions">
          <?php if (!empty($ent['view']) && !empty($it['slug'])): ?><a href="<?= url($ent['view'] . urlencode($it['slug'])) ?>" target="_blank" class="icon-btn" title="View"><i class="ri-eye-line"></i></a><?php endif; ?>
          <a href="<?= $edit ?>" class="icon-btn" title="Edit"><i class="ri-pencil-line"></i></a>
          <button type="button" class="icon-btn danger" title="Delete" data-delete-id="<?= (int)$it['id'] ?>"><i class="ri-delete-bin-6-line"></i></button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</form>

<?php if ($pages > 1): ?>
  <nav class="pager">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a href="<?= $self ?>&page=<?= $i ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>

<form method="post" id="rowOpForm" hidden><?= csrf_field() ?><input type="hidden" name="op"><input type="hidden" name="id"></form>
<?php
admin_footer();

/* ---------------------------------------------------------------
 * Field renderer
 * ------------------------------------------------------------- */
function render_field(string $col, array $f, $value): void
{
    $id = 'f_' . $col;
    $req = !empty($f['required']) ? 'required' : '';
    $label = e($f['label']) . (!empty($f['required']) ? ' <b class="req">*</b>' : '');
    $help = !empty($f['help']) ? '<small class="help">' . e($f['help']) . '</small>' : '';
    $half = !empty($f['half']) ? ' half' : '';

    switch ($f['type']) {
        case 'checkbox': ?>
            <label class="switch"><input type="checkbox" name="<?= $col ?>" value="1" <?= $value ? 'checked' : '' ?>><span class="track"></span><span><?= e($f['label']) ?></span></label>
            <?php break;

        case 'textarea':
        case 'lines': ?>
            <div class="fld<?= $half ?>"><label for="<?= $id ?>"><?= $label ?></label>
              <textarea id="<?= $id ?>" name="<?= $col ?>" rows="<?= (int)($f['rows'] ?? 5) ?>" <?= $req ?>><?= e($value) ?></textarea><?= $help ?></div>
            <?php break;

        case 'richtext': ?>
            <div class="fld"><label><?= $label ?></label>
              <div class="rte" data-rte><div class="rte-editor"><?= $value /* trusted admin HTML */ ?></div>
                <textarea name="<?= $col ?>" hidden><?= e($value) ?></textarea></div><?= $help ?></div>
            <?php break;

        case 'image': ?>
            <h3 class="panel-title"><?= e($f['label']) ?></h3>
            <label class="dropzone" data-dropzone>
              <input type="file" name="<?= $col ?>" accept="image/jpeg,image/png,image/webp,image/gif">
              <?php if ($value): ?><img src="<?= upload_url($value) ?>" alt="" class="dz-preview">
              <?php else: ?><img alt="" class="dz-preview" hidden><?php endif; ?>
              <span class="dz-hint" <?= $value ? 'hidden' : '' ?>><i class="ri-upload-cloud-2-line"></i>Drop image or click<br><small class="mono">JPG · PNG · WEBP · ≤ <?= (int)($GLOBALS['config']['max_upload_mb'] ?? 5) ?>MB</small></span>
            </label>
            <?php if ($value): ?><label class="check-inline"><input type="checkbox" name="remove_<?= $col ?>" value="1"> Remove image</label><?php endif; ?>
            <?php break;

        case 'select': ?>
            <div class="fld<?= $half ?>"><label for="<?= $id ?>"><?= $label ?></label>
              <select id="<?= $id ?>" name="<?= $col ?>">
                <?php foreach ($f['options'] as $k => $opt): ?><option value="<?= e($k) ?>" <?= (string)$k === (string)$value ? 'selected' : '' ?>><?= e($opt) ?></option><?php endforeach; ?>
              </select><?= $help ?></div>
            <?php break;

        case 'icon': ?>
            <div class="fld"><label><?= $label ?></label>
              <div class="icon-picker">
                <?php foreach (icon_choices() as $ic): ?>
                  <label title="<?= e($ic) ?>"><input type="radio" name="<?= $col ?>" value="<?= e($ic) ?>" <?= $ic === $value ? 'checked' : '' ?>><i class="<?= e($ic) ?>"></i></label>
                <?php endforeach; ?>
                <?php if ($value && !in_array($value, icon_choices(), true)): ?>
                  <label><input type="radio" name="<?= $col ?>" value="<?= e($value) ?>" checked><i class="<?= e($value) ?>"></i></label>
                <?php endif; ?>
              </div>
              <small class="help">More icons at remixicon.com — type a class name below to use any icon.</small>
              <input type="text" class="mt-8" placeholder="custom: ri-…-line" data-icon-custom="<?= $col ?>"></div>
            <?php break;

        case 'datetime': ?>
            <div class="fld"><label for="<?= $id ?>"><?= $label ?></label>
              <input type="datetime-local" id="<?= $id ?>" name="<?= $col ?>" value="<?= e(fmt_date((string)$value, 'Y-m-d\TH:i')) ?>"><?= $help ?></div>
            <?php break;

        case 'number': ?>
            <div class="fld<?= $half ?>"><label for="<?= $id ?>"><?= $label ?></label>
              <input type="number" id="<?= $id ?>" name="<?= $col ?>" value="<?= e($value) ?>"><?= $help ?></div>
            <?php break;

        case 'slug': ?>
            <div class="fld"><label for="<?= $id ?>"><?= $label ?></label>
              <div class="slug-input"><span class="mono">/</span><input id="<?= $id ?>" name="<?= $col ?>" value="<?= e($value) ?>" data-slug-from="f_<?= e($f['from']) ?>" placeholder="auto-generated"></div>
              <small class="help">Leave blank to generate from the title.</small></div>
            <?php break;

        default: ?>
            <div class="fld<?= $half ?>"><label for="<?= $id ?>"><?= $label ?></label>
              <input type="text" <?= $f['type'] === 'url' ? 'inputmode="url"' : '' ?> id="<?= $id ?>" name="<?= $col ?>" value="<?= e($value) ?>" <?= $req ?> <?= $f['type'] === 'url' ? 'placeholder="https://"' : '' ?>><?= $help ?></div>
            <?php
    }
}
