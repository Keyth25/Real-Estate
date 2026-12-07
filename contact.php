<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$pdo = db();
$props  = $pdo->query("SELECT id,name,city FROM properties WHERE published=1 ORDER BY name")->fetchAll();
$agents = $pdo->query("SELECT id,name,title FROM salespersons WHERE status='active' ORDER BY name")->fetchAll();

$pageTitle = 'Contact Us';
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/prop-11.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><span>Contact</span></div>
    <h1>Let's Talk Property</h1>
    <p>Whether buying, selling or investing — a senior consultant will respond within one business day.</p>
  </div>
</div>

<section>
  <div class="wrap">
    <div class="contact-grid">
      <!-- ============ INFO ============ -->
      <div class="contact-info">
        <div class="sec-head"><span class="eyebrow">Get in Touch</span><h2>Contact Information</h2></div>
        <div class="ci"><?= icon('pin', 20) ?><div><b>Visit Our Showroom</b><?= e(setting('office_address')) ?><br><small><?= e(setting('office_hours')) ?></small></div></div>
        <div class="ci"><?= icon('phone', 20) ?><div><b>Call Us</b><?= e(setting('contact_phone')) ?><br><small><?= e(setting('contact_mobile')) ?></small></div></div>
        <div class="ci"><?= icon('mail', 20) ?><div><b>Email Us</b><?= e(setting('contact_email')) ?><br><small>We reply within one business day</small></div></div>
        <div class="ci" style="border-bottom:0"><?= icon('globe', 20) ?><div><b>Follow Us</b>
          <div class="foot-soc" style="margin-top:10px">
            <?php foreach (['facebook'=>'fb','instagram'=>'ig','linkedin'=>'li','twitter'=>'tw'] as $k=>$ic): $u = setting($k); if(!$u) continue; ?>
              <a href="<?= e($u) ?>" target="_blank" rel="noopener" style="border-color:var(--line);color:var(--ink)"><?= icon($ic) ?></a>
            <?php endforeach; ?>
          </div>
        </div></div>
        <iframe class="map-frame" style="margin-top:20px" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
          src="https://www.google.com/maps?q=<?= urlencode(setting('office_address')) ?>&output=embed"></iframe>
      </div>

      <!-- ============ FORM ============ -->
      <div class="side-card" style="padding:clamp(26px,3.4vw,44px);margin:0">
        <h3 style="font-size:28px;margin-bottom:6px">Send Us a Message</h3>
        <p style="color:var(--muted);font-size:14px;margin-bottom:26px">All fields marked <i style="color:var(--danger)">*</i> are required.</p>
        <div class="form-feedback"></div>
        <form class="ajax-form" method="post" action="<?= url('api/inquiry.php') ?>">
          <?= csrf_field() ?>
          <input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
          <div class="form-grid">
            <div class="fld"><label>Full Name <i>*</i></label><input type="text" name="name" required maxlength="150"><span class="err"></span></div>
            <div class="fld"><label>Contact Number</label><input type="tel" name="phone" maxlength="40" placeholder="+63 9xx xxx xxxx"><span class="err"></span></div>
            <div class="fld full"><label>Email Address <i>*</i></label><input type="email" name="email" required maxlength="190"><span class="err"></span></div>
            <div class="fld"><label>Subject <i>*</i></label>
              <select name="subject" required>
                <option value="">Choose a topic…</option>
                <option>Buying a property</option>
                <option>Selling a property</option>
                <option>Investment advisory</option>
                <option>Schedule a consultation</option>
                <option>General inquiry</option>
              </select><span class="err"></span>
            </div>
            <div class="fld"><label>Preferred Consultant</label>
              <select name="salesperson_id">
                <option value="">No preference</option>
                <?php foreach ($agents as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?> — <?= e($a['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="fld full"><label>Related Property</label>
              <select name="property_id">
                <option value="">None / General</option>
                <?php foreach ($props as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> — <?= e($p['city']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="fld full"><label>Your Message <i>*</i></label><textarea name="message" required maxlength="2000" placeholder="Tell us what you're looking for…"></textarea><span class="err"></span></div>
          </div>
          <button class="btn btn-gold btn-block" type="submit" style="margin-top:22px"><?= icon('send', 15) ?> Send Message</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
