<?php
$footerPages = rows('SELECT title, slug FROM pages WHERE status = 1 AND show_in_footer = 1 ORDER BY title');
$footerServices = rows('SELECT title, slug FROM services WHERE status = 1 ORDER BY sort_order, id LIMIT 6');
$socials = [
    'linkedin' => 'ri-linkedin-fill', 'twitter' => 'ri-twitter-x-line', 'github' => 'ri-github-fill',
    'facebook' => 'ri-facebook-fill', 'instagram' => 'ri-instagram-line',
];
$wa = preg_replace('/\D/', '', setting('whatsapp'));
?>
  </main>

  <footer class="footer">
    <div class="container">
      <div class="footer-top">
        <div class="footer-brand">
          <img src="<?= asset('img/logo.svg') ?>" alt="<?= e(setting('site_name')) ?>" width="200" height="42">
          <p><?= e(setting('footer_about')) ?></p>
          <form class="subscribe" data-ajax action="<?= url('subscribe.php') ?>" method="post">
            <?= csrf_field() ?>
            <label class="sr-only" for="subEmail">Email</label>
            <input id="subEmail" type="email" name="email" placeholder="you@company.com" required>
            <button class="btn btn-primary btn-sm" type="submit">Subscribe</button>
            <p class="form-note mono" role="status"></p>
          </form>
        </div>
        <div class="footer-col">
          <h4 class="mono">// Services</h4>
          <?php foreach ($footerServices as $s): ?>
            <a href="<?= url('service.php?slug=' . urlencode($s['slug'])) ?>"><?= e($s['title']) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="footer-col">
          <h4 class="mono">// Company</h4>
          <a href="<?= url('about.php') ?>">About us</a>
          <a href="<?= url('projects.php') ?>">Our work</a>
          <a href="<?= url('pricing.php') ?>">Pricing</a>
          <a href="<?= url('blog.php') ?>">Insights</a>
          <a href="<?= url('contact.php') ?>">Contact</a>
          <?php foreach ($footerPages as $p): ?>
            <a href="<?= url('page.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['title']) ?></a>
          <?php endforeach; ?>
        </div>
        <div class="footer-col">
          <h4 class="mono">// Connect</h4>
          <a href="tel:<?= e(preg_replace('/\s+/', '', setting('phone'))) ?>"><i class="ri-phone-line"></i> <?= e(setting('phone')) ?></a>
          <a href="mailto:<?= e(setting('email')) ?>"><i class="ri-mail-line"></i> <?= e(setting('email')) ?></a>
          <span><i class="ri-map-pin-line"></i> <?= e(setting('address')) ?></span>
          <div class="socials">
            <?php foreach ($socials as $k => $icon): $link = setting('social_' . $k); if ($link === '') continue; ?>
              <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($k)) ?>"><i class="<?= $icon ?>"></i></a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="footer-giant" aria-hidden="true">BISOFT</div>
      <div class="footer-bottom mono">
        <span>© <?= date('Y') ?> <?= e(setting('site_name')) ?> Limited. All systems nominal.</span>
        <span><?= e(setting('offices')) ?></span>
      </div>
    </div>
  </footer>

  <?php if ($wa): ?>
    <a class="wa-float" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="ri-whatsapp-line"></i></a>
  <?php endif; ?>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
  <script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
