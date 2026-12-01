<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$p = row('SELECT * FROM pages WHERE slug = ? AND status = 1', [(string)($_GET['slug'] ?? '')]);
if (!$p) not_found('Page');

$pageTitle = $p['title'];
$pageDesc  = $p['meta_description'] ?: excerpt($p['body']);
require __DIR__ . '/includes/header.php';
page_hero('// ' . $p['slug'], $p['title'], '', [$p['slug'] => null]);
?>
<section class="section pt-0">
  <div class="container narrow"><article class="prose"><?= $p['body'] ?></article></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
