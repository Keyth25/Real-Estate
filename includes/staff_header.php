<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';
require_staff();

$user  = auth_user();
$role  = user_role();
$admTitle = $admTitle ?? 'Dashboard';
$active   = $active ?? '';
$pdo = db();

// Badge counts
$pendAppts = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status='Pending'")->fetchColumn();
$newInqs   = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='New'")->fetchColumn();
$myPend    = 0; $myInq = 0;
if ($role === 'salesperson' && ($sp = my_salesperson())) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE salesperson_id=? AND status='Pending'"); $s->execute([$sp['id']]); $myPend = (int)$s->fetchColumn();
    $s = $pdo->prepare("SELECT COUNT(*) FROM inquiries WHERE salesperson_id=? AND status='New'");      $s->execute([$sp['id']]); $myInq  = (int)$s->fetchColumn();
}
$notifs = unread_notifications($user['id'], $role);

$menu = [];
if ($role === 'admin') {
    $menu = [
        'Main' => [
            ['admin/index.php',        'dash',      'Dashboard',        'dashboard'],
            ['admin/appointments.php', 'calendar',  'Appointments',     'appointments', $pendAppts],
            ['admin/inquiries.php',    'inbox',     'Inquiries',        'inquiries',    $newInqs],
        ],
        'Manage' => [
            ['admin/properties.php',   'home',      'Properties',       'properties'],
            ['admin/salespersons.php', 'users',     'Salespersons',     'salespersons'],
        ],
        'Website' => [
            ['admin/content.php',      'note',      'Site Content',     'content'],
            ['admin/settings.php',     'settings',  'Settings',         'settings'],
        ],
    ];
} else {
    $menu = [
        'Main' => [
            ['portal/index.php',       'dash',      'Dashboard',        'dashboard'],
            ['portal/appointments.php','calendar',  'My Appointments',  'appointments', $myPend],
            ['portal/inquiries.php',   'inbox',     'My Inquiries',     'inquiries',    $myInq],
        ],
        'My Work' => [
            ['portal/properties.php',  'home',      'My Properties',    'properties'],
            ['portal/profile.php',     'user',      'My Profile',       'profile'],
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($admTitle) ?> — <?= e(setting('site_name')) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Jost:wght@300;400;500;600&display=swap">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<div class="adm">
<div class="scrim" id="scrim"></div>
<aside class="sidebar" id="sidebar">
  <div class="brand"><span class="mark">T</span><span><?= e(setting('site_name')) ?><small><?= $role === 'admin' ? 'ADMINISTRATION' : 'CONSULTANT PORTAL' ?></small></span></div>
  <nav class="side-nav">
    <?php foreach ($menu as $grp => $items): ?>
      <div class="grp"><?= e($grp) ?></div>
      <?php foreach ($items as $it): [$href, $ic, $label, $key] = $it; $badge = $it[4] ?? 0; ?>
        <a href="<?= url($href) ?>" class="<?= $active === $key ? 'active' : '' ?>">
          <?= icon($ic, 17) ?><span><?= e($label) ?></span>
          <?php if ($badge): ?><span class="pill"><?= $badge ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= url('index.php') ?>" target="_blank" style="display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.55)"><?= icon('ext', 14) ?> View Website</a>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <button class="hamburger" id="hamb"><span></span><span></span><span></span></button>
    <h1><?= e($admTitle) ?></h1>
    <div class="spacer"></div>
    <div style="position:relative">
      <button class="bell" id="bellBtn" aria-label="Notifications">
        <?= icon('bell', 17) ?>
        <?php if ($notifs): ?><span class="dot"><?= count($notifs) ?></span><?php endif; ?>
      </button>
      <div class="bell-menu" id="bellMenu">
        <div class="bh">Notifications <?php if ($notifs): ?><a id="markAllRead">Mark all read</a><?php endif; ?></div>
        <?php if (!$notifs): ?><div class="bell-empty">You're all caught up.</div><?php endif; ?>
        <?php foreach ($notifs as $n): ?>
          <a class="bell-item" href="<?= $n['link'] ? url($n['link']) : '#' ?>" data-nid="<?= (int)$n['id'] ?>">
            <b><?= e($n['title']) ?></b>
            <span><?= e($n['message']) ?></span>
            <small><?= time_ago($n['created_at']) ?></small>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="user-chip">
      <span class="ava"><?= e(initials($user['name'])) ?></span>
      <div>
        <div style="font-weight:600;font-size:13px"><?= e($user['name']) ?></div>
        <div style="font-size:11px;color:var(--adm-muted);text-transform:capitalize"><?= e($role) ?></div>
      </div>
    </div>
    <a class="tb-btn" href="<?= url('logout.php') ?>" title="Sign out"><?= icon('logout', 14) ?> Sign Out</a>
  </div>
  <div class="content">
  <?php foreach (flashes() as $f): ?>
    <div class="alert <?= $f['type'] === 'error' ? 'err' : 'ok' ?>"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
