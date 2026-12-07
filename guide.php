<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$pdo = db();
$guides = $pdo->query("SELECT * FROM buying_guides WHERE status='active' ORDER BY sort_order, id")->fetchAll();
$faqs   = $pdo->query("SELECT * FROM faqs WHERE status='active' ORDER BY sort_order, id")->fetchAll();

$pageTitle = 'Buying Guide';
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/prop-06.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><span>Buying Guide</span></div>
    <h1>The Buyer's Guide</h1>
    <p>Everything you need to know about acquiring premium property in the Philippines — from first search to final title transfer.</p>
  </div>
</div>

<section>
  <div class="wrap">
    <div class="guide-layout">
      <!-- ============ TOC ============ -->
      <nav class="guide-nav" id="guideNav">
        <div class="gn-head">Contents</div>
        <?php foreach ($guides as $i => $g): ?>
          <a href="#g<?= (int)$g['id'] ?>" class="<?= $i === 0 ? 'active' : '' ?>"><span style="color:var(--gold);font-family:var(--ff-d);margin-right:8px"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span><?= e($g['title']) ?></a>
        <?php endforeach; ?>
        <?php if ($faqs): ?><a href="#faqs"><span style="color:var(--gold);font-family:var(--ff-d);margin-right:8px"><?= str_pad(count($guides) + 1, 2, '0', STR_PAD_LEFT) ?></span>FAQs</a><?php endif; ?>
      </nav>

      <!-- ============ BODY ============ -->
      <div class="guide-body">
        <?php foreach ($guides as $i => $g): ?>
        <article class="g-sec" id="g<?= (int)$g['id'] ?>">
          <span class="g-num">Chapter <?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
          <h3><?= e($g['title']) ?></h3>
          <?php if ($g['excerpt']): ?><p style="font-family:var(--ff-d);font-size:19px;font-style:italic;color:var(--gold);margin-bottom:14px"><?= e($g['excerpt']) ?></p><?php endif; ?>
          <div class="content"><?= e($g['content']) ?></div>
        </article>
        <?php endforeach; ?>

        <?php if ($faqs): ?>
        <article class="g-sec" id="faqs">
          <span class="g-num">Chapter <?= str_pad(count($guides) + 1, 2, '0', STR_PAD_LEFT) ?></span>
          <h3>Frequently Asked Questions</h3>
          <?php foreach ($faqs as $f): ?>
          <details class="faq">
            <summary><?= e($f['question']) ?></summary>
            <div class="a"><?= e($f['answer']) ?></div>
          </details>
          <?php endforeach; ?>
        </article>
        <?php endif; ?>

        <div class="g-sec" style="text-align:center;background:var(--dark);color:#fff">
          <h3 style="color:#fff">Still Have Questions?</h3>
          <p style="color:rgba(255,255,255,.65);font-weight:300;max-width:420px;margin:10px auto 24px">Our senior consultants answer every inquiry personally — no scripts, no call centers.</p>
          <a class="btn btn-gold" href="<?= url('contact.php') ?>">Ask a Consultant</a>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
/* Scrollspy for guide nav */
(function(){
  const links = document.querySelectorAll('#guideNav a');
  const secs = [];
  links.forEach(a => { const el = document.querySelector(a.getAttribute('href')); if (el) secs.push([a, el]); });
  const spy = () => {
    let cur = secs[0];
    secs.forEach(([a, el]) => { if (el.getBoundingClientRect().top < 160) cur = [a, el]; });
    links.forEach(a => a.classList.remove('active'));
    if (cur) cur[0].classList.add('active');
  };
  window.addEventListener('scroll', spy, { passive: true });
})();
</script>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
