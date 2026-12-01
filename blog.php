<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$perPage = 9;
$page    = max(1, (int)($_GET['page'] ?? 1));
$cat     = trim((string)($_GET['cat'] ?? ''));
$search  = trim((string)($_GET['q'] ?? ''));

$where  = 'status = 1 AND published_at <= NOW()';
$params = [];
if ($cat !== '')    { $where .= ' AND category = ?'; $params[] = $cat; }
if ($search !== '') { $where .= ' AND (title LIKE ? OR excerpt LIKE ? OR body LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%"); }

$total = (int)val("SELECT COUNT(*) FROM posts WHERE $where", $params);
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;
$posts = rows("SELECT * FROM posts WHERE $where ORDER BY published_at DESC LIMIT $perPage OFFSET $offset", $params);
$cats  = rows("SELECT category, COUNT(*) n FROM posts WHERE status = 1 AND published_at <= NOW() AND category IS NOT NULL AND category <> '' GROUP BY category ORDER BY category");

$pageTitle = 'Insights';
require __DIR__ . '/includes/header.php';
page_hero('// insights', 'Notes from the build log.', 'Engineering, data and security thinking from the Bisoft team.', ['insights' => null]);
?>
<section class="section pt-0">
  <div class="container">
    <div class="blog-tools reveal">
      <div class="filters mono">
        <a href="<?= url('blog.php') ?>" class="<?= $cat === '' ? 'active' : '' ?>">all</a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= url('blog.php?cat=' . urlencode($c['category'])) ?>" class="<?= $cat === $c['category'] ? 'active' : '' ?>"><?= e(strtolower($c['category'])) ?> <sup><?= (int)$c['n'] ?></sup></a>
        <?php endforeach; ?>
      </div>
      <form class="search" action="<?= url('blog.php') ?>">
        <i class="ri-search-line"></i><input name="q" value="<?= e($search) ?>" placeholder="grep articles…" aria-label="Search articles">
      </form>
    </div>
    <?php if ($posts): ?>
      <div class="post-grid"><?php foreach ($posts as $p) post_card($p); ?></div>
    <?php else: ?>
      <p class="muted center">No articles found.</p>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
      <nav class="pager mono" aria-label="Pagination">
        <?php for ($i = 1; $i <= $pages; $i++):
          $qs = http_build_query(array_filter(['cat' => $cat, 'q' => $search, 'page' => $i > 1 ? $i : null])); ?>
          <a href="<?= url('blog.php' . ($qs ? '?' . $qs : '')) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
