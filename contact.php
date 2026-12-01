<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/components.php';

$services = rows('SELECT title FROM services WHERE status = 1 ORDER BY sort_order, id');
$errors = [];
$sent = false;
$old = [
    'name' => '', 'email' => '', 'phone' => '', 'budget' => '', 'message' => '',
    'service' => (string)($_GET['service'] ?? ($_GET['plan'] ?? '')),
];

if (is_post()) {
    foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

    if (!csrf_check())                                  $errors[] = 'Your session expired — please refresh and try again.';
    if (!empty($_POST['website']))                       $errors[] = 'Spam detected.'; // honeypot
    if ($old['name'] === '' || mb_strlen($old['name']) > 120) $errors[] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (mb_strlen($old['message']) < 10)                 $errors[] = 'Tell us a little more about your project (10+ characters).';

    // simple rate-limit: 1 message / 30s per session
    if (!$errors && isset($_SESSION['last_msg']) && time() - $_SESSION['last_msg'] < 30) {
        $errors[] = 'Please wait a few seconds before sending another message.';
    }

    if (!$errors) {
        q('INSERT INTO messages (name, email, phone, service, budget, message, ip) VALUES (?,?,?,?,?,?,?)', [
            $old['name'], $old['email'], mb_substr($old['phone'], 0, 40), mb_substr($old['service'], 0, 160),
            mb_substr($old['budget'], 0, 60), $old['message'], $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
        $_SESSION['last_msg'] = time();

        if ($to = setting('notify_email')) {
            $body = "New enquiry from the website\n\nName: {$old['name']}\nEmail: {$old['email']}\nPhone: {$old['phone']}\n"
                  . "Service: {$old['service']}\nBudget: {$old['budget']}\n\n{$old['message']}\n";
            $from = 'no-reply@' . preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
            @mail($to, 'New website enquiry — ' . str_replace(["\r", "\n"], '', $old['name']), $body,
                "From: $from\r\nReply-To: " . str_replace(["\r", "\n"], '', $old['email']));
        }
        $sent = true;
    }

    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode($sent
            ? ['ok' => true, 'message' => 'Message received. We will reply within 24 hours.']
            : ['ok' => false, 'message' => implode(' ', $errors)]);
        exit;
    }
    if ($sent) {
        flash('success', 'Message received. We will reply within 24 hours.');
        redirect(url('contact.php'));
    }
}

$pageTitle = 'Contact';
require __DIR__ . '/includes/header.php';
page_hero('// contact', 'Let’s build something remarkable.', 'Tell us about your project. A real engineer replies within 24 hours.', ['contact' => null]);
?>
<section class="section pt-0">
  <div class="container contact-grid">
    <div class="contact-info">
      <a class="card spot info reveal" href="tel:<?= e(preg_replace('/\s+/', '', setting('phone'))) ?>">
        <i class="ri-phone-line"></i><div><small class="mono">call</small><strong><?= e(setting('phone')) ?></strong></div>
      </a>
      <a class="card spot info reveal" href="mailto:<?= e(setting('email')) ?>">
        <i class="ri-mail-send-line"></i><div><small class="mono">email</small><strong><?= e(setting('email')) ?></strong></div>
      </a>
      <div class="card spot info reveal">
        <i class="ri-map-pin-2-line"></i><div><small class="mono">visit</small><strong><?= e(setting('address')) ?></strong></div>
      </div>
      <div class="card spot info reveal">
        <i class="ri-time-line"></i><div><small class="mono">hours</small><strong><?= e(setting('hours')) ?></strong></div>
      </div>
    </div>

    <form class="card contact-form reveal" method="post" data-ajax action="<?= url('contact.php') ?>" novalidate>
      <?= csrf_field() ?>
      <div class="form-head mono"><span>new_message.txt</span><span class="status-pill"><i class="dot"></i>secure</span></div>
      <?php foreach (flashes() as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
      <?php if ($errors): ?><div class="alert alert-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
      <div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
      <div class="field-row">
        <label class="field"><span class="mono">name *</span><input name="name" required value="<?= e($old['name']) ?>" autocomplete="name"></label>
        <label class="field"><span class="mono">email *</span><input type="email" name="email" required value="<?= e($old['email']) ?>" autocomplete="email"></label>
      </div>
      <div class="field-row">
        <label class="field"><span class="mono">phone</span><input name="phone" value="<?= e($old['phone']) ?>" autocomplete="tel"></label>
        <label class="field"><span class="mono">budget</span>
          <select name="budget">
            <?php foreach (['', 'Under KSh 50k', 'KSh 50k – 200k', 'KSh 200k – 1M', 'KSh 1M+', 'Not sure yet'] as $b): ?>
              <option value="<?= e($b) ?>" <?= $old['budget'] === $b ? 'selected' : '' ?>><?= $b === '' ? 'Select…' : e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="field"><span class="mono">i'm interested in</span>
        <div class="choice-chips">
          <?php foreach ($services as $s): ?>
            <label><input type="radio" name="service" value="<?= e($s['title']) ?>" <?= strcasecmp($old['service'], $s['title']) === 0 ? 'checked' : '' ?>><span><?= e($s['title']) ?></span></label>
          <?php endforeach; ?>
          <label><input type="radio" name="service" value="Something else" <?= $old['service'] === 'Something else' ? 'checked' : '' ?>><span>Something else</span></label>
        </div>
      </div>
      <label class="field"><span class="mono">project details *</span><textarea name="message" rows="5" required placeholder="What are you building? Who is it for? Any deadlines?"><?= e($old['message']) ?></textarea></label>
      <button class="btn btn-primary btn-lg btn-block" type="submit">Send message <i class="ri-send-plane-2-line"></i></button>
      <p class="form-note mono" role="status"></p>
    </form>
  </div>
</section>

<?php if ($map = setting('map_embed')): ?>
<section class="section pt-0">
  <div class="container"><div class="map card reveal"><iframe src="<?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Office location"></iframe></div></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
