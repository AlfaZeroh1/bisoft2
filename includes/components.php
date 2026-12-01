<?php
/**
 * Reusable front-end blocks shared across pages.
 */

function page_hero(string $eyebrow, string $title, string $sub = '', array $crumbs = []): void
{ ?>
  <section class="page-hero">
    <div class="container">
      <nav class="crumbs mono" aria-label="Breadcrumb">
        <a href="<?= url() ?>">~</a>
        <?php foreach ($crumbs as $label => $href): ?>
          <span>/</span><?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><span class="here"><?= e($label) ?></span><?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <span class="eyebrow reveal"><?= e($eyebrow) ?></span>
      <h1 class="display reveal"><?= e($title) ?></h1>
      <?php if ($sub): ?><p class="lead reveal"><?= e($sub) ?></p><?php endif; ?>
    </div>
  </section>
<?php }

function section_head(string $eyebrow, string $title, string $sub = '', string $align = 'left'): void
{ ?>
  <div class="section-head <?= $align === 'center' ? 'center' : '' ?>">
    <span class="eyebrow reveal"><?= e($eyebrow) ?></span>
    <h2 class="h2 reveal"><?= e($title) ?></h2>
    <?php if ($sub): ?><p class="lead reveal"><?= e($sub) ?></p><?php endif; ?>
  </div>
<?php }

