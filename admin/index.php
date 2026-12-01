<?php
require __DIR__ . '/includes/auth.php';
$user = require_login();

$counts = [
    ['Unread messages', (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0'), 'ri-inbox-2-line', url('admin/messages.php')],
    ['Projects', (int)val('SELECT COUNT(*) FROM projects'), 'ri-folder-chart-line', url('admin/manage.php?type=projects')],
    ['Blog posts', (int)val('SELECT COUNT(*) FROM posts'), 'ri-article-line', url('admin/manage.php?type=posts')],
    ['Subscribers', (int)val('SELECT COUNT(*) FROM subscribers'), 'ri-mail-star-line', url('admin/subscribers.php')],
];

// last 30 days of enquiries + subscribers
$days = [];
for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = [0, 0];
foreach (rows('SELECT DATE(created_at) d, COUNT(*) n FROM messages WHERE created_at >= CURDATE() - INTERVAL 29 DAY GROUP BY d') as $r) {
    if (isset($days[$r['d']])) $days[$r['d']][0] = (int)$r['n'];
}
foreach (rows('SELECT DATE(created_at) d, COUNT(*) n FROM subscribers WHERE created_at >= CURDATE() - INTERVAL 29 DAY GROUP BY d') as $r) {
    if (isset($days[$r['d']])) $days[$r['d']][1] = (int)$r['n'];
}
$byService = rows("SELECT COALESCE(NULLIF(service, ''), 'Unspecified') s, COUNT(*) n FROM messages GROUP BY s ORDER BY n DESC LIMIT 6");
$recent = rows('SELECT * FROM messages ORDER BY created_at DESC LIMIT 6');
$recentPosts = rows('SELECT id, title, status, published_at FROM posts ORDER BY updated_at DESC, created_at DESC LIMIT 5');

$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

admin_header('Dashboard', 'dashboard');
?>
<div class="welcome panel">
  <div>
    <p class="mono tiny muted">// <?= date('l, j F Y') ?></p>
    <h2><?= $greet ?>, <?= e(explode(' ', $user['name'])[0]) ?>.</h2>
    <p class="muted">Here is what is happening on <?= e(setting('site_name')) ?>.</p>
  </div>
  <div class="quick">
    <a href="<?= url('admin/manage.php?type=posts&action=new') ?>" class="btn btn-primary btn-sm"><i class="ri-quill-pen-line"></i> Write post</a>
    <a href="<?= url('admin/manage.php?type=projects&action=new') ?>" class="btn btn-ghost btn-sm"><i class="ri-add-line"></i> Add project</a>
  </div>
</div>

<div class="kpis">
  <?php foreach ($counts as [$label, $n, $icon, $href]): ?>
    <a href="<?= $href ?>" class="panel kpi">
      <i class="<?= $icon ?>"></i>
      <strong><?= number_format($n) ?></strong>
      <span class="mono tiny"><?= e($label) ?></span>
    </a>
  <?php endforeach; ?>
</div>

<div class="dash-grid">
  <div class="panel">
    <h3 class="panel-title">Activity · last 30 days</h3>
    <div class="chart-box"><canvas id="activityChart"></canvas></div>
  </div>
  <div class="panel">
    <h3 class="panel-title">Enquiries by service</h3>
    <?php if ($byService): ?>
      <div class="chart-box sm"><canvas id="serviceChart"></canvas></div>
    <?php else: ?>
      <p class="muted empty-sm">No enquiries yet.</p>
    <?php endif; ?>
  </div>
</div>

<div class="dash-grid">
  <div class="panel">
    <div class="panel-head"><h3 class="panel-title">Latest messages</h3><a href="<?= url('admin/messages.php') ?>" class="mono tiny">view all →</a></div>
    <?php if (!$recent): ?><p class="muted empty-sm">Inbox is empty. Messages from the contact form land here.</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($recent as $m): ?>
        <li class="<?= $m['is_read'] ? '' : 'unread' ?>">
          <a href="<?= url('admin/messages.php?id=' . $m['id']) ?>">
            <span class="av sm"><?= e(initials($m['name'])) ?></span>
            <span class="grow"><strong><?= e($m['name']) ?></strong><small><?= e(excerpt($m['message'], 70)) ?></small></span>
            <span class="mono tiny muted"><?= e(fmt_date($m['created_at'], 'M j')) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="panel">
    <div class="panel-head"><h3 class="panel-title">Recent posts</h3><a href="<?= url('admin/manage.php?type=posts') ?>" class="mono tiny">manage →</a></div>
    <ul class="list">
      <?php foreach ($recentPosts as $p): ?>
        <li><a href="<?= url('admin/manage.php?type=posts&action=edit&id=' . $p['id']) ?>">
          <i class="ri-file-text-line muted"></i>
          <span class="grow"><strong><?= e($p['title']) ?></strong><small class="mono"><?= e(fmt_date($p['published_at'])) ?></small></span>
          <span class="pill <?= $p['status'] ? 'pill-on' : 'pill-off' ?>"><?= $p['status'] ? 'Live' : 'Draft' ?></span>
        </a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
  if (!window.Chart) return;
  Chart.defaults.color = '#8b93a7';
  Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
  Chart.defaults.borderColor = 'rgba(255,255,255,.06)';
  const days = <?= json_encode(array_map(fn($d) => date('M j', strtotime($d)), array_keys($days))) ?>;
  const msgs = <?= json_encode(array_column(array_values($days), 0)) ?>;
  const subs = <?= json_encode(array_column(array_values($days), 1)) ?>;
  const ctx = document.getElementById('activityChart').getContext('2d');
  const g = ctx.createLinearGradient(0, 0, 0, 260);
  g.addColorStop(0, 'rgba(34,211,238,.35)'); g.addColorStop(1, 'rgba(34,211,238,0)');
  new Chart(ctx, {
    type: 'line',
    data: { labels: days, datasets: [
      { label: 'Enquiries', data: msgs, borderColor: '#22d3ee', backgroundColor: g, fill: true, cubicInterpolationMode: 'monotone', pointRadius: 0, borderWidth: 2 },
      { label: 'Subscribers', data: subs, borderColor: '#a855f7', cubicInterpolationMode: 'monotone', pointRadius: 0, borderWidth: 2, borderDash: [5, 5] }
    ]},
    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
      plugins: { legend: { labels: { boxWidth: 10, usePointStyle: true } } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } } } }
  });
  const sc = document.getElementById('serviceChart');
  if (sc) new Chart(sc, {
    type: 'doughnut',
    data: { labels: <?= json_encode(array_column($byService, 's')) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_column($byService, 'n'))) ?>,
      backgroundColor: ['#22d3ee', '#6366f1', '#a855f7', '#c026d3', '#a3e635', '#f59e0b'], borderWidth: 0 }] },
    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } }
  });
});
</script>
<?php admin_footer(); ?>
