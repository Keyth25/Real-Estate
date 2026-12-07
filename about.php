<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$pdo = db();
$stats = [
    'sold'    => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status='Sold'")->fetchColumn(),
    'listings'=> (int)$pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn(),
    'agents'  => (int)$pdo->query("SELECT COUNT(*) FROM salespersons WHERE status='active'")->fetchColumn(),
    'views'   => (int)$pdo->query("SELECT COALESCE(SUM(views),0) FROM properties")->fetchColumn(),
];
$team = $pdo->query("SELECT * FROM salespersons WHERE status='active' AND featured=1 ORDER BY experience_years DESC LIMIT 3")->fetchAll();
$testis = $pdo->query("SELECT * FROM testimonials WHERE status='active' ORDER BY sort_order LIMIT 4")->fetchAll();

$pageTitle = 'About Us';
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/prop-03.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><span>About</span></div>
    <h1>The threestack Standard</h1>
    <p><?= e(setting('tagline')) ?></p>
  </div>
</div>

<section>
  <div class="wrap">
    <div class="contact-grid">
      <div>
        <div class="sec-head"><span class="eyebrow">Our Story</span><h2>Fifteen Years of<br>Exceptional Addresses</h2></div>
        <p style="font-weight:300;font-size:17px;color:var(--ink-2)"><?= nl2br(e(setting('about_text'))) ?></p>
        <p style="font-weight:300;font-size:17px;color:var(--ink-2);margin-top:16px">Today, our portfolio spans the country's most coveted addresses — from Forbes Park estates and BGC penthouses to Mactan beachfronts and Tagaytay ridge retreats. But our measure of success has never changed: the quiet confidence of a client who knows they were advised well.</p>
        <div class="prop-specs" style="margin-top:30px;border-top:1px solid var(--line);padding-top:26px">
          <span><b style="font-family:var(--ff-d);font-size:26px"><?= $stats['listings'] ?>+</b><br><small class="prop-type">Properties Represented</small></span>
          <span><b style="font-family:var(--ff-d);font-size:26px"><?= $stats['sold'] ?>+</b><br><small class="prop-type">Estates Sold</small></span>
          <span><b style="font-family:var(--ff-d);font-size:26px"><?= $stats['agents'] ?></b><br><small class="prop-type">Elite Consultants</small></span>
        </div>
      </div>
      <div>
        <img src="<?= url('uploads/properties/prop-15.jpg') ?>" alt="Estate" style="aspect-ratio:4/5;object-fit:cover;width:100%">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
          <img src="<?= url('uploads/properties/int-02.jpg') ?>" alt="" style="aspect-ratio:1;object-fit:cover;width:100%">
          <img src="<?= url('uploads/properties/int-14.jpg') ?>" alt="" style="aspect-ratio:1;object-fit:cover;width:100%">
        </div>
      </div>
    </div>
  </div>
</section>

<section class="band" style="padding-top:70px;padding-bottom:70px">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">What We Stand For</span><h2>Our Values</h2></div>
    <div class="why-grid">
      <div class="why-item"><span class="num">I.</span><?= icon('shield', 30) ?><h4>Integrity First</h4><p>Every listing is title-verified. Every figure we quote is honest. Our reputation is our only non-negotiable asset.</p></div>
      <div class="why-item"><span class="num">II.</span><?= icon('gem', 30) ?><h4>Uncompromising Quality</h4><p>We represent fewer properties than our competitors — deliberately. Each one must deserve the threestack name.</p></div>
      <div class="why-item"><span class="num">III.</span><?= icon('users', 30) ?><h4>Relationships Over Deals</h4><p>Most of our business comes from referrals. We advise for the next twenty years, not the next commission.</p></div>
      <div class="why-item"><span class="num">IV.</span><?= icon('eye', 30) ?><h4>Total Discretion</h4><p>High-profile clients trust us with confidential purchases, off-market searches and quiet negotiations.</p></div>
    </div>
  </div>
</section>

<?php if ($team): ?>
<section>
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Leadership</span><h2>Senior Consultants</h2><a class="more" href="<?= url('agents.php') ?>">All Consultants</a></div>
    <div class="agent-grid" style="grid-template-columns:repeat(auto-fill,minmax(260px,1fr))">
      <?php foreach ($team as $a): ?>
      <div class="agent-card reveal">
        <a class="ph" href="<?= url('agent.php?id=' . $a['id']) ?>"><img src="<?= e($a['photo'] ? url($a['photo']) : asset('img/no-image.svg')) ?>" alt="<?= e($a['name']) ?>"></a>
        <h4><a href="<?= url('agent.php?id=' . $a['id']) ?>"><?= e($a['name']) ?></a></h4>
        <span class="ttl"><?= e($a['title']) ?></span>
        <p class="spec"><?= e($a['specialization']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="cta">
  <div class="bg"><img src="<?= url('uploads/properties/prop-08.jpg') ?>" alt=""></div>
  <div class="wrap">
    <span class="eyebrow">Experience the Difference</span>
    <h2>Let's find your address.</h2>
    <p>Private viewings, off-market access and senior-level advice — starting with one conversation.</p>
    <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
      <a class="btn btn-gold" href="<?= url('properties.php') ?>">Browse Properties</a>
      <a class="btn btn-light" href="<?= url('contact.php') ?>">Contact Us</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
