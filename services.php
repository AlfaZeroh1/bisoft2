<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$services = rows('SELECT * FROM services WHERE status = 1 ORDER BY sort_order, id');

$pageTitle = 'Services';
require __DIR__ . '/includes/header.php';
page_hero('// services', 'Engineering across the full stack.', 'Software, data and infrastructure — designed together, delivered by one accountable team.', ['services' => null]);
?>
<section class="section pt-0">
  <div class="container">
    <div class="bento">
      <?php foreach ($services as $i => $s) service_card($s, $i + 1); ?>
    </div>
  </div>
</section>
<?php faq_block(); ?>
<?php cta_block(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
