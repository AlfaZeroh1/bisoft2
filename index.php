<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$services = rows('SELECT * FROM services WHERE status = 1 ORDER BY is_featured DESC, sort_order, id LIMIT 6');
$projects = rows('SELECT * FROM projects WHERE status = 1 ORDER BY is_featured DESC, sort_order, id LIMIT 3');
$posts    = rows('SELECT * FROM posts WHERE status = 1 AND published_at <= NOW() ORDER BY published_at DESC LIMIT 3');
$stats    = rows('SELECT * FROM stats WHERE status = 1 ORDER BY sort_order, id LIMIT 4');
$tech     = csv_list(setting('tech_stack'));
$rotating = csv_list(setting('hero_rotating'));

$bodyClass = 'home';
require __DIR__ . '/includes/header.php';
?>

<!-- ============ HERO ============ -->
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow hero-in"><?= e(setting('hero_eyebrow')) ?></span>
      <h1 class="display hero-in"><?= emph(setting('hero_title')) ?></h1>
      <?php if ($rotating): ?>
        <p class="hero-rotate hero-in">Specialists in
          <span class="rot" data-words="<?= e(json_encode($rotating)) ?>"><?= e($rotating[0]) ?></span>
        </p>
      <?php endif; ?>
      <p class="lead hero-in"><?= e(setting('hero_subtitle')) ?></p>
      <div class="btn-row hero-in">
        <a href="<?= url('contact.php') ?>" class="btn btn-primary btn-lg">Start a project <i class="ri-arrow-right-line"></i></a>
        <a href="<?= url('projects.php') ?>" class="btn btn-ghost btn-lg">View our work</a>
      </div>
      <div class="hero-meta hero-in">
        <span><i class="ri-map-pin-line"></i> <?= e(setting('offices')) ?></span>
        <span><i class="ri-time-line"></i> Replies within 24 hours</span>
      </div>
    </div>

    <div class="hero-visual hero-in" aria-hidden="true">
      <div class="orbit">
        <span class="ring r1"></span>
        <span class="ring r2"><i></i></span>
        <span class="ring r3"><i></i><i></i></span>
        <div class="orbit-core"><img src="<?= asset('img/logo-mark.svg') ?>" alt=""></div>
      </div>
      <div class="glass g1">
        <small>Revenue forecast</small>
        <strong>+38.4%</strong>
        <svg viewBox="0 0 120 36" class="spark"><path d="M0 30 C15 28 22 31 34 24 S52 22 62 17 S84 15 94 9 S110 6 120 3"/></svg>
      </div>
      <div class="glass g2">
        <small>Systems delivered</small>
        <strong>150<em>+</em></strong>
        <span class="g2-sub">across Kenya &amp; the US</span>
      </div>
    </div>
  </div>
</section>

<!-- ============ TECH MARQUEE ============ -->
<?php if ($tech): ?>
<section class="marquee" id="stack" aria-label="Technologies we use">
  <div class="marquee-track">
    <?php for ($i = 0; $i < 2; $i++): foreach ($tech as $t): ?>
      <span <?= $i ? 'aria-hidden="true"' : '' ?>><?= e($t) ?></span>
    <?php endforeach; endfor; ?>
  </div>
</section>
<?php endif; ?>

