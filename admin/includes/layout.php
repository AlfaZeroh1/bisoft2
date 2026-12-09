<?php
/**
 * Admin chrome: sidebar, top bar, footer.
 */

function admin_header(string $title, string $active = '', array $css = []): void
{
    $u = current_user();
    $unread = (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0');
    $groups = [
        'Overview' => [
            'dashboard' => ['Dashboard', 'ri-dashboard-3-line', url('admin/')],
            'messages'  => ['Inbox', 'ri-inbox-2-line', url('admin/messages.php'), $unread],
        ],
        'Content' => [],
        'Finance' => [
            'invoices' => ['Invoices', 'ri-file-list-3-line', url('admin/invoices.php')],
        ],
        'Audience' => [
            'subscribers' => ['Subscribers', 'ri-mail-star-line', url('admin/subscribers.php')],
        ],
        'System' => [
            'settings' => ['Site settings', 'ri-settings-4-line', url('admin/settings.php')],
            'users'    => ['Users', 'ri-shield-user-line', url('admin/users.php')],
        ],
    ];
    foreach (entities() as $key => $ent) {
        $groups['Content'][$key] = [$ent['label'], $ent['icon'], url('admin/manage.php?type=' . $key)];
    }
    if (($u['role'] ?? '') !== 'admin') unset($groups['System'], $groups['Finance']);
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · <?= e(setting('site_name', 'Bisoft')) ?> CMS</title>
  <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= url('admin/assets/admin.css') ?>?v=<?= @filemtime(ROOT . '/admin/assets/admin.css') ?>">
  <?php foreach ($css as $href): ?><link rel="stylesheet" href="<?= e($href) ?>"><?php endforeach; ?>
</head>
<body class="admin">
<aside class="sidebar" id="sidebar">
  <a href="<?= url('admin/') ?>" class="side-brand">
    <img src="<?= asset('img/logo.svg') ?>" alt="Bisoft">
    <span class="mono">cms</span>
  </a>
  <nav>
    <?php foreach ($groups as $g => $links): if (!$links) continue; ?>
      <div class="side-group mono"><?= e($g) ?></div>
      <?php foreach ($links as $key => $l): ?>
        <a href="<?= $l[2] ?>" class="<?= $active === $key ? 'active' : '' ?>">
          <i class="<?= $l[1] ?>"></i><span><?= e($l[0]) ?></span>
          <?php if (!empty($l[3])): ?><em class="count"><?= (int)$l[3] ?></em><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= url() ?>" target="_blank"><i class="ri-external-link-line"></i><span>View website</span></a>
  </div>
</aside>
<div class="side-backdrop" id="sideBackdrop"></div>

<div class="shell">
  <header class="topbar">
    <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu"><i class="ri-menu-2-line"></i></button>
    <h1><?= e($title) ?></h1>
    <div class="top-actions">
      <div class="user-menu">
        <button class="user-btn" id="userBtn">
          <span class="av"><?= e(initials($u['name'] ?? '?')) ?></span>
          <span class="who"><strong><?= e($u['name'] ?? '') ?></strong><small class="mono"><?= e($u['role'] ?? '') ?></small></span>
          <i class="ri-arrow-down-s-line"></i>
        </button>
        <div class="dropdown" id="userDrop">
          <a href="<?= url('admin/profile.php') ?>"><i class="ri-user-settings-line"></i> My profile</a>
          <a href="<?= url('admin/logout.php') ?>"><i class="ri-logout-box-r-line"></i> Sign out</a>
        </div>
      </div>
    </div>
  </header>
  <main class="content">
    <?php foreach (flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>" data-autohide><?= e($f['msg']) ?></div>
    <?php endforeach;
}

function admin_footer(array $scripts = []): void
{ ?>
  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script src="<?= url('admin/assets/admin.js') ?>?v=<?= @filemtime(ROOT . '/admin/assets/admin.js') ?>"></script>
<?php foreach ($scripts as $src): ?><script src="<?= e($src) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php }

/** URL of a file in admin/assets with a cache-busting version. */
function admin_asset(string $file): string
{
    return url('admin/assets/' . $file) . '?v=' . @filemtime(ROOT . '/admin/assets/' . $file);
}
