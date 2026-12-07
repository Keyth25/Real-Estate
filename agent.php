<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$id = (int)($_GET['id'] ?? 0);
$agent = get_salesperson($id);
$pdo = db();

if (!$agent || $agent['status'] !== 'active') {
    http_response_code(404);
    $pageTitle = 'Agent Not Found'; $bodyClass = 'inner-page';
    include __DIR__ . '/includes/public_header.php';
    echo '<section style="padding-top:200px"><div class="wrap"><div class="empty"><h3>Consultant not found</h3><p>This profile may no longer be available.</p><a class="btn" href="' . url('agents.php') . '">Meet the Team</a></div></div></section>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}

$props = $pdo->prepare("SELECT p.*, s.name AS sp_name, s.photo AS sp_photo,
        (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) AS primary_image
        FROM properties p LEFT JOIN salespersons s ON s.id=p.salesperson_id
        WHERE p.salesperson_id=? AND p.published=1 ORDER BY p.featured DESC, p.created_at DESC");
$props->execute([$id]);
$listings = $props->fetchAll();

$availProps = $pdo->query("SELECT id,name,city FROM properties WHERE published=1 AND status='Available' ORDER BY name")->fetchAll();

$pageTitle = $agent['name'] . ' — ' . $agent['title'];
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/prop-08.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><a href="<?= url('agents.php') ?>">Agents</a><span class="sep">/</span><span><?= e($agent['name']) ?></span></div>
  </div>
</div>

<section style="padding-top:0;margin-top:-70px;position:relative;z-index:5">
  <div class="wrap">
    <div class="pd-grid">
      <div>
        <div class="side-card" style="display:flex;gap:26px;align-items:flex-start;flex-wrap:wrap">
          <img src="<?= e($agent['photo'] ? url($agent['photo']) : asset('img/no-image.svg')) ?>" alt="<?= e($agent['name']) ?>" style="width:150px;height:170px;object-fit:cover">
          <div style="flex:1;min-width:240px">
            <h2 style="margin-bottom:4px"><?= e($agent['name']) ?></h2>
            <span class="prop-type" style="font-size:12px"><?= e($agent['title']) ?></span>
            <p style="margin-top:14px;color:var(--ink-2);font-weight:300"><?= e($agent['bio']) ?></p>
            <div class="prop-specs" style="border-top:0;margin-top:14px;padding-top:0">
              <span><?= icon('award', 15) ?><?= (int)$agent['experience_years'] ?> yrs experience</span>
              <span><?= icon('gem', 15) ?><?= e($agent['specialization']) ?></span>
              <span><?= icon('home', 15) ?><?= count($listings) ?> active listing<?= count($listings) === 1 ? '' : 's' ?></span>
            </div>
          </div>
        </div>

        <div class="pd-sec" style="margin-top:44px">
          <h3>Current Listings</h3>
          <?php if (!$listings): ?>
            <p style="color:var(--muted)">No active listings at the moment — contact <?= e(explode(' ', $agent['name'])[0]) ?> for off-market opportunities.</p>
          <?php else: ?>
          <div class="prop-grid" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
            <?php foreach ($listings as $p) include __DIR__ . '/includes/property_card.php'; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <aside>
        <div class="side-card">
          <h4>Contact <?= e(explode(' ', $agent['name'])[0]) ?></h4>
          <div class="contact-lines" style="margin-bottom:16px">
            <?php if ($agent['phone']): ?><div><?= icon('phone', 14) ?><a href="tel:<?= e(preg_replace('/\s+/', '', $agent['phone'])) ?>"><?= e($agent['phone']) ?></a></div><?php endif; ?>
            <?php if ($agent['email']): ?><div><?= icon('mail', 14) ?><a href="mailto:<?= e($agent['email']) ?>"><?= e($agent['email']) ?></a></div><?php endif; ?>
          </div>
          <div class="foot-soc" style="margin:0 0 18px">
            <?php foreach (['facebook'=>'fb','instagram'=>'ig','linkedin'=>'li','twitter'=>'tw'] as $k=>$ic): if (empty($agent[$k])) continue; ?>
              <a href="<?= e($agent[$k]) ?>" target="_blank" rel="noopener" style="border-color:var(--line);color:var(--ink)"><?= icon($ic) ?></a>
            <?php endforeach; ?>
          </div>
          <div class="stack">
            <button class="btn btn-gold btn-block" data-modal="agentInq"><?= icon('msg', 15) ?> Send Inquiry</button>
            <button class="btn btn-block" data-modal="agentViewing"><?= icon('calendar', 15) ?> Request a Viewing</button>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- Agent inquiry modal -->
<div class="modal-back" id="agentInq">
  <div class="modal">
    <button class="x" data-close="agentInq">✕</button>
    <h3>Send an Inquiry</h3>
    <p class="sub">Directly to <?= e($agent['name']) ?></p>
    <div class="form-feedback"></div>
    <form class="ajax-form" method="post" action="<?= url('api/inquiry.php') ?>">
      <?= csrf_field() ?>
      <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
      <input type="hidden" name="salesperson_id" value="<?= (int)$agent['id'] ?>">
      <input type="hidden" name="subject" value="Inquiry for <?= e($agent['name']) ?>">
      <div class="form-grid">
        <div class="fld"><label>Full Name <i>*</i></label><input type="text" name="name" required maxlength="150"><span class="err"></span></div>
        <div class="fld"><label>Contact Number</label><input type="tel" name="phone" maxlength="40"><span class="err"></span></div>
        <div class="fld full"><label>Email Address <i>*</i></label><input type="email" name="email" required maxlength="190"><span class="err"></span></div>
        <div class="fld full"><label>Message <i>*</i></label><textarea name="message" required maxlength="2000" placeholder="Hi <?= e(explode(' ', $agent['name'])[0]) ?>, I'm looking for…"></textarea><span class="err"></span></div>
      </div>
      <button class="btn btn-block" type="submit" style="margin-top:20px">Send Inquiry</button>
    </form>
  </div>
</div>

<!-- Agent viewing modal -->
<div class="modal-back" id="agentViewing">
  <div class="modal">
    <button class="x" data-close="agentViewing">✕</button>
    <h3>Request a Viewing</h3>
    <p class="sub">Choose a property and preferred schedule.</p>
    <div class="form-feedback"></div>
    <form class="ajax-form" method="post" action="<?= url('api/viewing.php') ?>">
      <?= csrf_field() ?>
      <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
      <div class="form-grid">
        <div class="fld full"><label>Property <i>*</i></label>
          <select name="property_id" required>
            <?php foreach ($availProps as $ap): ?><option value="<?= (int)$ap['id'] ?>"><?= e($ap['name']) ?> — <?= e($ap['city']) ?></option><?php endforeach; ?>
          </select><span class="err"></span>
        </div>
        <div class="fld"><label>Preferred Date <i>*</i></label><input type="date" name="preferred_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required><span class="err"></span></div>
        <div class="fld"><label>Preferred Time <i>*</i></label>
          <select name="preferred_time" required>
            <option value="09:00 AM">9:00 AM</option><option value="10:30 AM">10:30 AM</option>
            <option value="01:00 PM">1:00 PM</option><option value="02:30 PM">2:30 PM</option><option value="04:30 PM">4:30 PM</option>
          </select><span class="err"></span></div>
        <div class="fld"><label>Full Name <i>*</i></label><input type="text" name="customer_name" required maxlength="150"><span class="err"></span></div>
        <div class="fld"><label>Contact Number <i>*</i></label><input type="tel" name="customer_phone" required maxlength="40"><span class="err"></span></div>
        <div class="fld full"><label>Email Address <i>*</i></label><input type="email" name="customer_email" required maxlength="190"><span class="err"></span></div>
        <div class="fld full"><label>Message / Requests</label><textarea name="message" maxlength="1000"></textarea><span class="err"></span></div>
      </div>
      <button class="btn btn-gold btn-block" type="submit" style="margin-top:20px">Submit Viewing Request</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
