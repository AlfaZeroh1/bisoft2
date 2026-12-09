<?php
require __DIR__ . '/includes/auth.php';
require_admin();
guard_post();

$groups = [
    'General' => [
        'site_name'        => ['Site name', 'text'],
        'site_tagline'     => ['Tagline', 'text'],
        'meta_description' => ['Default SEO description', 'textarea'],
        'footer_about'     => ['Footer blurb', 'textarea'],
        'notify_email'     => ['Send contact-form notifications to', 'text', 'Leave empty to disable email alerts (messages are always saved to the Inbox).'],
    ],
    'Homepage hero' => [
        'hero_eyebrow'  => ['Eyebrow label', 'text'],
        'hero_title'    => ['Headline', 'text'],
        'hero_rotating' => ['Rotating words', 'text', 'Comma-separated — typed out under the headline.'],
        'hero_subtitle' => ['Sub-headline', 'textarea'],
        'tech_stack'    => ['Tech marquee', 'textarea', 'Comma-separated list of technologies.'],
    ],
    'About' => [
        'about_title' => ['About headline', 'text'],
        'about_body'  => ['About text', 'richtext'],
        'mission'     => ['Mission', 'textarea'],
        'vision'      => ['Vision', 'textarea'],
    ],
    'Call to action' => [
        'cta_title' => ['CTA headline', 'text'],
        'cta_body'  => ['CTA text', 'textarea'],
    ],
    'Contact' => [
        'phone'     => ['Phone', 'text'],
        'email'     => ['Email', 'text'],
        'whatsapp'  => ['WhatsApp number', 'text', 'International format without +, e.g. 254721553135. Empty hides the floating button.'],
        'address'   => ['Address', 'text'],
        'offices'   => ['Office locations line', 'text'],
        'hours'     => ['Business hours', 'text'],
        'map_embed' => ['Google Maps embed URL', 'textarea', 'Google Maps → Share → Embed a map → copy only the src="…" URL.'],
    ],
    'Invoices' => [
        'inv_company'      => ['Company name on invoices', 'text', 'Defaults to Bisoft Systems Limited.'],
        'inv_address'      => ['Company address', 'textarea', 'Printed in the “From” block. Defaults to the contact address.'],
        'inv_phone'        => ['Invoice phone', 'text', 'Defaults to the contact phone.'],
        'inv_email'        => ['Invoice email', 'text', 'Defaults to the contact email.'],
        'inv_tax_id'       => ['Company KRA PIN / tax ID', 'text'],
        'inv_prefix'       => ['Invoice number prefix', 'text', 'e.g. INV gives INV-2026-0001. Quotations use QT, proformas PF.'],
        'inv_currency'     => ['Default currency', 'text', 'Three-letter code, e.g. KES or USD.'],
        'inv_due_days'     => ['Payment due after (days)', 'text', 'Used to pre-fill the due date. 0 leaves it empty.'],
        'inv_tax_label'    => ['Default tax name', 'text', 'e.g. VAT'],
        'inv_tax_rate'     => ['Default tax rate (%)', 'text', 'e.g. 16. Use 0 if you do not charge tax.'],
        'inv_payment_info' => ['Payment details', 'textarea', 'Bank / M-Pesa paybill details pre-filled on new invoices.'],
        'inv_terms'        => ['Default terms', 'textarea'],
        'inv_notes'        => ['Default notes', 'textarea'],
        'inv_footer'       => ['Footer line', 'text', 'e.g. Thank you for your business.'],
    ],
    'Social links' => [
        'social_linkedin'  => ['LinkedIn', 'text'],
        'social_twitter'   => ['X / Twitter', 'text'],
        'social_facebook'  => ['Facebook', 'text'],
        'social_instagram' => ['Instagram', 'text'],
        'social_github'    => ['GitHub', 'text', 'Leave any social field empty to hide its icon.'],
    ],
];

if (is_post()) {
    $st = db()->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
    foreach ($groups as $fields) {
        foreach ($fields as $key => $_) {
            if (array_key_exists($key, $_POST)) $st->execute([$key, trim((string)$_POST[$key])]);
        }
    }
    flash('success', 'Settings saved.');
    redirect(url('admin/settings.php') . (isset($_POST['tab']) ? '#' . preg_replace('/[^a-z0-9-]/', '', (string)$_POST['tab']) : ''));
}

$vals = settings();
admin_header('Site settings', 'settings');
?>
<form method="post" class="settings" data-dirty-check>
  <?= csrf_field() ?>
  <nav class="tabs settings-tabs" data-tabs>
    <?php $i = 0; foreach ($groups as $g => $_): ?>
      <a href="#<?= slugify($g) ?>" class="<?= $i++ === 0 ? 'active' : '' ?>"><?= e($g) ?></a>
    <?php endforeach; ?>
  </nav>
  <input type="hidden" name="tab" value="">
  <?php $i = 0; foreach ($groups as $g => $fields): ?>
    <section class="panel tab-pane <?= $i++ === 0 ? 'active' : '' ?>" id="<?= slugify($g) ?>">
      <h3 class="panel-title"><?= e($g) ?></h3>
      <?php foreach ($fields as $key => $f): [$label, $type] = $f; $help = $f[2] ?? ''; $v = $vals[$key] ?? ''; ?>
        <div class="fld">
          <label for="s_<?= $key ?>"><?= e($label) ?></label>
          <?php if ($type === 'textarea'): ?>
            <textarea id="s_<?= $key ?>" name="<?= $key ?>" rows="3"><?= e($v) ?></textarea>
          <?php elseif ($type === 'richtext'): ?>
            <div class="rte" data-rte><div class="rte-editor"><?= $v ?></div><textarea name="<?= $key ?>" hidden><?= e($v) ?></textarea></div>
          <?php else: ?>
            <input id="s_<?= $key ?>" name="<?= $key ?>" value="<?= e($v) ?>">
          <?php endif; ?>
          <?php if ($help): ?><small class="help"><?= e($help) ?></small><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  <div class="sticky-save"><button class="btn btn-primary"><i class="ri-save-3-line"></i> Save settings</button></div>
</form>
<?php admin_footer(); ?>
