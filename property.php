<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = db();

$prop = get_property($id);
if (!$prop || !$prop['published']) {
    http_response_code(404);
    $pageTitle = 'Property Not Found';
    $bodyClass = 'inner-page';
    include __DIR__ . '/includes/public_header.php';
    echo '<section style="padding-top:200px"><div class="wrap"><div class="empty"><h3>Property not found</h3><p>This listing may have been removed or unpublished.</p><a class="btn" href="' . url('properties.php') . '">Browse Properties</a></div></div></section>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}

// View counter
$pdo->prepare('UPDATE properties SET views = views + 1 WHERE id = ?')->execute([$id]);

$images   = get_property_images($id);
$amenList = get_property_amenities($id);
$features = array_filter(array_map('trim', explode('|', (string)$prop['features'])));

// Similar properties: same type or city, excluding self
$sim = $pdo->prepare("SELECT p.*, s.name AS sp_name, s.photo AS sp_photo,
        (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) AS primary_image
        FROM properties p LEFT JOIN salespersons s ON s.id=p.salesperson_id
        WHERE p.published=1 AND p.id<>? AND (p.type=? OR p.city=?) ORDER BY (p.type=?) DESC, ABS(p.price-?) ASC LIMIT 3");
$sim->execute([$id, $prop['type'], $prop['city'], $prop['type'], $prop['price']]);
$similar = $sim->fetchAll();

// All properties for the viewing-request selector
$allProps = $pdo->query("SELECT id, name, city FROM properties WHERE published=1 AND status='Available' ORDER BY name")->fetchAll();

$photosJson = [];
foreach ($images as $im) $photosJson[] = ['src' => url($im['image_path']), 'alt' => $prop['name']];
if (!$photosJson) $photosJson[] = ['src' => asset('img/no-image.svg'), 'alt' => $prop['name']];

// YouTube embed
$embedUrl = null;
if ($prop['video_url']) {
    if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([\w-]{6,})#', $prop['video_url'], $m))
        $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
    elseif (str_contains($prop['video_url'], 'vimeo.com/'))
        $embedUrl = 'https://player.vimeo.com/video/' . basename(parse_url($prop['video_url'], PHP_URL_PATH));
}

$pageTitle = $prop['name'];
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<section style="padding-top:130px;padding-bottom:0">
  <div class="wrap">
    <div class="pd-top">
      <div>
        <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><a href="<?= url('properties.php') ?>">Properties</a><span class="sep">/</span><span><?= e($prop['name']) ?></span></div>
        <h1 style="font-size:clamp(1.9rem,3.6vw,3rem)"><?= e($prop['name']) ?></h1>
        <p class="prop-loc" style="font-size:15px;margin-top:6px"><?= icon('pin', 15) ?><?= e($prop['address']) ?>, <?= e($prop['city']) ?></p>
      </div>
      <div style="text-align:right">
        <div class="pd-price"><?= money($prop['price']) ?></div>
        <div style="margin-top:8px">
          <span class="st <?= status_class($prop['status']) ?>"><?= e($prop['status']) ?></span>
          <?php if ($prop['featured']): ?><span class="st" style="background:var(--gold-soft);color:var(--gold)">Featured</span><?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ============ GALLERY ============ -->
    <div class="gallery">
      <div class="gal-main" data-lb="0"><img src="<?= e($photosJson[0]['src']) ?>" alt="<?= e($prop['name']) ?>"></div>
      <div class="gal-side">
        <?php for ($i = 1; $i <= 2; $i++): ?>
          <?php if (isset($photosJson[$i])): ?>
          <div class="gal-thumb" data-lb="<?= $i ?>">
            <img src="<?= e($photosJson[$i]['src']) ?>" alt="">
            <?php if ($i === 2 && count($photosJson) > 3): ?><span class="more-ov">+<?= count($photosJson) - 2 ?> Photos</span><?php endif; ?>
          </div>
          <?php endif; ?>
        <?php endfor; ?>
        <?php if (count($photosJson) === 1): ?>
          <div class="gal-thumb" data-lb="0"><img src="<?= e($photosJson[0]['src']) ?>" alt=""></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="spec-strip">
      <div class="spec"><?= icon('bed', 20) ?><b><?= (int)$prop['bedrooms'] ?></b><span>Bedrooms</span></div>
      <div class="spec"><?= icon('bath', 20) ?><b><?= (int)$prop['bathrooms'] ?></b><span>Bathrooms</span></div>
      <div class="spec"><?= icon('ruler', 20) ?><b><?= $prop['floor_area'] ? number_format($prop['floor_area'], 0) : '—' ?></b><span>Floor SQM</span></div>
      <div class="spec"><?= icon('map', 20) ?><b><?= $prop['lot_area'] ? number_format($prop['lot_area'], 0) : '—' ?></b><span>Lot SQM</span></div>
      <div class="spec"><?= icon('home', 20) ?><b><?= e($prop['type']) ?></b><span>Type</span></div>
      <div class="spec"><?= icon('eye', 20) ?><b><?= number_format($prop['views']) ?></b><span>Views</span></div>
    </div>

    <div class="pd-grid">
      <div>
        <div class="pd-sec">
          <h3>About This Property</h3>
          <p><?= e($prop['description']) ?></p>
        </div>

        <?php if ($features): ?>
        <div class="pd-sec">
          <h3>Property Features</h3>
          <ul class="feat-list">
            <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <?php if ($amenList): ?>
        <div class="pd-sec">
          <h3>Amenities</h3>
          <div class="amen-grid">
            <?php foreach ($amenList as $am): ?><div class="amen"><?= icon('check', 17) ?><?= e($am['name']) ?></div><?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($embedUrl): ?>
        <div class="pd-sec">
          <h3>Video Tour</h3>
          <iframe class="video-frame" src="<?= e($embedUrl) ?>" allowfullscreen loading="lazy" title="Property video"></iframe>
        </div>
        <?php endif; ?>

        <div class="pd-sec">
          <h3>Location</h3>
          <iframe class="map-frame" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://www.google.com/maps?q=<?= urlencode($prop['address'] . ', ' . $prop['city'] . ', Philippines') ?>&output=embed"></iframe>
        </div>
      </div>

      <!-- ============ SIDEBAR ============ -->
      <aside>
        <?php if ($prop['sp_name']): ?>
        <div class="side-card">
          <div class="agent-row">
            <?php if ($prop['sp_photo']): ?><img src="<?= url($prop['sp_photo']) ?>" alt="<?= e($prop['sp_name']) ?>">
            <?php else: ?><span class="ava"><?= e(initials($prop['sp_name'])) ?></span><?php endif; ?>
            <div><b><?= e($prop['sp_name']) ?></b><span><?= e($prop['sp_title']) ?></span></div>
          </div>
          <div class="contact-lines">
            <?php if ($prop['sp_phone']): ?><div><?= icon('phone', 14) ?><?= e($prop['sp_phone']) ?></div><?php endif; ?>
            <?php if ($prop['sp_email']): ?><div><?= icon('mail', 14) ?><?= e($prop['sp_email']) ?></div><?php endif; ?>
          </div>
          <div class="stack">
            <?php if ($prop['status'] === 'Available'): ?>
            <button class="btn btn-gold btn-block" data-viewing="<?= (int)$prop['id'] ?>"><?= icon('calendar', 15) ?> Request a Viewing</button>
            <?php endif; ?>
            <button class="btn btn-block" data-modal="inquireModal"><?= icon('msg', 15) ?> Inquire About This Property</button>
            <a class="btn btn-ghost btn-block" href="<?= url('agent.php?id=' . $prop['salesperson_id']) ?>"><?= icon('user', 15) ?> View Agent Profile</a>
          </div>
        </div>
        <?php endif; ?>

        <!-- Mini mortgage widget -->
        <div class="side-card mini-calc">
          <h4>Monthly Payment Estimate</h4>
          <label>Down Payment %</label>
          <input type="range" class="slider" id="mcDp" min="0" max="90" value="20" step="5">
          <div class="row"><span>Down payment</span><b id="mcDpVal">20%</b></div>
          <label style="margin-top:10px">Interest Rate % / yr</label>
          <input type="number" id="mcRate" value="7" step="0.25" min="0" max="30">
          <label>Loan Term (years)</label>
          <input type="number" id="mcTerm" value="20" step="1" min="1" max="35">
          <div class="row"><span>Loan amount</span><b id="mcLoan">—</b></div>
          <div class="row"><span>Down payment</span><b id="mcDpAmt">—</b></div>
          <div class="row big"><span>Monthly payment</span><b id="mcMonthly">—</b></div>
          <a class="link-arrow" href="<?= url('mortgage.php?price=' . urlencode($prop['price'])) ?>" style="margin-top:14px">Full calculator</a>
          <p class="fine">Estimates only — not an official loan offer. Rates are indicative.</p>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- ============ SIMILAR ============ -->
<?php if ($similar): ?>
<section style="padding-top:20px">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">You May Also Like</span><h2>Similar Properties</h2></div>
    <div class="prop-grid">
      <?php foreach ($similar as $p) include __DIR__ . '/includes/property_card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ VIEWING MODAL ============ -->
<div class="modal-back" id="viewingModal">
  <div class="modal">
    <button class="x" data-close="viewingModal">✕</button>
    <h3>Request a Viewing</h3>
    <p class="sub">Choose your preferred schedule — our team will confirm within 24 hours.</p>
    <div class="form-feedback"></div>
    <form class="ajax-form" method="post" action="<?= url('api/viewing.php') ?>">
      <?= csrf_field() ?>
      <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off"><!-- honeypot -->
      <div class="form-grid">
        <div class="fld full">
          <label>Property <i>*</i></label>
          <select name="property_id" required>
            <?php foreach ($allProps as $ap): ?><option value="<?= (int)$ap['id'] ?>" <?= $ap['id'] == $prop['id'] ? 'selected' : '' ?>><?= e($ap['name']) ?> — <?= e($ap['city']) ?></option><?php endforeach; ?>
          </select>
          <span class="err"></span>
        </div>
        <div class="fld"><label>Preferred Date <i>*</i></label><input type="date" name="preferred_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required><span class="err"></span></div>
        <div class="fld"><label>Preferred Time <i>*</i></label>
          <select name="preferred_time" required>
            <option value="09:00 AM">9:00 AM</option><option value="10:30 AM">10:30 AM</option>
            <option value="01:00 PM">1:00 PM</option><option value="02:30 PM">2:30 PM</option><option value="04:30 PM">4:30 PM</option>
          </select><span class="err"></span>
        </div>
        <div class="fld"><label>Full Name <i>*</i></label><input type="text" name="customer_name" required maxlength="150"><span class="err"></span></div>
        <div class="fld"><label>Contact Number <i>*</i></label><input type="tel" name="customer_phone" required maxlength="40" placeholder="+63 9xx xxx xxxx"><span class="err"></span></div>
        <div class="fld full"><label>Email Address <i>*</i></label><input type="email" name="customer_email" required maxlength="190"><span class="err"></span></div>
        <div class="fld full"><label>Message / Special Requests</label><textarea name="message" maxlength="1000" placeholder="Anything we should prepare for your visit?"></textarea><span class="err"></span></div>
      </div>
      <button class="btn btn-gold btn-block" type="submit" style="margin-top:20px">Submit Viewing Request</button>
    </form>
  </div>
</div>

<!-- ============ INQUIRE MODAL ============ -->
<div class="modal-back" id="inquireModal">
  <div class="modal">
    <button class="x" data-close="inquireModal">✕</button>
    <h3>Inquire About This Property</h3>
    <p class="sub"><?= e($prop['name']) ?> · <?= e($prop['city']) ?></p>
    <div class="form-feedback"></div>
    <form class="ajax-form" method="post" action="<?= url('api/inquiry.php') ?>">
      <?= csrf_field() ?>
      <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
      <input type="hidden" name="property_id" value="<?= (int)$prop['id'] ?>">
      <input type="hidden" name="salesperson_id" value="<?= (int)$prop['salesperson_id'] ?>">
      <input type="hidden" name="subject" value="Inquiry: <?= e($prop['name']) ?>">
      <div class="form-grid">
        <div class="fld"><label>Full Name <i>*</i></label><input type="text" name="name" required maxlength="150"><span class="err"></span></div>
        <div class="fld"><label>Contact Number</label><input type="tel" name="phone" maxlength="40"><span class="err"></span></div>
        <div class="fld full"><label>Email Address <i>*</i></label><input type="email" name="email" required maxlength="190"><span class="err"></span></div>
        <div class="fld full"><label>Your Message <i>*</i></label><textarea name="message" required maxlength="2000" placeholder="I would like to know more about this property…"></textarea><span class="err"></span></div>
      </div>
      <button class="btn btn-block" type="submit" style="margin-top:20px">Send Inquiry</button>
    </form>
  </div>
</div>

<!-- ============ LIGHTBOX ============ -->
<div class="lightbox" id="lightbox" data-photos='<?= e(json_encode($photosJson)) ?>'>
  <button class="lb-close">✕</button>
  <img src="" alt="">
  <button class="lb-nav lb-prev">‹</button>
  <button class="lb-nav lb-next">›</button>
  <div class="lb-count"></div>
</div>

<script>
/* Mini mortgage calculator */
(function(){
  const price = <?= json_encode((float)$prop['price']) ?>;
  const dp = document.getElementById('mcDp'), rate = document.getElementById('mcRate'), term = document.getElementById('mcTerm');
  if (!dp) return;
  const fmt = n => '₱' + n.toLocaleString('en-PH', {maximumFractionDigits: 0});
  function calc(){
    const dpp = +dp.value, r = (+rate.value || 0)/100/12, n = (+term.value || 1)*12;
    const dpAmt = price * dpp/100, loan = price - dpAmt;
    const m = r === 0 ? loan/n : loan * r * Math.pow(1+r, n) / (Math.pow(1+r, n) - 1);
    document.getElementById('mcDpVal').textContent = dpp + '%';
    document.getElementById('mcDpAmt').textContent = fmt(dpAmt);
    document.getElementById('mcLoan').textContent = fmt(loan);
    document.getElementById('mcMonthly').textContent = fmt(m) + ' /mo';
  }
  [dp, rate, term].forEach(el => el.addEventListener('input', calc));
  calc();
})();
</script>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