function service_card(array $s, int $i): void
{ ?>
  <a href="<?= url('service.php?slug=' . urlencode($s['slug'])) ?>" class="card spot service-card reveal">
    <div class="card-top">
      <span class="icon-box"><i class="<?= e($s['icon']) ?>"></i></span>
      <span class="mono idx"><?= sprintf('%02d', $i) ?></span>
    </div>
    <h3><?= e($s['title']) ?></h3>
    <p><?= e($s['excerpt']) ?></p>
    <?php if ($feats = array_slice(lines($s['features']), 0, 3)): ?>
      <ul class="ticks">
        <?php foreach ($feats as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <span class="card-link mono">explore <i class="ri-arrow-right-line"></i></span>
  </a>
<?php }

function project_card(array $p): void
{
    $hue = abs(crc32($p['slug'])) % 360;
    ?>
  <a href="<?= url('project.php?slug=' . urlencode($p['slug'])) ?>" class="card spot project-card reveal">
    <div class="project-media" style="--h: <?= $hue ?>">
      <?php if ($p['image']): ?>
        <img src="<?= upload_url($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
      <?php else: ?>
        <div class="gen-art" aria-hidden="true">
          <span class="mono"><?= e(strtoupper($p['category'] ?: 'Project')) ?></span>
          <svg viewBox="0 0 400 200" preserveAspectRatio="none">
            <?php for ($k = 0; $k < 5; $k++):
                $y = 40 + $k * 30; $amp = 10 + (($hue + $k * 37) % 40); ?>
              <path d="M0 <?= $y ?> C 100 <?= $y - $amp ?>, 200 <?= $y + $amp ?>, 400 <?= $y - $amp / 2 ?>" />
            <?php endfor; ?>
          </svg>
        </div>
      <?php endif; ?>
    </div>
    <div class="project-body">
      <div class="meta mono"><span><?= e($p['category']) ?></span><?php if ($p['client']): ?><span>· <?= e($p['client']) ?></span><?php endif; ?></div>
      <h3><?= e($p['title']) ?></h3>
      <p><?= e($p['excerpt']) ?></p>
      <div class="chips">
        <?php foreach (array_slice(csv_list($p['tech_stack']), 0, 4) as $t): ?><span class="chip"><?= e($t) ?></span><?php endforeach; ?>
      </div>
    </div>
  </a>
<?php }

function post_card(array $p): void
{ ?>
  <a href="<?= url('post.php?slug=' . urlencode($p['slug'])) ?>" class="card spot post-card reveal">
    <?php if ($p['image']): ?>
      <div class="post-media"><img src="<?= upload_url($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy"></div>
    <?php endif; ?>
    <div class="meta mono">
      <span class="tag"><?= e($p['category'] ?: 'Insight') ?></span>
      <span><?= fmt_date($p['published_at']) ?></span>
      <span><?= reading_time($p['body']) ?> min read</span>
    </div>
    <h3><?= e($p['title']) ?></h3>
    <p><?= e($p['excerpt'] ?: excerpt($p['body'])) ?></p>
    <span class="card-link mono">read <i class="ri-arrow-right-line"></i></span>
  </a>
<?php }

function pricing_cards(): void
{
    $plans = rows('SELECT * FROM pricing WHERE status = 1 ORDER BY sort_order, id');
    if (!$plans) return; ?>
  <div class="pricing-grid">
    <?php foreach ($plans as $p): ?>
      <div class="card price-card reveal <?= $p['is_popular'] ? 'popular' : '' ?>">
        <?php if ($p['is_popular']): ?><span class="badge mono">most chosen</span><?php endif; ?>
        <h3><?= e($p['name']) ?></h3>
        <p class="muted"><?= e($p['description']) ?></p>
        <div class="price"><small class="mono"><?= e($p['period']) ?></small><strong><?= e($p['price']) ?></strong></div>
        <ul class="ticks">
          <?php foreach (lines($p['features']) as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
        </ul>
        <a href="<?= url('contact.php?plan=' . urlencode($p['name'])) ?>" class="btn <?= $p['is_popular'] ? 'btn-primary' : 'btn-ghost' ?> btn-block"><?= e($p['cta_label'] ?: 'Get started') ?></a>
      </div>
    <?php endforeach; ?>
  </div>
<?php }

function testimonials_block(): void
{
    $items = rows('SELECT * FROM testimonials WHERE status = 1 ORDER BY sort_order, id');
    if (!$items) return; ?>
  <section class="section testimonials">
    <div class="container">
      <?php section_head('// client signal', 'What our clients say', 'Real teams, real systems in production.', 'center'); ?>
    </div>
    <div class="t-marquee" data-marquee>
      <div class="t-track">
        <?php for ($loop = 0; $loop < 2; $loop++): foreach ($items as $t): ?>
          <figure class="card t-card" <?= $loop ? 'aria-hidden="true"' : '' ?>>
            <div class="stars"><?= str_repeat('<i class="ri-star-fill"></i>', max(1, min(5, (int)$t['rating']))) ?></div>
            <blockquote>“<?= e($t['quote']) ?>”</blockquote>
            <figcaption>
              <?php if ($t['photo']): ?><img src="<?= upload_url($t['photo']) ?>" alt="" class="avatar"><?php else: ?><span class="avatar"><?= e(initials($t['name'])) ?></span><?php endif; ?>
              <span><strong><?= e($t['name']) ?></strong><small class="mono"><?= e(trim($t['role'] . ', ' . $t['company'], ', ')) ?></small></span>
            </figcaption>
          </figure>
        <?php endforeach; endfor; ?>
      </div>
    </div>
  </section>
<?php }

function faq_block(): void
{
    $faqs = rows('SELECT * FROM faqs WHERE status = 1 ORDER BY sort_order, id');
    if (!$faqs) return; ?>
  <section class="section">
    <div class="container faq-wrap">
      <?php section_head('// faq', 'Questions, answered.', 'Can’t find what you need? Message us — a human replies within 24 hours.'); ?>
      <div class="faq-list">
        <?php foreach ($faqs as $i => $f): ?>
          <details class="faq reveal" <?= $i === 0 ? 'open' : '' ?>>
            <summary><span class="mono"><?= sprintf('%02d', $i + 1) ?></span><?= e($f['question']) ?><i class="ri-add-line"></i></summary>
            <div class="faq-a"><?= nl2br(e($f['answer'])) ?></div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php }

function cta_block(): void
{ ?>
  <section class="section">
    <div class="container">
      <div class="cta-panel reveal">
        <div class="cta-lines" aria-hidden="true"></div>
        <span class="eyebrow">// ready when you are</span>
        <h2 class="h2"><?= e(setting('cta_title')) ?></h2>
        <p class="lead"><?= e(setting('cta_body')) ?></p>
        <div class="btn-row">
          <a href="<?= url('contact.php') ?>" class="btn btn-primary">Book a free consultation <i class="ri-arrow-right-up-line"></i></a>
          <a href="tel:<?= e(preg_replace('/\s+/', '', setting('phone'))) ?>" class="btn btn-ghost"><i class="ri-phone-line"></i> <?= e(setting('phone')) ?></a>
        </div>
      </div>
    </div>
  </section>
<?php }

function not_found(string $what = 'Page'): void
{
    http_response_code(404);
    $pageTitle = '404';
    require ROOT . '/includes/header.php'; ?>
  <section class="page-hero center">
    <div class="container">
      <span class="eyebrow">error 404</span>
      <h1 class="display glitch" data-text="404">404</h1>
      <p class="lead"><?= e($what) ?> not found. The packet was lost somewhere in transit.</p>
      <a href="<?= url() ?>" class="btn btn-primary">Return home</a>
    </div>
  </section>
  <?php require ROOT . '/includes/footer.php';
    exit;
}
