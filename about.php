<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$team  = rows('SELECT * FROM team WHERE status = 1 ORDER BY sort_order, id');
$stats = rows('SELECT * FROM stats WHERE status = 1 ORDER BY sort_order, id LIMIT 4');

$pageTitle = 'About';
require __DIR__ . '/includes/header.php';
page_hero('// about bisoft', setting('about_title'), setting('site_tagline'), ['about' => null]);
?>

<section class="section pt-0">
  <div class="container about-grid">
    <div class="prose reveal"><?= setting('about_body') ?></div>
    <div class="mv">
      <div class="card spot reveal"><i class="ri-focus-3-line"></i><h3>Mission</h3><p><?= e(setting('mission')) ?></p></div>
      <div class="card spot reveal"><i class="ri-eye-line"></i><h3>Vision</h3><p><?= e(setting('vision')) ?></p></div>
    </div>
  </div>
</section>

<?php if ($stats): ?>
<section class="section stats-section">
  <div class="container stats-grid">
    <?php foreach ($stats as $s): ?>
      <div class="stat reveal"><strong><span data-count="<?= (int)$s['value'] ?>">0</span><em><?= e($s['suffix']) ?></em></strong><span class="mono"><?= e($s['label']) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <?php section_head('// values', 'What we optimise for.', '', 'center'); ?>
    <div class="values">
      <?php foreach ([
        ['ri-shield-check-line', 'Reliability first', 'Stable, tested systems that keep running long after launch day.'],
        ['ri-user-heart-line', 'Built for humans', 'Interfaces your team can learn in an afternoon, not a semester.'],
        ['ri-scales-3-line', 'Honest pricing', 'Fixed, phased quotes with no surprises and no lock-in.'],
        ['ri-lightbulb-flash-line', 'Data-driven', 'Every decision — ours and yours — backed by evidence.'],
      ] as [$icon, $t, $d]): ?>
        <div class="card spot value reveal"><i class="<?= $icon ?>"></i><h3><?= $t ?></h3><p><?= $d ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($team): ?>
<section class="section">
  <div class="container">
    <?php section_head('// crew', 'The people behind the code.', '', 'center'); ?>
    <div class="team-grid">
      <?php foreach ($team as $m): ?>
        <div class="card spot member reveal">
          <div class="member-photo">
            <?php if ($m['photo']): ?><img src="<?= upload_url($m['photo']) ?>" alt="<?= e($m['name']) ?>" loading="lazy">
            <?php else: ?><span><?= e(initials($m['name'])) ?></span><?php endif; ?>
          </div>
          <h3><?= e($m['name']) ?></h3>
          <span class="mono role"><?= e($m['role']) ?></span>
          <?php if ($m['bio']): ?><p><?= e($m['bio']) ?></p><?php endif; ?>
          <div class="socials">
            <?php foreach (['linkedin' => 'ri-linkedin-fill', 'twitter' => 'ri-twitter-x-line', 'github' => 'ri-github-fill'] as $k => $ic): if (!$m[$k]) continue; ?>
              <a href="<?= e($m[$k]) ?>" target="_blank" rel="noopener" aria-label="<?= $k ?>"><i class="<?= $ic ?>"></i></a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php testimonials_block(); ?>
<?php cta_block(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
