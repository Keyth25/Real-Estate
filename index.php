<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$pdo = db();

// Featured properties (published only)
$featured = $pdo->query("SELECT p.*, s.name AS sp_name, s.photo AS sp_photo,
        (SELECT image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image
        FROM properties p LEFT JOIN salespersons s ON s.id = p.salesperson_id
        WHERE p.published = 1 AND p.featured = 1 ORDER BY p.created_at DESC LIMIT 6")->fetchAll();

// Collections: latest per type for editorial grid
$collection = $pdo->query("SELECT p.*, (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) AS primary_image
        FROM properties p WHERE p.published=1 AND p.status='Available' ORDER BY p.price DESC LIMIT 5")->fetchAll();

// Category counts
$catCounts = $pdo->query("SELECT type, COUNT(*) c FROM properties WHERE published=1 GROUP BY type ORDER BY c DESC")->fetchAll(PDO::FETCH_KEY_PAIR);

// Agents
$agents = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM properties p WHERE p.salesperson_id=s.id AND p.published=1) AS listings
        FROM salespersons s WHERE s.status='active' ORDER BY s.featured DESC, s.experience_years DESC LIMIT 4")->fetchAll();

// Testimonials
$testis = $pdo->query("SELECT * FROM testimonials WHERE status='active' ORDER BY sort_order LIMIT 6")->fetchAll();

// Locations for search dropdown
$locations = $pdo->query("SELECT DISTINCT city FROM properties WHERE published=1 ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);

// Stats
$stats = [
    'listings' => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE published=1")->fetchColumn(),
    'sold'     => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status='Sold'")->fetchColumn(),
    'agents'   => (int)$pdo->query("SELECT COUNT(*) FROM salespersons WHERE status='active'")->fetchColumn(),
    'years'    => 15,
];

$types = ['House','Condominium','Penthouse','Townhouse','Estate','Beach House','Loft'];
$heroImg = setting('hero_image', 'uploads/properties/hero.jpg');

$pageTitle = 'Luxury Real Estate Philippines';
include __DIR__ . '/includes/public_header.php';
?>

<!-- ============ HERO ============ -->
<section class="hero">
  <div class="bg"><img src="<?= url($heroImg) ?>" alt="Luxury estate at dusk"></div>
  <div class="wrap">
    <span class="eyebrow fade-up"><?= e(setting('site_name')) ?> · Philippines</span>
    <h1 class="fade-up d1"><?= e(setting('hero_title')) ?> <em>— curated, not listed.</em></h1>
    <p class="sub fade-up d2"><?= e(setting('hero_subtitle')) ?></p>
    <div class="hero-stats fade-up d3">
      <div><b><?= $stats['listings'] ?>+</b><span>Curated Listings</span></div>
      <div><b><?= $stats['sold'] ?>+</b><span>Estates Sold</span></div>
      <div><b><?= $stats['agents'] ?></b><span>Elite Consultants</span></div>
      <div><b><?= $stats['years'] ?></b><span>Years of Trust</span></div>
    </div>
  </div>
</section>

<!-- ============ SEARCH ============ -->
<div class="wrap">
  <div class="search-panel fade-up d4">
    <form action="<?= url('properties.php') ?>" method="get">
      <div class="fld">
        <label>Search</label>
        <input type="text" name="q" placeholder="Property name, location or keyword…">
      </div>
      <div class="fld sel">
        <label>Property Type</label>
        <select name="type">
          <option value="">Any Type</option>
          <?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld sel">
        <label>Location</label>
        <select name="city">
          <option value="">Any Location</option>
          <?php foreach ($locations as $l): ?><option value="<?= e($l) ?>"><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="fld sel">
        <label>Max Price</label>
        <select name="max_price">
          <option value="">No Limit</option>
          <option value="15000000">Up to ₱15M</option>
          <option value="30000000">Up to ₱30M</option>
          <option value="50000000">Up to ₱50M</option>
          <option value="100000000">Up to ₱100M</option>
          <option value="999999999">₱100M+</option>
        </select>
      </div>
      <button class="btn btn-gold" type="submit"><?= icon('search', 16) ?> Search</button>
    </form>
  </div>
</div>

<!-- ============ FEATURED ============ -->
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Handpicked for You</span>
      <h2>Featured Properties</h2>
      <a class="more" href="<?= url('properties.php?featured=1') ?>">View All</a>
      <p>An edit of the residences our consultants are proudest to represent this season.</p>
    </div>
    <div class="prop-grid">
      <?php foreach ($featured as $p) include __DIR__ . '/includes/property_card.php'; ?>
    </div>
  </div>
</section>

<!-- ============ COLLECTIONS ============ -->
<section style="padding-top:0">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">The Exclusive Collection</span>
      <h2>Signature Addresses</h2>
    </div>
    <div class="collection-grid">
      <?php
      $labels = ['Prime Metro Estates','Sky-High Living','Coastal Retreats','Heritage & Land','City Sanctuaries'];
      foreach (array_slice($collection, 0, 5) as $i => $p): ?>
      <a class="col-card" href="<?= url('property.php?id=' . $p['id']) ?>">
        <img src="<?= e(property_primary_image($p)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <span class="cc-body">
          <span><?= e($labels[$i] ?? 'The Collection') ?></span>
          <h3><?= e($p['name']) ?></h3>
          <span class="link-arrow">Explore</span>
        </span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ CATEGORIES ============ -->
<section style="padding-top:0">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Browse by Category</span>
      <h2>Find Your Property Type</h2>
    </div>
    <div class="cat-grid">
      <?php
      $catIcons = ['House'=>'home','Condominium'=>'building','Penthouse'=>'gem','Townhouse'=>'building','Estate'=>'map','Beach House'=>'globe','Loft'=>'building','Lot'=>'map'];
      foreach ($catCounts as $type => $count): ?>
      <a class="cat-card reveal" href="<?= url('properties.php?type=' . urlencode($type)) ?>">
        <?= icon($catIcons[$type] ?? 'home', 30) ?>
        <h4><?= e($type) ?></h4>
        <span><?= $count ?> listing<?= $count > 1 ? 's' : '' ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ WHY CHOOSE US ============ -->
<section class="band">
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">The threestack Difference</span>
      <h2>Why Discerning Clients<br>Choose Us</h2>
      <p class="mut">Luxury is not a price point. It is the quality of every conversation, viewing and signature along the way.</p>
    </div>
    <div class="why-grid">
      <div class="why-item reveal">
        <span class="num">01</span>
        <?= icon('gem', 30) ?>
        <h4>Curated Portfolio</h4>
        <p>Every listing is vetted for title integrity, design merit and investment quality before it earns the threestack name.</p>
      </div>
      <div class="why-item reveal">
        <span class="num">02</span>
        <?= icon('shield', 30) ?>
        <h4>Discreet & Secure</h4>
        <p>Off-market access, confidential negotiations and documentation handled with absolute discretion.</p>
      </div>
      <div class="why-item reveal">
        <span class="num">03</span>
        <?= icon('award', 30) ?>
        <h4>Award-Level Service</h4>
        <p>Dedicated senior consultants — never call centers — from first inquiry through turnover and beyond.</p>
      </div>
      <div class="why-item reveal">
        <span class="num">04</span>
        <?= icon('trend', 30) ?>
        <h4>Investment Intelligence</h4>
        <p>Data-led guidance on appreciation, rental yield and district trajectories to protect and grow your capital.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ AGENTS ============ -->
<section>
  <div class="wrap">
    <div class="sec-head">
      <span class="eyebrow">Meet the Team</span>
      <h2>Our Consultants</h2>
      <a class="more" href="<?= url('agents.php') ?>">All Consultants</a>
      <p>Licensed professionals with deep specializations across the country's premier addresses.</p>
    </div>
    <div class="agent-grid">
      <?php foreach ($agents as $a): ?>
      <div class="agent-card reveal">
        <a class="ph" href="<?= url('agent.php?id=' . $a['id']) ?>"><img src="<?= e($a['photo'] ? url($a['photo']) : asset('img/no-image.svg')) ?>" alt="<?= e($a['name']) ?>" loading="lazy"></a>
        <h4><a href="<?= url('agent.php?id=' . $a['id']) ?>"><?= e($a['name']) ?></a></h4>
        <span class="ttl"><?= e($a['title']) ?></span>
        <p class="spec"><?= e($a['specialization']) ?></p>
        <div class="links">
          <a href="<?= url('agent.php?id=' . $a['id']) ?>" title="View profile"><?= icon('user') ?></a>
          <?php if ($a['email']): ?><a href="mailto:<?= e($a['email']) ?>" title="Email"><?= icon('mail') ?></a><?php endif; ?>
          <?php if ($a['phone']): ?><a href="tel:<?= e(preg_replace('/\s+/', '', $a['phone'])) ?>" title="Call"><?= icon('phone') ?></a><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ TESTIMONIALS ============ -->
<section class="band" style="background:var(--bg-2);color:var(--ink)">
  <div class="wrap">
    <div class="sec-head center">
      <span class="eyebrow">Client Stories</span>
      <h2 style="color:var(--ink)">Trusted by the Discerning</h2>
    </div>
    <div class="testi">
      <?php foreach (array_slice($testis, 0, 3) as $t): ?>
      <div class="testi-card reveal">
        <span class="q">”</span>
        <div class="stars"><?= str_repeat('★', (int)$t['rating']) ?><?= str_repeat('☆', 5 - (int)$t['rating']) ?></div>
        <p><?= e($t['message']) ?></p>
        <div class="who">
          <span class="ava"><?= e(initials($t['name'])) ?></span>
          <div><b><?= e($t['name']) ?></b><span><?= e($t['role']) ?></span></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ CTA ============ -->
<section class="cta">
  <div class="bg"><img src="<?= url('uploads/properties/prop-15.jpg') ?>" alt="" loading="lazy"></div>
  <div class="wrap">
    <span class="eyebrow">Begin Your Journey</span>
    <h2>Your extraordinary address<br>is waiting.</h2>
    <p>Schedule a private viewing with one of our senior consultants, or tell us what you're looking for — we'll curate a shortlist for you.</p>
    <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap">
      <a class="btn btn-gold" href="<?= url('properties.php') ?>">Browse Properties</a>
      <a class="btn btn-light" href="<?= url('contact.php') ?>">Speak to a Consultant</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
