<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$pdo = db();

/* ---------- Read & sanitize GET params ---------- */
$q         = clean($_GET['q'] ?? '', 120);
$type      = clean($_GET['type'] ?? '', 40);
$city      = clean($_GET['city'] ?? '', 80);
$minPrice  = preg_replace('/[^0-9.]/', '', $_GET['min_price'] ?? '');
$maxPrice  = preg_replace('/[^0-9.]/', '', $_GET['max_price'] ?? '');
$beds      = (int)($_GET['beds'] ?? 0);
$baths     = (int)($_GET['baths'] ?? 0);
$minArea   = preg_replace('/[^0-9.]/', '', $_GET['min_area'] ?? '');
$status    = clean($_GET['status'] ?? '', 20);
$featured  = isset($_GET['featured']) && $_GET['featured'] === '1';
$amenities = array_map('intval', (array)($_GET['amenities'] ?? []));
$sort      = clean($_GET['sort'] ?? 'newest', 20);
$page      = max(1, (int)($_GET['page'] ?? 1));
$perPage   = max(3, (int)setting('items_per_page', '9'));

/* ---------- Build WHERE ---------- */
$where  = ['p.published = 1'];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.address LIKE ? OR p.city LIKE ? OR p.description LIKE ? OR p.type LIKE ?)';
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like);
}
if ($type !== '')     { $where[] = 'p.type = ?';  $params[] = $type; }
if ($city !== '')     { $where[] = 'p.city = ?';  $params[] = $city; }
if ($minPrice !== '') { $where[] = 'p.price >= ?'; $params[] = $minPrice; }
if ($maxPrice !== '' && $maxPrice < 999999999) { $where[] = 'p.price <= ?'; $params[] = $maxPrice; }
if ($maxPrice !== '' && $maxPrice >= 999999999) { $where[] = 'p.price >= ?'; $params[] = 100000000; }
if ($beds > 0)        { $where[] = 'p.bedrooms >= ?';  $params[] = $beds; }
if ($baths > 0)       { $where[] = 'p.bathrooms >= ?'; $params[] = $baths; }
if ($minArea !== '')  { $where[] = 'p.floor_area >= ?'; $params[] = $minArea; }
if ($status !== '')   { $where[] = 'p.status = ?'; $params[] = $status; }
if ($featured)        { $where[] = 'p.featured = 1'; }
foreach ($amenities as $aid) {
    $where[] = 'EXISTS (SELECT 1 FROM property_amenities pa WHERE pa.property_id = p.id AND pa.amenity_id = ?)';
    $params[] = $aid;
}
$whereSql = implode(' AND ', $where);

/* ---------- Sort ---------- */
$orderSql = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'oldest'     => 'p.created_at ASC',
    'featured'   => 'p.featured DESC, p.created_at DESC',
    'name'       => 'p.name ASC',
    default      => 'p.created_at DESC',
};

/* ---------- Count + fetch ---------- */
$cs = $pdo->prepare("SELECT COUNT(*) c FROM properties p WHERE $whereSql");
$cs->execute($params);
$total = (int)$cs->fetch()['c'];

$pg = paginate($total, $perPage, $page);

