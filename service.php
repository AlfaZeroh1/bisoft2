<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$s = row('SELECT * FROM services WHERE slug = ? AND status = 1', [(string)($_GET['slug'] ?? '')]);
if (!$s) not_found('Service');
$others = rows('SELECT * FROM services WHERE status = 1 AND id <> ? ORDER BY sort_order, id LIMIT 3', [$s['id']]);

$pageTitle = $s['title'];
$pageDesc  = $s['excerpt'];
require __DIR__ . '/includes/header.php';
page_hero('// service', $s['title'], (string)$s['excerpt'], ['services' => url('services.php'), $s['slug'] => null]);
?>
<section class="section pt-0">
  <div class="container detail-grid">
    <article class="prose reveal">
      <?php if ($s['image']): ?><img class="detail-img" src="<?= upload_url($s['image']) ?>" alt="<?= e($s['title']) ?>"><?php endif; ?>
      <?= $s['body'] ?>
    </article>
    <aside class="sticky-aside">
      <div class="card spot reveal">
        <span class="icon-box lg"><i class="<?= e($s['icon']) ?>"></i></span>
        <h3>What's included</h3>
        <ul class="ticks"><?php foreach (lines($s['features']) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
        <a href="<?= url('contact.php?service=' . urlencode($s['title'])) ?>" class="btn btn-primary btn-block">Request a quote <i class="ri-arrow-right-up-line"></i></a>
      </div>
    </aside>
  </div>
</section>
<?php if ($others): ?>
<section class="section">
  <div class="container">
    <?php section_head('// related', 'Other capabilities'); ?>
    <div class="bento three"><?php foreach ($others as $i => $o) service_card($o, $i + 1); ?></div>
  </div>
</section>
<?php endif; ?>
<?php cta_block(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
