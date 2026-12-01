<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$p = row('SELECT * FROM posts WHERE slug = ? AND status = 1 AND published_at <= NOW()', [(string)($_GET['slug'] ?? '')]);
if (!$p) not_found('Article');
$related = rows('SELECT * FROM posts WHERE status = 1 AND published_at <= NOW() AND id <> ? ORDER BY (category = ?) DESC, published_at DESC LIMIT 3', [$p['id'], $p['category']]);

$pageTitle = $p['title'];
$pageDesc  = $p['excerpt'] ?: excerpt($p['body']);
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero post-hero">
  <div class="container narrow">
    <nav class="crumbs mono"><a href="<?= url() ?>">~</a><span>/</span><a href="<?= url('blog.php') ?>">insights</a><span>/</span><span class="here"><?= e($p['slug']) ?></span></nav>
    <div class="meta mono reveal">
      <span class="tag"><?= e($p['category'] ?: 'Insight') ?></span>
      <span><?= fmt_date($p['published_at']) ?></span>
      <span><?= reading_time($p['body']) ?> min read</span>
      <?php if ($p['author']): ?><span>by <?= e($p['author']) ?></span><?php endif; ?>
    </div>
    <h1 class="display reveal"><?= e($p['title']) ?></h1>
    <?php if ($p['excerpt']): ?><p class="lead reveal"><?= e($p['excerpt']) ?></p><?php endif; ?>
  </div>
</section>
<section class="section pt-0">
  <div class="container narrow">
    <?php if ($p['image']): ?><img class="detail-img reveal" src="<?= upload_url($p['image']) ?>" alt="<?= e($p['title']) ?>"><?php endif; ?>
    <article class="prose reveal"><?= $p['body'] ?></article>
    <div class="share mono">
      <span>share:</span>
      <?php $u = urlencode((isset($_SERVER['HTTP_HOST']) ? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '') . ($_SERVER['REQUEST_URI'] ?? '')); $t = urlencode($p['title']); ?>
      <a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $u ?>"><i class="ri-linkedin-fill"></i></a>
      <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url=<?= $u ?>&text=<?= $t ?>"><i class="ri-twitter-x-line"></i></a>
      <a target="_blank" rel="noopener" href="https://wa.me/?text=<?= $t ?>%20<?= $u ?>"><i class="ri-whatsapp-line"></i></a>
    </div>
  </div>
</section>
<?php if ($related): ?>
<section class="section">
  <div class="container">
    <?php section_head('// keep reading', 'Related insights'); ?>
    <div class="post-grid"><?php foreach ($related as $r) post_card($r); ?></div>
  </div>
</section>
<?php endif; ?>
<?php cta_block(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
