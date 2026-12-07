<?php
require_once __DIR__ . '/../includes/auth.php';
require_salesperson();

$pdo = db();
$sp = my_salesperson();
$spid = (int)$sp['id'];

$q = clean($_GET['q'] ?? '', 100);
$where = ['p.salesperson_id=?']; $params = [$spid];
if ($q) { $where[] = '(p.name LIKE ? OR p.city LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
$w = implode(' AND ', $where);

$st = $pdo->prepare("SELECT p.*,
    (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) img,
    (SELECT COUNT(*) FROM appointments a WHERE a.property_id=p.id AND a.status='Pending') pend,
    (SELECT COUNT(*) FROM inquiries i WHERE i.property_id=p.id AND i.status='New') new_inq
    FROM properties p WHERE $w ORDER BY p.status='Available' DESC, p.views DESC");
$st->execute($params);
$rows = $st->fetchAll();

$admTitle = 'My Properties'; $active = 'properties';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="card">
  <div class="card-h">
    <div><h3>Assigned Listings</h3><div class="sub"><?= count($rows) ?> properties assigned to you — contact the admin to update details</div></div>
  </div>
  <form class="filter-bar" method="get">
    <input class="grow" type="text" name="q" value="<?= e($q) ?>" placeholder="Search your listings…">
    <button class="tb-btn primary" type="submit">Search</button>
    <a class="tb-btn" href="<?= url('portal/properties.php') ?>">Reset</a>
  </form>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th style="width:64px"></th><th>Property</th><th>Price</th><th>Specs</th><th>Status</th><th>Pending</th><th>Views</th><th style="text-align:right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><img class="t-img" src="<?= e($r['img'] ? url($r['img']) : asset('img/no-image.svg')) ?>"></td>
      <td><div class="t-name"><?= e($r['name']) ?></div><div class="t-sub"><?= e($r['type']) ?> · <?= e($r['city']) ?><?= !$r['published'] ? ' · <span style="color:var(--adm-danger)">unpublished</span>' : '' ?></div></td>
      <td><b><?= money_short($r['price']) ?></b></td>
      <td><div class="t-sub"><?= (int)$r['bedrooms'] ?>bd · <?= (int)$r['bathrooms'] ?>ba · <?= $r['floor_area'] ? number_format($r['floor_area'],0).'sqm' : '—' ?></div></td>
      <td><span class="st <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td><div class="t-sub"><?= (int)$r['pend'] ?> viewings · <?= (int)$r['new_inq'] ?> inq.</div></td>
      <td><div class="t-sub"><?= number_format($r['views']) ?></div></td>
      <td><div class="row-actions">
        <a class="icon-btn" href="<?= url('property.php?id=' . $r['id']) ?>" target="_blank" title="View on site"><?= icon('eye', 14) ?></a>
        <a class="icon-btn" href="<?= url('portal/appointments.php?q=' . urlencode($r['name'])) ?>" title="Viewings"><?= icon('calendar', 14) ?></a>
      </div></td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="8" style="text-align:center;color:var(--adm-muted);padding:40px">No properties assigned to you yet.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
