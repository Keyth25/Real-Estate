<footer class="footer">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <a class="logo" href="<?= url('index.php') ?>"><span class="mark">T</span><span><?= e(setting('site_name', 'threestack')) ?></span></a>
        <p><?= e(setting('tagline')) ?> The Philippines' most trusted curator of exceptional residences.</p>
        <div class="foot-soc">
          <?php foreach (['facebook'=>'fb','instagram'=>'ig','linkedin'=>'li','twitter'=>'tw'] as $k=>$ic):
            $u = setting($k); if(!$u) continue; ?>
            <a href="<?= e($u) ?>" target="_blank" rel="noopener" aria-label="<?= e($k) ?>"><?= icon($ic) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div>
        <h5>Explore</h5>
        <ul>
          <li><a href="<?= url('properties.php') ?>">All Properties</a></li>
          <li><a href="<?= url('properties.php?featured=1') ?>">Featured Collection</a></li>
          <li><a href="<?= url('properties.php?type=House') ?>">Houses & Estates</a></li>
          <li><a href="<?= url('properties.php?type=Condominium') ?>">Condominiums</a></li>
          <li><a href="<?= url('properties.php?type=Penthouse') ?>">Penthouses</a></li>
        </ul>
      </div>
      <div>
        <h5>Company</h5>
        <ul>
          <li><a href="<?= url('about.php') ?>">About Us</a></li>
          <li><a href="<?= url('agents.php') ?>">Our Consultants</a></li>
          <li><a href="<?= url('guide.php') ?>">Buying Guide</a></li>
          <li><a href="<?= url('mortgage.php') ?>">Mortgage Calculator</a></li>
          <li><a href="<?= url('contact.php') ?>">Contact</a></li>
          <li><a href="<?= url('login.php') ?>">Staff Login</a></li>
        </ul>
      </div>
      <div>
        <h5>Contact</h5>
        <ul class="foot-contact">
          <li><?= icon('pin') ?><span><?= e(setting('office_address')) ?></span></li>
          <li><?= icon('phone') ?><span><?= e(setting('contact_phone')) ?><br><?= e(setting('contact_mobile')) ?></span></li>
          <li><?= icon('mail') ?><span><?= e(setting('contact_email')) ?></span></li>
          <li><?= icon('clock') ?><span><?= e(setting('office_hours')) ?></span></li>
        </ul>
      </div>
    </div>
    <div class="foot-bar">
      <span>© <?= date('Y') ?> <?= e(setting('site_name', 'threestack')) ?>. All rights reserved.</span>
      <span>DRE Licensed Real Estate Broker · PRC License No. 0123456</span>
    </div>
  </div>
</footer>

<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
