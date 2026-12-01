<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$pageTitle = 'Pricing';
require __DIR__ . '/includes/header.php';
page_hero('// pricing', 'Clear starting points. No surprises.', 'Every engagement begins with a free consultation and a fixed, phased quote.', ['pricing' => null]);
?>
<section class="section pt-0">
  <div class="container"><?php pricing_cards(); ?></div>
</section>
<?php faq_block(); ?>
<?php cta_block(); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
