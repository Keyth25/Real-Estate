<?php /** Property card — expects $p (property row incl. primary_image, optional sp_name/sp_photo) */ ?>
<article class="prop-card reveal">
  <a class="prop-media" href="<?= url('property.php?id=' . $p['id']) ?>">
    <img src="<?= e(property_primary_image($p)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    <span class="prop-badges">
      <?php if (!empty($p['featured'])): ?><span class="badge gold">Featured</span><?php endif; ?>
      <?php if ($p['status'] !== 'Available'): ?><span class="badge st-<?= strtolower($p['status']) ?>"><?= e($p['status']) ?></span><?php endif; ?>
    </span>
    <span class="prop-price"><?= money_short($p['price']) ?></span>
  </a>
  <div class="prop-body">
    <span class="prop-type"><?= e($p['type']) ?> · <?= e($p['city']) ?></span>
    <h3 class="prop-name"><a href="<?= url('property.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a></h3>
    <span class="prop-loc"><?= icon('pin', 13) ?><?= e($p['address']) ?></span>
    <div class="prop-specs">
      <span><?= icon('bed', 15) ?><?= (int)$p['bedrooms'] ?> Beds</span>
      <span><?= icon('bath', 15) ?><?= (int)$p['bathrooms'] ?> Baths</span>
      <?php if ($p['floor_area']): ?><span><?= icon('ruler', 15) ?><?= area_fmt($p['floor_area']) ?></span><?php endif; ?>
      <?php if ($p['lot_area']): ?><span><?= icon('map', 15) ?>Lot <?= area_fmt($p['lot_area']) ?></span><?php endif; ?>
    </div>
    <?php if (!empty($p['sp_name'])): ?>
    <div class="prop-foot">
      <span class="prop-agent">
        <?php if (!empty($p['sp_photo'])): ?><img src="<?= url($p['sp_photo']) ?>" alt=""><?php else: ?><span class="ava"><?= e(initials($p['sp_name'])) ?></span><?php endif; ?>
        <?= e($p['sp_name']) ?>
      </span>
      <a class="link-arrow" href="<?= url('property.php?id=' . $p['id']) ?>">View</a>
    </div>
    <?php endif; ?>
  </div>
</article>