<!-- ============ STATS ============ -->
<?php if ($stats): ?>
<section class="section stats-section">
  <div class="container stats-grid">
    <?php foreach ($stats as $s): ?>
      <div class="stat reveal">
        <strong><span data-count="<?= (int)$s['value'] ?>">0</span><em><?= e($s['suffix']) ?></em></strong>
        <span class="mono"><?= e($s['label']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- ============ SERVICES ============ -->
<section class="section">
  <div class="container">
    <div class="split-head">
      <?php section_head('What we do', 'One partner for the whole stack.', 'Product engineering, data science and infrastructure under one roof — so nothing gets lost between vendors.'); ?>
      <a href="<?= url('services.php') ?>" class="btn btn-ghost reveal">All services <i class="ri-arrow-right-line"></i></a>
    </div>
    <div class="bento">
      <?php foreach ($services as $i => $s) service_card($s, $i + 1); ?>
    </div>
  </div>
</section>

<!-- ============ DATA SHOWCASE ============ -->
<section class="section data-section">
  <div class="container data-grid">
    <div>
      <?php section_head('Data intelligence', 'From raw rows to real-time decisions.', 'We connect your scattered sources, model them properly and surface the numbers that matter — live, on any screen.'); ?>
      <ol class="pipeline mono reveal">
        <li><span>01</span> Ingest <em>ERP · POS · Excel · APIs</em></li>
        <li><span>02</span> Clean &amp; model <em>Python · SQL · dbt</em></li>
        <li><span>03</span> Predict <em>forecasting · ML</em></li>
        <li><span>04</span> Visualise <em>dashboards · alerts</em></li>
      </ol>
    </div>
    <div class="dash card reveal" aria-hidden="true">
      <div class="dash-head">
        <span>Sales overview</span>
        <span class="live"><i></i>Live</span>
      </div>
      <div class="dash-kpis">
        <div><small class="mono">Orders</small><strong data-count="12840">0</strong></div>
        <div><small class="mono">Conversion</small><strong>4.7%</strong></div>
        <div><small class="mono">Churn risk</small><strong class="warn">-12%</strong></div>
      </div>
      <svg class="dash-chart" viewBox="0 0 400 160" preserveAspectRatio="none">
        <defs>
          <linearGradient id="areaG" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#d4af37" stop-opacity=".32"/>
            <stop offset="1" stop-color="#d4af37" stop-opacity="0"/>
          </linearGradient>
        </defs>
        <g class="grid-lines"><path d="M0 40H400M0 80H400M0 120H400"/></g>
        <path class="area" d="M0 130 C40 120 60 100 100 104 S160 70 200 76 S260 40 300 50 S360 20 400 18 V160 H0Z" fill="url(#areaG)"/>
        <path class="line" d="M0 130 C40 120 60 100 100 104 S160 70 200 76 S260 40 300 50 S360 20 400 18"/>
        <path class="line2" d="M0 140 C50 136 90 128 130 124 S210 110 250 100 S330 90 400 70"/>
      </svg>
      <div class="dash-bars">
        <?php foreach ([.45, .7, .55, .9, .62, .8, 1, .74, .58, .86, .66, .95] as $v): ?><i style="--v: <?= $v ?>"></i><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============ PROCESS ============ -->
<section class="section">
  <div class="container">
    <?php section_head('Our process', 'How we ship.', 'A transparent, four-stage process with working software at every checkpoint.', 'center'); ?>
    <div class="process">
      <?php
      $steps = [
          ['ri-search-eye-line', 'Discover', 'Workshops, audits and data exploration to define the real problem and success metrics.'],
          ['ri-git-branch-line', 'Architect', 'System design, UX prototypes and a fixed, phased roadmap you sign off.'],
          ['ri-terminal-box-line', 'Build', 'Weekly sprints, live staging links and automated tests on every commit.'],
          ['ri-rocket-2-line', 'Launch & scale', 'Deployment, training, monitoring and continuous improvement.'],
      ];
      foreach ($steps as $i => [$icon, $title, $text]): ?>
        <div class="step card reveal">
          <span class="mono step-n">0<?= $i + 1 ?></span>
          <i class="<?= $icon ?>"></i>
          <h3><?= $title ?></h3>
          <p><?= $text ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ WORK ============ -->
<?php if ($projects): ?>
<section class="section">
  <div class="container">
    <div class="split-head">
      <?php section_head('Selected work', 'Systems in production.', 'A few of the platforms we have designed, built and still support.'); ?>
      <a href="<?= url('projects.php') ?>" class="btn btn-ghost reveal">All projects <i class="ri-arrow-right-line"></i></a>
    </div>
    <div class="project-grid">
      <?php foreach ($projects as $p) project_card($p); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php testimonials_block(); ?>

<!-- ============ PRICING ============ -->
<section class="section">
  <div class="container">
    <?php section_head('Pricing', 'Transparent starting points.', 'Every project gets a detailed, fixed quote after a free consultation.', 'center'); ?>
    <?php pricing_cards(); ?>
  </div>
</section>

<!-- ============ INSIGHTS ============ -->
<?php if ($posts): ?>
<section class="section">
  <div class="container">
    <div class="split-head">
      <?php section_head('Insights', 'Notes from the build log.'); ?>
      <a href="<?= url('blog.php') ?>" class="btn btn-ghost reveal">All articles <i class="ri-arrow-right-line"></i></a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $p) post_card($p); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php faq_block(); ?>
<?php cta_block(); ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
