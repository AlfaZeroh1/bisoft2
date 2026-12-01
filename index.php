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
  <canvas id="netCanvas" class="hero-canvas" aria-hidden="true"></canvas>
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow hero-in"><i class="dot"></i><?= e(setting('hero_eyebrow')) ?></span>
      <h1 class="display hero-in"><?= e(setting('hero_title')) ?></h1>
      <?php if ($rotating): ?>
        <p class="hero-type mono hero-in">
          <span class="prompt">$ build --target</span>
          <span class="type" data-words="<?= e(json_encode($rotating)) ?>"><?= e($rotating[0]) ?></span><span class="caret"></span>
        </p>
      <?php endif; ?>
      <p class="lead hero-in"><?= e(setting('hero_subtitle')) ?></p>
      <div class="btn-row hero-in">
        <a href="<?= url('contact.php') ?>" class="btn btn-primary btn-lg magnetic">Start a project <i class="ri-arrow-right-up-line"></i></a>
        <a href="<?= url('projects.php') ?>" class="btn btn-ghost btn-lg">See our work</a>
      </div>
      <div class="hero-meta mono hero-in">
        <span><i class="ri-map-pin-2-line"></i> <?= e(setting('offices')) ?></span>
        <span><i class="ri-time-line"></i> Replies &lt; 24h</span>
      </div>
    </div>

    <div class="hero-visual hero-in" aria-hidden="true">
      <div class="term card">
        <div class="term-bar">
          <span></span><span></span><span></span>
          <em class="mono">bisoft@core:~/pipeline</em>
        </div>
        <pre class="term-body mono" id="termBody"></pre>
      </div>
      <div class="float-card card kpi-card">
        <small class="mono">REVENUE FORECAST</small>
        <strong>+38.4%</strong>
        <svg viewBox="0 0 120 40" class="spark"><path d="M0 34 L15 30 L30 32 L45 22 L60 25 L75 15 L90 18 L105 8 L120 4"/></svg>
      </div>
      <div class="float-card card sys-card">
        <small class="mono">DEPLOY</small>
        <span class="ok"><i class="ri-checkbox-circle-fill"></i> build #2481 passed</span>
        <div class="bars"><i style="--v:.6"></i><i style="--v:.9"></i><i style="--v:.4"></i><i style="--v:.75"></i><i style="--v:1"></i><i style="--v:.55"></i></div>
      </div>
    </div>
  </div>
  <a href="#stack" class="scroll-hint mono" aria-label="Scroll down"><span></span>scroll</a>
</section>

<!-- ============ TECH MARQUEE ============ -->
<?php if ($tech): ?>
<section class="marquee" id="stack" aria-label="Technologies we use">
  <div class="marquee-track">
    <?php for ($i = 0; $i < 2; $i++): foreach ($tech as $t): ?>
      <span class="mono" <?= $i ? 'aria-hidden="true"' : '' ?>><i class="ri-hashtag"></i><?= e($t) ?></span>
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
      <?php section_head('// capabilities', 'One partner for the whole stack.', 'Product engineering, data science and infrastructure under one roof — so nothing gets lost between vendors.'); ?>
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
      <?php section_head('// data intelligence', 'From raw rows to real-time decisions.', 'We connect your scattered sources, model them properly and surface the numbers that matter — live, on any screen.'); ?>
      <ol class="pipeline mono reveal">
        <li><span>01</span> Ingest <em>ERP · POS · Excel · APIs</em></li>
        <li><span>02</span> Clean &amp; model <em>Python · SQL · dbt</em></li>
        <li><span>03</span> Predict <em>forecasting · ML</em></li>
        <li><span>04</span> Visualise <em>dashboards · alerts</em></li>
      </ol>
    </div>
    <div class="dash card reveal" aria-hidden="true">
      <div class="dash-head">
        <span class="mono">live_dashboard.bi</span>
        <span class="status-pill"><i class="dot"></i><span class="mono">streaming</span></span>
      </div>
      <div class="dash-kpis">
        <div><small class="mono">Orders</small><strong data-count="12840">0</strong></div>
        <div><small class="mono">Conversion</small><strong>4.7%</strong></div>
        <div><small class="mono">Churn risk</small><strong class="warn">-12%</strong></div>
      </div>
      <svg class="dash-chart" viewBox="0 0 400 160" preserveAspectRatio="none">
        <defs>
          <linearGradient id="areaG" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#22d3ee" stop-opacity=".45"/>
            <stop offset="1" stop-color="#22d3ee" stop-opacity="0"/>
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
    <?php section_head('// protocol', 'How we ship.', 'A transparent, four-stage process with working software at every checkpoint.', 'center'); ?>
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
      <?php section_head('// selected work', 'Systems in production.', 'A few of the platforms we have designed, built and still support.'); ?>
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
    <?php section_head('// pricing', 'Transparent starting points.', 'Every project gets a detailed, fixed quote after a free consultation.', 'center'); ?>
    <?php pricing_cards(); ?>
  </div>
</section>

<!-- ============ INSIGHTS ============ -->
<?php if ($posts): ?>
<section class="section">
  <div class="container">
    <div class="split-head">
      <?php section_head('// insights', 'Notes from the build log.'); ?>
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
