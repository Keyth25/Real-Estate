<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$agents = db()->query("SELECT s.*, (SELECT COUNT(*) FROM properties p WHERE p.salesperson_id=s.id AND p.published=1) AS listings
        FROM salespersons s WHERE s.status='active' ORDER BY s.featured DESC, s.experience_years DESC, s.name")->fetchAll();

$pageTitle = 'Our Consultants';
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/int-05.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><span>Agents</span></div>
    <h1>Meet Our Consultants</h1>
    <p>Licensed professionals with deep specializations across the country's premier addresses — your dedicated guide from first viewing to final signature.</p>
  </div>
</div>

<section>
  <div class="wrap">
    <div class="agent-grid" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
      <?php foreach ($agents as $a): ?>
      <div class="agent-card reveal">
        <a class="ph" href="<?= url('agent.php?id=' . $a['id']) ?>"><img src="<?= e($a['photo'] ? url($a['photo']) : asset('img/no-image.svg')) ?>" alt="<?= e($a['name']) ?>" loading="lazy"></a>
        <h4><a href="<?= url('agent.php?id=' . $a['id']) ?>"><?= e($a['name']) ?></a></h4>
        <span class="ttl"><?= e($a['title']) ?></span>
        <p class="spec"><?= e($a['specialization']) ?></p>
        <p class="spec" style="margin-top:6px"><b style="color:var(--ink)"><?= (int)$a['listings'] ?></b> active listing<?= $a['listings'] == 1 ? '' : 's' ?> · <?= (int)$a['experience_years'] ?> yrs experience</p>
        <div class="links">
          <a href="<?= url('agent.php?id=' . $a['id']) ?>" title="View profile"><?= icon('user') ?></a>
          <?php if ($a['email']): ?><a href="mailto:<?= e($a['email']) ?>" title="Email"><?= icon('mail') ?></a><?php endif; ?>
          <?php if ($a['phone']): ?><a href="tel:<?= e(preg_replace('/\s+/', '', $a['phone'])) ?>" title="Call"><?= icon('phone') ?></a><?php endif; ?>
          <?php if ($a['linkedin']): ?><a href="<?= e($a['linkedin']) ?>" target="_blank" rel="noopener" title="LinkedIn"><?= icon('li') ?></a><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
