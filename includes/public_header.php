<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/icons.php';
$pageTitle = $pageTitle ?? setting('site_name', 'threestack');
$pageDesc  = $pageDesc ?? setting('tagline');
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> — <?= e(setting('site_name', 'threestack')) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' fill='%23171512'/><text x='12' y='17' font-size='14' text-anchor='middle' fill='%23A98A5B' font-family='Georgia'>T</text></svg>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="toasts" id="toasts">
<?php foreach (flashes() as $f): ?>
  <div class="toast <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
</div>

<header class="site-header" id="siteHeader">
  <div class="bar">
    <a class="logo" href="<?= url('index.php') ?>">
      <span class="mark">T</span>
      <span><?= e(setting('site_name', 'threestack')) ?></span>
    </a>
    <nav class="nav">
      <?php $cp = current_page(); ?>
      <a href="<?= url('index.php') ?>" class="<?= $cp === 'index.php' ? 'active' : '' ?>">Home</a>
      <a href="<?= url('properties.php') ?>" class="<?= $cp === 'properties.php' ? 'active' : '' ?>">Properties</a>
      <a href="<?= url('agents.php') ?>" class="<?= in_array($cp, ['agents.php','agent.php']) ? 'active' : '' ?>">Agents</a>
      <a href="<?= url('guide.php') ?>" class="<?= $cp === 'guide.php' ? 'active' : '' ?>">Buying Guide</a>
      <a href="<?= url('about.php') ?>" class="<?= $cp === 'about.php' ? 'active' : '' ?>">About</a>
      <a href="<?= url('contact.php') ?>" class="<?= $cp === 'contact.php' ? 'active' : '' ?>">Contact</a>
      <a href="<?= url('mortgage.php') ?>" class="nav-cta <?= $cp === 'mortgage.php' ? 'active' : '' ?>">Mortgage Calculator</a>
    </nav>
    <button class="burger" id="burger" aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
</header>

<div class="mobile-menu" id="mobileMenu">
  <a href="<?= url('index.php') ?>">Home <small>01</small></a>
  <a href="<?= url('properties.php') ?>">Properties <small>02</small></a>
  <a href="<?= url('agents.php') ?>">Agents <small>03</small></a>
  <a href="<?= url('guide.php') ?>">Buying Guide <small>04</small></a>
  <a href="<?= url('about.php') ?>">About <small>05</small></a>
  <a href="<?= url('contact.php') ?>">Contact <small>06</small></a>
  <a href="<?= url('mortgage.php') ?>">Mortgage Calculator <small>07</small></a>
  <div class="m-foot"><?= e(setting('contact_phone')) ?> &nbsp;·&nbsp; <?= e(setting('contact_email')) ?></div>
</div>
