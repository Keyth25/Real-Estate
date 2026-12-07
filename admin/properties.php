<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();

/* ---------- Actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? '';
    $pid = (int)($_POST['id'] ?? 0);

    if ($act === 'delete' && $pid) {
        // remove image files then row (cascade removes db rows)
        foreach (get_property_images($pid) as $im) {
            $f = ROOT_PATH . '/' . $im['image_path'];
            if (is_file($f)) @unlink($f);
        }
        $pdo->prepare('DELETE FROM properties WHERE id = ?')->execute([$pid]);
        log_activity('property_deleted', "Deleted property #$pid");
        flash('Property deleted.', 'success');
    } elseif ($pid && $act === 'toggle_featured') {
        $pdo->prepare('UPDATE properties SET featured = 1 - featured WHERE id = ?')->execute([$pid]);
        flash('Featured flag updated.');
    } elseif ($pid && $act === 'toggle_published') {
        $pdo->prepare('UPDATE properties SET published = 1 - published WHERE id = ?')->execute([$pid]);
        log_activity('property_toggled', "Toggled publish state of property #$pid");
        flash('Publish state updated.');
    } elseif ($pid && $act === 'status') {
        $st = in_array($_POST['status'] ?? '', ['Available','Reserved','Sold'], true) ? $_POST['status'] : null;
        if ($st) { $pdo->prepare('UPDATE properties SET status=? WHERE id=?')->execute([$st,$pid]); flash("Status updated to $st."); }
    }
    redirect('admin/properties.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

/* ---------- Filters ---------- */
$q      = clean($_GET['q'] ?? '', 100);
$status = clean($_GET['status'] ?? '', 20);
$type   = clean($_GET['type'] ?? '', 40);
$agent  = (int)($_GET['agent'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));

$where = ['1=1']; $params = [];
if ($q !== '')   { $where[] = '(p.name LIKE ? OR p.address LIKE ? OR p.city LIKE ?)'; $l="%$q%"; array_push($params,$l,$l,$l); }
if ($status)     { $where[] = 'p.status = ?'; $params[] = $status; }
if ($type)       { $where[] = 'p.type = ?'; $params[] = $type; }
if ($agent)      { $where[] = 'p.salesperson_id = ?'; $params[] = $agent; }
$w = implode(' AND ', $where);

$cs = $pdo->prepare("SELECT COUNT(*) c FROM properties p WHERE $w");
$cs->execute($params);
$pg = paginate((int)$cs->fetch()['c'], 12, $page);

$st = $pdo->prepare("SELECT p.*, s.name AS sp_name,
    (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) img,
    (SELECT COUNT(*) FROM property_images pi2 WHERE pi2.property_id=p.id) imgs
    FROM properties p LEFT JOIN salespersons s ON s.id=p.salesperson_id
    WHERE $w ORDER BY p.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$types  = $pdo->query("SELECT DISTINCT type FROM properties ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
$agents = $pdo->query("SELECT id,name FROM salespersons ORDER BY name")->fetchAll();
$baseQ = $_GET; unset($baseQ['page']);
$baseQuery = url('admin/properties.php') . ($baseQ ? '?' . http_build_query($baseQ) : '');

$admTitle = 'Properties'; $active = 'properties';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="card">
  <div class="card-h">
    <div><h3>Property Listings</h3><div class="sub"><?= $pg['total'] ?> properties total</div></div>
    <a class="btn" href="<?= url('admin/property-form.php') ?>"><?= icon('plus', 15) ?> Add Property</a>
  </div>
  <form class="filter-bar" method="get">
    <input class="grow" type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, address, city…">
    <select name="status">
      <option value="">Any Status</option>
      <?php foreach (['Available','Reserved','Sold'] as $s): ?><option <?= $status===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
    </select>
    <select name="type">
      <option value="">Any Type</option>
      <?php foreach ($types as $t): ?><option <?= $type===$t?'selected':'' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
    <select name="agent">
      <option value="">Any Consultant</option>
      <?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= $agent===$a['id']?'selected':'' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="tb-btn primary" type="submit">Filter</button>
    <a class="tb-btn" href="<?= url('admin/properties.php') ?>">Reset</a>
  </form>

  <div class="tbl-wrap"><table class="tbl">
    <thead><tr>
      <th style="width:64px"></th><th>Property</th><th>Price</th><th>Specs</th><th>Consultant</th><th>Status</th><th>Flags</th><th>Views</th><th style="text-align:right">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><img class="t-img" src="<?= e($r['img'] ? url($r['img']) : asset('img/no-image.svg')) ?>" alt=""></td>
      <td>
        <div class="t-name"><a href="<?= url('property.php?id=' . $r['id']) ?>" target="_blank"><?= e($r['name']) ?></a></div>
        <div class="t-sub"><?= e($r['type']) ?> · <?= e($r['city']) ?> · <?= (int)$r['imgs'] ?> photos</div>
      </td>
      <td><b><?= money_short($r['price']) ?></b></td>
      <td><div class="t-sub"><?= (int)$r['bedrooms'] ?>bd · <?= (int)$r['bathrooms'] ?>ba · <?= $r['floor_area'] ? number_format($r['floor_area'],0).'sqm' : '—' ?></div></td>
      <td><div class="t-sub"><?= e($r['sp_name'] ?? '—') ?></div></td>
      <td>
        <form method="post" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <select name="status" onchange="this.form.submit()" class="st <?= status_class($r['status']) ?>" style="border:0;cursor:pointer">
            <?php foreach (['Available','Reserved','Sold'] as $s): ?><option <?= $r['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
          </select>
        </form>
      </td>
      <td>
        <?php if ($r['featured']): ?><span class="st st-featured">Featured</span><?php endif; ?>
        <?php if (!$r['published']): ?><span class="st st-unpublished">Hidden</span><?php endif; ?>
      </td>
      <td><div class="t-sub"><?= number_format($r['views']) ?></div></td>
      <td>
        <div class="row-actions">
          <a class="icon-btn" href="<?= url('property.php?id=' . $r['id']) ?>" target="_blank" title="View on site"><?= icon('eye', 14) ?></a>
          <a class="icon-btn" href="<?= url('admin/property-form.php?id=' . $r['id']) ?>" title="Edit"><?= icon('edit', 14) ?></a>
          <form method="post" style="display:inline" title="Toggle featured">
            <?= csrf_field() ?><input type="hidden" name="act" value="toggle_featured"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn" title="Toggle featured"><?= icon('star', 14) ?></button>
          </form>
          <form method="post" style="display:inline">
            <?= csrf_field() ?><input type="hidden" name="act" value="toggle_published"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn" title="Publish/Unpublish"><?= icon($r['published'] ? 'eye' : 'x', 14) ?></button>
          </form>
          <form method="post" style="display:inline" data-confirm="Delete <?= e($r['name']) ?> permanently? This cannot be undone.">
            <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn danger" title="Delete"><?= icon('trash', 14) ?></button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="9" style="text-align:center;color:var(--adm-muted);padding:40px">No properties match your filters. <a href="<?= url('admin/property-form.php') ?>" style="color:var(--adm-gold)">Add the first one →</a></td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <div style="padding:18px"><?= page_links($pg, $baseQuery) ?></div>
</div>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
