<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$projects   = rows('SELECT * FROM projects WHERE status = 1 ORDER BY sort_order, id');
$categories = array_values(array_unique(array_filter(array_column($projects, 'category'))));

$pageTitle = 'Our Work';
require __DIR__ . '/includes/header.php';
page_hero('// portfolio', 'Systems we have shipped.', 'Platforms, pipelines and products running in production for our clients.', ['work' => null]);
?>
<section class="section pt-0">
  <div class="container">
    <?php if (count($categories) > 1): ?>
      <div class="filters mono reveal" data-filter-group>
        <button class="active" data-filter="*">all</button>
        <?php foreach ($categories as $c): ?><button data-filter="<?= e(slugify($c)) ?>"><?= e(strtolower($c)) ?></button><?php endforeach; ?>
      </div>
    <?php endif; ?>
    <div class="project-grid" data-filter-items>
      <?php foreach ($projects as $p): ?>
        <div class="filter-item" data-cat="<?= e(slugify((string)$p['category'])) ?>"><?php project_card($p); ?></div>
      <?php endforeach; ?>
    </div>
    <?php if (!$projects): ?><p class="muted center">Projects coming soon.</p><?php endif; ?>
  </div>
</section>
<?php cta_block(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
