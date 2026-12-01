<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$p = row('SELECT * FROM projects WHERE slug = ? AND status = 1', [(string)($_GET['slug'] ?? '')]);
if (!$p) not_found('Project');
$more = rows('SELECT * FROM projects WHERE status = 1 AND id <> ? ORDER BY is_featured DESC, sort_order LIMIT 3', [$p['id']]);

$pageTitle = $p['title'];
$pageDesc  = $p['excerpt'];
require __DIR__ . '/includes/header.php';
page_hero('Case study' . ($p['category'] ? ' · ' . $p['category'] : ''), $p['title'], (string)$p['excerpt'], ['work' => url('projects.php'), $p['slug'] => null]);
?>
<section class="section pt-0">
  <div class="container detail-grid">
    <article class="prose reveal">
      <?php if ($p['image']): ?><img class="detail-img" src="<?= upload_url($p['image']) ?>" alt="<?= e($p['title']) ?>"><?php endif; ?>
      <?= $p['body'] ?>
    </article>
    <aside class="sticky-aside">
      <div class="card spot spec reveal">
        <h3 class="mono">project.json</h3>
        <dl>
          <?php if ($p['client']): ?><dt>client</dt><dd><?= e($p['client']) ?></dd><?php endif; ?>
          <?php if ($p['category']): ?><dt>category</dt><dd><?= e($p['category']) ?></dd><?php endif; ?>
          <dt>year</dt><dd><?= fmt_date($p['created_at'], 'Y') ?></dd>
        </dl>
        <?php if ($stack = csv_list($p['tech_stack'])): ?>
          <div class="chips"><?php foreach ($stack as $t): ?><span class="chip"><?= e($t) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
        <?php if ($p['url']): ?><a href="<?= e($p['url']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-block">Visit live <i class="ri-external-link-line"></i></a><?php endif; ?>
        <a href="<?= url('contact.php') ?>" class="btn btn-primary btn-block">Build something similar</a>
      </div>
    </aside>
  </div>
</section>
<?php if ($more): ?>
<section class="section">
  <div class="container">
    <?php section_head('More work', 'Keep exploring'); ?>
    <div class="project-grid"><?php foreach ($more as $m) project_card($m); ?></div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