$sql = "SELECT p.*, s.name AS sp_name, s.photo AS sp_photo,
        (SELECT image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image
        FROM properties p LEFT JOIN salespersons s ON s.id = p.salesperson_id
        WHERE $whereSql ORDER BY $orderSql LIMIT {$pg['per']} OFFSET {$pg['offset']}";
$st = $pdo->prepare($sql);
$st->execute($params);
$props = $st->fetchAll();

/* ---------- Filter dropdown data ---------- */
$allTypes   = $pdo->query("SELECT DISTINCT type FROM properties WHERE published=1 ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
$allCities  = $pdo->query("SELECT DISTINCT city FROM properties WHERE published=1 ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);
$allAmen    = $pdo->query("SELECT a.*, (SELECT COUNT(*) FROM property_amenities pa JOIN properties p2 ON p2.id=pa.property_id AND p2.published=1 WHERE pa.amenity_id=a.id) cnt FROM amenities a ORDER BY a.name")->fetchAll();

/* ---------- Build base query (preserve filters) for pagination & chips ---------- */
$baseQ = $_GET; unset($baseQ['page']);
$baseQuery = url('properties.php') . ($baseQ ? '?' . http_build_query($baseQ) : '');

/* ---------- Active filter chips ---------- */
$chips = [];
if ($q !== '') $chips['q'] = "“{$q}”";
if ($type !== '') $chips['type'] = $type;
if ($city !== '') $chips['city'] = $city;
if ($minPrice !== '') $chips['min_price'] = 'Min ' . money_short($minPrice);
if ($maxPrice !== '') $chips['max_price'] = $maxPrice >= 999999999 ? '₱100M+' : 'Max ' . money_short($maxPrice);
if ($beds > 0) $chips['beds'] = "$beds+ beds";
if ($baths > 0) $chips['baths'] = "$baths+ baths";
if ($minArea !== '') $chips['min_area'] = "≥ {$minArea} sqm";
if ($status !== '') $chips['status'] = $status;
if ($featured) $chips['featured'] = 'Featured';
foreach ($amenities as $aid) {
    foreach ($allAmen as $am) if ($am['id'] == $aid) $chips["amenities[$aid]"] = $am['name'];
}

$pageTitle = 'Properties for Sale';
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/prop-04.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><span>Properties</span></div>
    <h1>The Collection</h1>
    <p><?= $total ?> exceptional residence<?= $total === 1 ? '' : 's' ?><?= $q ? ' matching “' . e($q) . '”' : '' ?> across the Philippines' finest addresses.</p>
  </div>
</div>

<section style="padding-top:44px">
  <div class="wrap">

    <button class="filters-toggle" id="filtersToggle"><?= icon('filter', 15) ?> &nbsp;Filters &amp; Search <span>+</span></button>

    <div class="listing">
      <!-- ============ FILTERS ============ -->
      <aside class="filters<?= $q || $type || $city || $minPrice || $maxPrice || $beds || $baths || $minArea || $status || $amenities ? ' open' : '' ?>" id="filtersPanel">
        <form method="get" action="<?= url('properties.php') ?>">
          <h4>Refine Search <?php if ($chips): ?><a class="clear" href="<?= url('properties.php') ?>">Clear all</a><?php endif; ?></h4>

          <div class="f-group">
            <label>Keywords</label>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Name, address, keyword…">
          </div>

          <div class="f-group">
            <label>Property Type</label>
            <select name="type">
              <option value="">Any Type</option>
              <?php foreach ($allTypes as $t): ?><option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
            </select>
          </div>

          <div class="f-group">
            <label>Location</label>
            <select name="city">
              <option value="">Any Location</option>
              <?php foreach ($allCities as $c): ?><option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>

          <div class="f-group">
            <label>Price Range (₱)</label>
            <div class="f-2col">
              <input type="number" name="min_price" value="<?= e($minPrice) ?>" placeholder="Min" min="0">
              <input type="number" name="max_price" value="<?= e($maxPrice === '999999999' ? '' : $maxPrice) ?>" placeholder="Max" min="0">
            </div>
          </div>

          <div class="f-group">
            <label>Bedrooms / Bathrooms</label>
            <div class="f-2col">
              <select name="beds">
                <option value="0">Any beds</option>
                <?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>" <?= $beds === $i ? 'selected' : '' ?>><?= $i ?>+ beds</option><?php endfor; ?>
              </select>
              <select name="baths">
                <option value="0">Any baths</option>
                <?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>" <?= $baths === $i ? 'selected' : '' ?>><?= $i ?>+ baths</option><?php endfor; ?>
              </select>
            </div>
          </div>

          <div class="f-group">
            <label>Min. Floor Area (sqm)</label>
            <input type="number" name="min_area" value="<?= e($minArea) ?>" placeholder="e.g. 100" min="0">
          </div>

          <div class="f-group">
            <label>Status</label>
            <select name="status">
              <option value="">Any Status</option>
              <?php foreach (['Available','Reserved','Sold'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select>
          </div>

          <div class="f-group">
            <label>Amenities</label>
            <?php foreach ($allAmen as $am): ?>
            <label class="f-check">
              <input type="checkbox" name="amenities[]" value="<?= (int)$am['id'] ?>" <?= in_array((int)$am['id'], $amenities, true) ? 'checked' : '' ?>>
              <?= e($am['name']) ?><span class="cnt"><?= (int)$am['cnt'] ?></span>
            </label>
            <?php endforeach; ?>
          </div>

          <div class="f-group">
            <label class="f-check"><input type="checkbox" name="featured" value="1" <?= $featured ? 'checked' : '' ?>> Featured only</label>
          </div>

          <input type="hidden" name="sort" value="<?= e($sort) ?>">
          <button class="btn btn-block" type="submit">Apply Filters</button>
          <?php if ($chips): ?><a class="btn btn-ghost btn-block" style="margin-top:8px" href="<?= url('properties.php') ?>">Clear All Filters</a><?php endif; ?>
        </form>
      </aside>

      <!-- ============ RESULTS ============ -->
      <div>
        <div class="list-head">
          <span class="cnt"><b><?= $total ?></b> propert<?= $total === 1 ? 'y' : 'ies' ?> found</span>
          <form method="get" action="<?= url('properties.php') ?>" class="sort-box" id="sortForm">
            <?php foreach ($baseQ as $k => $v): if ($k === 'sort') continue;
              if (is_array($v)) foreach ($v as $vv) echo '<input type="hidden" name="' . e($k) . '[]" value="' . e($vv) . '">';
              else echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
            endforeach; ?>
            Sort by
            <select name="sort" onchange="document.getElementById('sortForm').submit()">
              <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Listings</option>
              <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest Listings</option>
              <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
              <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured First</option>
              <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option>
            </select>
          </form>
        </div>

        <?php if ($chips): ?>
        <div class="active-chips">
          <?php foreach ($chips as $key => $label):
            $cq = $_GET; unset($cq['page']);
            if (str_starts_with($key, 'amenities[')) {
                $aid = (int)preg_replace('/\D/', '', $key);
                $cq['amenities'] = array_values(array_diff((array)$cq['amenities'], [$aid]));
                if (!$cq['amenities']) unset($cq['amenities']);
            } else unset($cq[$key]);
            $href = url('properties.php') . ($cq ? '?' . http_build_query($cq) : '');
          ?>
            <span class="chip"><?= e($label) ?> <a href="<?= e($href) ?>">✕</a></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!$props): ?>
        <div class="empty">
          <?= icon('search', 52) ?>
          <h3>No properties match your search</h3>
          <p>Try broadening your filters — remove a few criteria or clear everything to see the full collection.</p>
          <a class="btn btn-ghost" href="<?= url('properties.php') ?>">Clear All Filters</a>
        </div>
        <?php else: ?>
        <div class="prop-grid" id="resultsGrid">
          <?php foreach ($props as $p) include __DIR__ . '/includes/property_card.php'; ?>
        </div>
        <?= page_links($pg, $baseQuery) ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
