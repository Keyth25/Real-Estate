<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? '';
    $sid = (int)($_POST['id'] ?? 0);
    if ($act === 'toggle' && $sid) {
        $pdo->prepare("UPDATE salespersons SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$sid]);
        $u = $pdo->prepare('SELECT user_id FROM salespersons WHERE id=?'); $u->execute([$sid]);
        if ($uid = $u->fetch()['user_id']) {
            $pdo->prepare("UPDATE users SET status=(SELECT status FROM salespersons WHERE id=?) WHERE id=?")->execute([$sid, $uid]);
        }
        log_activity('salesperson_toggled', "Toggled account status of salesperson #$sid");
        flash('Account status updated.');
    } elseif ($act === 'toggle_featured' && $sid) {
        $pdo->prepare('UPDATE salespersons SET featured = 1 - featured WHERE id=?')->execute([$sid]);
        flash('Featured flag updated.');
    } elseif ($act === 'delete' && $sid) {
        // Properties & appointments keep history via SET NULL
        $pdo->prepare('UPDATE properties SET salesperson_id=NULL WHERE salesperson_id=?')->execute([$sid]);
        $pdo->prepare('UPDATE appointments SET salesperson_id=NULL WHERE salesperson_id=?')->execute([$sid]);
        $pdo->prepare('UPDATE inquiries SET salesperson_id=NULL WHERE salesperson_id=?')->execute([$sid]);
        $sp = $pdo->prepare('SELECT user_id, photo FROM salespersons WHERE id=?'); $sp->execute([$sid]); $row = $sp->fetch();
        if ($row && $row['user_id']) $pdo->prepare('UPDATE users SET status="inactive" WHERE id=?')->execute([$row['user_id']]);
        if ($row && $row['photo'] && is_file(ROOT_PATH . '/' . $row['photo'])) @unlink(ROOT_PATH . '/' . $row['photo']);
        $pdo->prepare('DELETE FROM salespersons WHERE id=?')->execute([$sid]);
        log_activity('salesperson_deleted', "Deleted salesperson #$sid");
        flash('Salesperson removed. Their listings are now unassigned.', 'success');
    }
    redirect('admin/salespersons.php');
}

$q = clean($_GET['q'] ?? '', 100);
$where = '1=1'; $params = [];
if ($q) { $where = '(s.name LIKE ? OR s.title LIKE ? OR s.email LIKE ?)'; $l = "%$q%"; $params = [$l,$l,$l]; }

$st = $pdo->prepare("SELECT s.*,
    (SELECT COUNT(*) FROM properties p WHERE p.salesperson_id=s.id) listings,
    (SELECT COUNT(*) FROM appointments a WHERE a.salesperson_id=s.id AND a.status='Pending') pending_appts,
    (SELECT COUNT(*) FROM inquiries i WHERE i.salesperson_id=s.id AND i.status='New') new_inq
    FROM salespersons s WHERE $where ORDER BY s.featured DESC, s.name");
$st->execute($params);
$rows = $st->fetchAll();

$admTitle = 'Salespersons'; $active = 'salespersons';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="card">
  <div class="card-h">
    <div><h3>Consultants & Brokers</h3><div class="sub"><?= count($rows) ?> team members</div></div>
    <a class="btn" href="<?= url('admin/salesperson-form.php') ?>"><?= icon('plus', 15) ?> Add Salesperson</a>
  </div>
  <form class="filter-bar" method="get">
    <input class="grow" type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, title, email…">
    <button class="tb-btn primary" type="submit">Search</button>
    <a class="tb-btn" href="<?= url('admin/salespersons.php') ?>">Reset</a>
  </form>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th></th><th>Consultant</th><th>Contact</th><th>Specialization</th><th>Listings</th><th>Pending</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php if ($r['photo']): ?><img class="mini-ava" src="<?= url($r['photo']) ?>" alt=""><?php else: ?><span class="mini-ava-t"><?= e(initials($r['name'])) ?></span><?php endif; ?></td>
      <td>
        <div class="t-name"><a href="<?= url('agent.php?id=' . $r['id']) ?>" target="_blank"><?= e($r['name']) ?></a> <?php if ($r['featured']): ?><span class="st st-featured">Featured</span><?php endif; ?></div>
        <div class="t-sub"><?= e($r['title']) ?> · <?= (int)$r['experience_years'] ?> yrs</div>
      </td>
      <td><div class="t-sub"><?= e($r['email'] ?? '—') ?><br><?= e($r['phone'] ?? '') ?></div></td>
      <td><div class="t-sub"><?= e($r['specialization'] ?? '—') ?></div></td>
      <td><b><?= (int)$r['listings'] ?></b></td>
      <td><div class="t-sub"><?= (int)$r['pending_appts'] ?> viewings · <?= (int)$r['new_inq'] ?> inq.</div></td>
      <td><span class="st <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td>
        <div class="row-actions">
          <a class="icon-btn" href="<?= url('agent.php?id=' . $r['id']) ?>" target="_blank" title="View profile"><?= icon('eye', 14) ?></a>
          <a class="icon-btn" href="<?= url('admin/salesperson-form.php?id=' . $r['id']) ?>" title="Edit"><?= icon('edit', 14) ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="toggle_featured"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn" title="Toggle featured"><?= icon('star', 14) ?></button></form>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn" title="<?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"><?= icon($r['status'] === 'active' ? 'x' : 'check', 14) ?></button></form>
          <form method="post" style="display:inline" data-confirm="Remove <?= e($r['name']) ?>? Their listings and assignments become unassigned."><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="icon-btn danger" title="Remove"><?= icon('trash', 14) ?></button></form>
        </div>
      </td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="8" style="text-align:center;color:var(--adm-muted);padding:40px">No consultants found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
