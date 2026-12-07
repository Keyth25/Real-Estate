<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();
$id   = (int)($_GET['id'] ?? 0);
$prop = $id ? get_property($id) : null;
if ($id && !$prop) { flash('Property not found.', 'error'); redirect('admin/properties.php'); }

$errors = [];

/* ---------- Image management actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check() && $id) {
    $act = $_POST['act'] ?? '';
    if ($act === 'del_image') {
        $iid = (int)$_POST['image_id'];
        $s = $pdo->prepare('SELECT image_path FROM property_images WHERE id=? AND property_id=?');
        $s->execute([$iid, $id]); $im = $s->fetch();
        if ($im) {
            $f = ROOT_PATH . '/' . $im['image_path'];
            if (is_file($f)) @unlink($f);
            $pdo->prepare('DELETE FROM property_images WHERE id=?')->execute([$iid]);
        }
        flash('Image removed.');
        redirect('admin/property-form.php?id=' . $id . '#images');
    }
    if ($act === 'primary_image') {
        $iid = (int)$_POST['image_id'];
        $pdo->prepare('UPDATE property_images SET is_primary=0 WHERE property_id=?')->execute([$id]);
        $pdo->prepare('UPDATE property_images SET is_primary=1 WHERE id=? AND property_id=?')->execute([$iid, $id]);
        flash('Primary image updated.');
        redirect('admin/property-form.php?id=' . $id . '#images');
    }
}

/* ---------- Save property ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check() && ($_POST['act'] ?? '') === 'save') {
    $v = [];
    $v['name']        = clean($_POST['name'] ?? '', 190);
    $v['address']     = clean($_POST['address'] ?? '', 255);
    $v['city']        = clean($_POST['city'] ?? '', 120);
    $v['price']       = (float)preg_replace('/[^0-9.]/', '', $_POST['price'] ?? '0');
    $v['type']        = in_array($_POST['type'] ?? '', ['House','Condominium','Penthouse','Townhouse','Lot','Estate','Beach House','Loft'], true) ? $_POST['type'] : 'House';
    $v['status']      = in_array($_POST['status'] ?? '', ['Available','Reserved','Sold'], true) ? $_POST['status'] : 'Available';
    $v['bedrooms']    = min(50, (int)($_POST['bedrooms'] ?? 0));
    $v['bathrooms']   = min(50, (int)($_POST['bathrooms'] ?? 0));
    $v['floor_area']  = $_POST['floor_area'] !== '' ? (float)$_POST['floor_area'] : null;
    $v['lot_area']    = $_POST['lot_area'] !== '' ? (float)$_POST['lot_area'] : null;
    $v['description'] = clean($_POST['description'] ?? '', 8000);
    $v['features']    = clean($_POST['features'] ?? '', 2000);
    $v['video_url']   = clean($_POST['video_url'] ?? '', 255) ?: null;
    $v['salesperson_id'] = (int)($_POST['salesperson_id'] ?? 0) ?: null;
    $v['featured']    = isset($_POST['featured']) ? 1 : 0;
    $v['published']   = isset($_POST['published']) ? 1 : 0;
    $amenIds = array_map('intval', (array)($_POST['amenities'] ?? []));

    if ($v['name'] === '') $errors[] = 'Property name is required.';
    if ($v['address'] === '') $errors[] = 'Address is required.';
    if ($v['city'] === '') $errors[] = 'City is required.';
    if ($v['price'] <= 0) $errors[] = 'Price must be greater than zero.';
    if ($v['video_url'] && !filter_var($v['video_url'], FILTER_VALIDATE_URL)) $errors[] = 'Video URL must be a valid URL.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $v['name']), '-'));
            if ($id) {
                // keep slug stable unless name changed and slug conflicts
                $chk = $pdo->prepare('SELECT id FROM properties WHERE slug=? AND id<>?');
                $chk->execute([$slug, $id]);
                if ($chk->fetch()) $slug .= '-' . $id;
                $sql = 'UPDATE properties SET name=?,slug=?,address=?,city=?,price=?,type=?,status=?,bedrooms=?,bathrooms=?,floor_area=?,lot_area=?,description=?,features=?,video_url=?,salesperson_id=?,featured=?,published=? WHERE id=?';
                $pdo->prepare($sql)->execute([$v['name'],$slug,$v['address'],$v['city'],$v['price'],$v['type'],$v['status'],$v['bedrooms'],$v['bathrooms'],$v['floor_area'],$v['lot_area'],$v['description'],$v['features'],$v['video_url'],$v['salesperson_id'],$v['featured'],$v['published'],$id]);
            } else {
                $base = $slug; $n = 1;
                $chk = $pdo->prepare('SELECT COUNT(*) c FROM properties WHERE slug=?');
                while (true) { $chk->execute([$slug]); if (!$chk->fetch()['c']) break; $slug = $base . '-' . (++$n); }
                $sql = 'INSERT INTO properties (name,slug,address,city,price,type,status,bedrooms,bathrooms,floor_area,lot_area,description,features,video_url,salesperson_id,featured,published) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                $pdo->prepare($sql)->execute([$v['name'],$slug,$v['address'],$v['city'],$v['price'],$v['type'],$v['status'],$v['bedrooms'],$v['bathrooms'],$v['floor_area'],$v['lot_area'],$v['description'],$v['features'],$v['video_url'],$v['salesperson_id'],$v['featured'],$v['published']]);
                $id = (int)$pdo->lastInsertId();
            }

            // Amenities
            $pdo->prepare('DELETE FROM property_amenities WHERE property_id=?')->execute([$id]);
            $pa = $pdo->prepare('INSERT IGNORE INTO property_amenities (property_id,amenity_id) VALUES (?,?)');
            foreach ($amenIds as $a) $pa->execute([$id, $a]);

            // Image uploads
            if (!empty($_FILES['images']['name'][0])) {
                $maxSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0) FROM property_images WHERE property_id=$id")->fetchColumn();
                $hasPrimary = (int)$pdo->query("SELECT COUNT(*) FROM property_images WHERE property_id=$id AND is_primary=1")->fetchColumn() > 0;
                foreach ($_FILES['images']['name'] as $i => $nm) {
                    $file = ['name'=>$nm,'type'=>$_FILES['images']['type'][$i],'tmp_name'=>$_FILES['images']['tmp_name'][$i],'error'=>$_FILES['images']['error'][$i],'size'=>$_FILES['images']['size'][$i]];
                    if ($file['error'] === UPLOAD_ERR_NO_FILE) continue;
                    $path = handle_image_upload($file, 'properties');
                    $maxSort++;
                    $pdo->prepare('INSERT INTO property_images (property_id,image_path,is_primary,sort_order) VALUES (?,?,?,?)')
                        ->execute([$id, $path, $hasPrimary ? 0 : 1, $maxSort]);
                    $hasPrimary = true;
                }
            }
            $pdo->commit();
            log_activity($id && isset($_GET['id']) ? 'property_updated' : 'property_created', ($id ? 'Updated' : 'Created') . " property: {$v['name']}");
            flash('Property saved successfully.');
            redirect('admin/property-form.php?id=' . $id);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Save failed: ' . $e->getMessage();
        }
    }
    $prop = array_merge($prop ?? [], $v);
}

$images  = $id ? get_property_images($id) : [];
$selAmen = $id ? array_column(get_property_amenities($id), 'id') : [];
$allAmen = $pdo->query('SELECT * FROM amenities ORDER BY name')->fetchAll();
$agents  = $pdo->query("SELECT id,name,title FROM salespersons WHERE status='active' ORDER BY name")->fetchAll();
$types   = ['House','Condominium','Penthouse','Townhouse','Lot','Estate','Beach House','Loft'];

function fv(array $prop, string $k, string $d = ''): string {
    return e($prop[$k] ?? $_POST[$k] ?? $d);
}

$admTitle = $id ? 'Edit Property' : 'Add Property'; $active = 'properties';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<?php foreach ($errors as $er): ?><div class="alert err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" id="propForm">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="save">

  <div class="grid-2" style="grid-template-columns:2fr 1fr">
    <div>
      <!-- ============ BASICS ============ -->
      <div class="card">
        <div class="card-h"><h3>Property Details</h3></div>
        <div class="card-b frm-grid">
          <div class="fld full"><label>Property Name <i>*</i></label><input type="text" name="name" value="<?= fv($prop ?? [], 'name') ?>" required maxlength="190"></div>
          <div class="fld" style="grid-column:span 1"><label>Street Address <i>*</i></label><input type="text" name="address" value="<?= fv($prop ?? [], 'address') ?>" required maxlength="255"></div>
          <div class="fld"><label>City <i>*</i></label><input type="text" name="city" value="<?= fv($prop ?? [], 'city') ?>" required maxlength="120" list="cities">
            <datalist id="cities"><?php foreach (['Makati','Taguig','Muntinlupa','Pasay','Pasig','Quezon City','Cebu City','Lapu-Lapu, Cebu','Tagaytay','Batangas','Mandaluyong','Parañaque'] as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
          </div>
          <div class="fld"><label>Price (₱) <i>*</i></label><input type="number" name="price" value="<?= fv($prop ?? [], 'price') ?>" required min="0" step="1000"></div>
          <div class="fld"><label>Property Type <i>*</i></label>
            <select name="type"><?php foreach ($types as $t): ?><option <?= ($prop['type'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
          <div class="fld"><label>Status</label>
            <select name="status"><?php foreach (['Available','Reserved','Sold'] as $s): ?><option <?= ($prop['status'] ?? 'Available') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
          <div class="fld"><label>Assigned Consultant</label>
            <select name="salesperson_id">
              <option value="">— Unassigned —</option>
              <?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= ($prop['salesperson_id'] ?? 0) == $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= e($a['title']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="fld"><label>Bedrooms</label><input type="number" name="bedrooms" value="<?= fv($prop ?? [], 'bedrooms', '0') ?>" min="0" max="50"></div>
          <div class="fld"><label>Bathrooms</label><input type="number" name="bathrooms" value="<?= fv($prop ?? [], 'bathrooms', '0') ?>" min="0" max="50"></div>
          <div class="fld"><label>Floor Area (sqm)</label><input type="number" name="floor_area" value="<?= fv($prop ?? [], 'floor_area') ?>" min="0" step="0.5"></div>
          <div class="fld"><label>Lot Area (sqm)</label><input type="number" name="lot_area" value="<?= fv($prop ?? [], 'lot_area') ?>" min="0" step="0.5"></div>
          <div class="fld full"><label>Video / Virtual Tour URL</label><input type="url" name="video_url" value="<?= fv($prop ?? [], 'video_url') ?>" placeholder="https://youtube.com/watch?v=…"><span class="hint">YouTube or Vimeo link — embedded on the property page.</span></div>
          <div class="fld full"><label>Description</label><textarea name="description" rows="7" maxlength="8000"><?= fv($prop ?? [], 'description') ?></textarea></div>
          <div class="fld full"><label>Key Features</label><textarea name="features" rows="4" maxlength="2000" placeholder="Private elevator|Wraparound terrace|Smart home system"><?= fv($prop ?? [], 'features') ?></textarea><span class="hint">Separate each feature with a | character.</span></div>
        </div>
      </div>

      <!-- ============ AMENITIES ============ -->
      <div class="card">
        <div class="card-h"><h3>Amenities</h3><div class="sub">Select all that apply</div></div>
        <div class="card-b"><div class="check-grid">
          <?php foreach ($allAmen as $am): ?>
          <label><input type="checkbox" name="amenities[]" value="<?= (int)$am['id'] ?>" <?= in_array((int)$am['id'], array_map('intval', $selAmen), true) ? 'checked' : '' ?>> <?= e($am['name']) ?></label>
          <?php endforeach; ?>
        </div></div>
      </div>

      <!-- ============ IMAGES ============ -->
      <div class="card" id="images">
        <div class="card-h"><h3>Property Photos</h3><div class="sub">JPG, PNG or WebP — max 6MB each</div></div>
        <div class="card-b">
          <?php if ($images): ?>
          <div class="img-grid" style="margin-bottom:18px">
            <?php foreach ($images as $im): ?>
            <div class="img-cell">
              <img src="<?= url($im['image_path']) ?>" alt="">
              <?php if ($im['is_primary']): ?><span class="prim">Primary</span><?php endif; ?>
              <button class="rm" form="delImg<?= (int)$im['id'] ?>" title="Delete">✕</button>
              <?php if (!$im['is_primary']): ?><button class="mk" form="mkImg<?= (int)$im['id'] ?>">Set primary</button><?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="upload-zone" id="uploadZone">
            <?= icon('img', 30) ?>
            <div class="uz-label"><b>Click or drop images</b> to upload multiple photos</div>
            <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
          </div>
          <div class="img-grid" id="uploadPreview" style="margin-top:14px"></div>
        </div>
      </div>
    </div>

    <!-- ============ SIDE ============ -->
    <div>
      <div class="card">
        <div class="card-h"><h3>Publishing</h3></div>
        <div class="card-b">
          <div class="fld inline" style="margin-bottom:14px"><input type="checkbox" name="published" id="pub" <?= ($prop['published'] ?? 1) ? 'checked' : '' ?>><label for="pub">Published — visible on website</label></div>
          <div class="fld inline"><input type="checkbox" name="featured" id="feat" <?= !empty($prop['featured']) ? 'checked' : '' ?>><label for="feat">Featured — show on homepage</label></div>
          <?php if ($id): ?>
          <dl class="dl" style="margin-top:20px">
            <dt>Property ID</dt><dd>#<?= $id ?></dd>
            <dt>Views</dt><dd><?= number_format($prop['views'] ?? 0) ?></dd>
            <dt>Created</dt><dd><?= date_fmt($prop['created_at'] ?? null) ?></dd>
            <dt>Updated</dt><dd><?= date_fmt($prop['updated_at'] ?? null) ?></dd>
          </dl>
          <?php endif; ?>
        </div>
      </div>
      <div class="card"><div class="card-b">
        <button class="btn" type="submit" style="width:100%"><?= $id ? 'Save Changes' : 'Create Property' ?></button>
        <a class="btn btn-ghost" href="<?= url('admin/properties.php') ?>" style="width:100%;margin-top:10px">Cancel</a>
        <?php if ($id): ?><a class="btn btn-ghost" href="<?= url('property.php?id=' . $id) ?>" target="_blank" style="width:100%;margin-top:10px"><?= icon('eye', 14) ?> Preview on Site</a><?php endif; ?>
      </div></div>
    </div>
  </div>
</form>

<?php foreach ($images as $im): ?>
<form id="delImg<?= (int)$im['id'] ?>" method="post" data-confirm="Delete this photo?"><?= csrf_field() ?><input type="hidden" name="act" value="del_image"><input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>"></form>
<?php if (!$im['is_primary']): ?>
<form id="mkImg<?= (int)$im['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="primary_image"><input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>"></form>
<?php endif; ?>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
