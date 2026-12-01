<?php
/**
 * Public site header. Set $pageTitle / $pageDesc / $bodyClass before including.
 */
$siteName  = setting('site_name', 'Bisoft Systems');
$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . $siteName : $siteName . ' — ' . setting('site_tagline');
$pageDesc  = $pageDesc ?? setting('meta_description');
$bodyClass = $bodyClass ?? '';
$cur = current_page();
$nav = [
    'index'    => 'Home',
    'about'    => 'About',
    'services' => 'Services',
    'projects' => 'Work',
    'pricing'  => 'Pricing',
    'blog'     => 'Insights',
];
$navActive = [
    'service' => 'services', 'project' => 'projects', 'post' => 'blog',
];
$active = $navActive[$cur] ?? $cur;
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
  <meta name="theme-color" content="#05060a">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDesc) ?>">
  <meta property="og:type" content="website">
  <script>document.documentElement.classList.add('js');setTimeout(function(){if(!window.__bisoftReady)document.documentElement.classList.remove('js')},2500);</script>
  <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
  <div class="bg-grid" aria-hidden="true"></div>
  <div class="bg-glow" aria-hidden="true"></div>
  <div class="cursor-glow" aria-hidden="true"></div>

  <header class="nav" id="nav">
    <div class="container nav-inner">
      <a href="<?= url() ?>" class="brand" aria-label="<?= e($siteName) ?> home">
        <img src="<?= asset('img/logo.svg') ?>" alt="<?= e($siteName) ?>" width="190" height="40">
      </a>
      <nav class="nav-links" id="navLinks" aria-label="Main">
        <?php foreach ($nav as $file => $label): ?>
          <a href="<?= url($file === 'index' ? '' : $file . '.php') ?>" class="<?= $active === $file ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= url('contact.php') ?>" class="btn btn-primary btn-sm nav-cta-mobile">Start a project</a>
      </nav>
      <div class="nav-actions">
        <span class="status-pill"><i class="dot"></i><span class="mono">ONLINE</span></span>
        <a href="<?= url('contact.php') ?>" class="btn btn-primary btn-sm nav-cta">Start a project <i class="ri-arrow-right-up-line"></i></a>
        <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false"><span></span><span></span></button>
      </div>
    </div>
  </header>

  <main id="main">
