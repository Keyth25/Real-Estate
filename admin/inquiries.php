<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();
$statuses = ['New','Contacted','In Progress','Resolved','Closed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? '';
    $iid = (int)($_POST['id'] ?? 0);
    $iq = $iid ? $pdo->prepare('SELECT * FROM inquiries WHERE id=?') : null;
    $inq = null;
    if ($iq) { $iq->execute([$iid]); $inq = $iq->fetch(); }
    if (!$inq && $act !== '') { flash('Inquiry not found.', 'error'); redirect('admin/inquiries.php'); }

    if ($act === 'status' && in_array($_POST['status'] ?? '', $statuses, true)) {
        $pdo->prepare('UPDATE inquiries SET status=? WHERE id=?')->execute([$_POST['status'], $iid]);
        log_activity('inquiry_status', "Inquiry #$iid → {$_POST['status']}");
        flash('Inquiry status updated.');
    } elseif ($act === 'assign') {
        $spId = (int)($_POST['salesperson_id'] ?? 0) ?: null;
        $pdo->prepare('UPDATE inquiries SET salesperson_id=? WHERE id=?')->execute([$spId, $iid]);
        if ($spId) notify_salesperson($spId, 'Inquiry assigned to you', "{$inq['name']} — {$inq['subject']}", 'inquiry', 'portal/inquiries.php');
        flash('Assignment updated.');
    } elseif ($act === 'note') {
        $note = clean($_POST['note'] ?? '', 1000);
        if ($note !== '') {
            $pdo->prepare('INSERT INTO inquiry_notes (inquiry_id,user_id,note) VALUES (?,?,?)')->execute([$iid, auth_user()['id'], $note]);
            if ($inq['status'] === 'New') $pdo->prepare("UPDATE inquiries SET status='Contacted' WHERE id=?")->execute([$iid]);
            flash('Note added.');
        }
    }
    redirect('admin/inquiries.php' . (isset($_GET['view']) ? '?view=' . $iid : ''));
}

/* ---------- Filters ---------- */
$status = clean($_GET['status'] ?? '', 20);
$q      = clean($_GET['q'] ?? '', 100);
$spF    = (int)($_GET['sp'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));

$where = ['1=1']; $params = [];
if ($status) { $where[] = 'i.status=?'; $params[] = $status; }
if ($spF)    { $where[] = 'i.salesperson_id=?'; $params[] = $spF; }
if ($q)      { $where[] = '(i.name LIKE ? OR i.email LIKE ? OR i.subject LIKE ? OR i.message LIKE ?)'; $l="%$q%"; array_push($params,$l,$l,$l,$l); }
$w = implode(' AND ', $where);

$cs = $pdo->prepare("SELECT COUNT(*) c FROM inquiries i WHERE $w");
$cs->execute($params);
$pg = paginate((int)$cs->fetch()['c'], 12, $page);

$st = $pdo->prepare("SELECT i.*, p.name prop_name, s.name sp_name
    FROM inquiries i LEFT JOIN properties p ON p.id=i.property_id LEFT JOIN salespersons s ON s.id=i.salesperson_id
    WHERE $w ORDER BY FIELD(i.status,'New','Contacted','In Progress','Resolved','Closed'), i.id DESC
    LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$agents = $pdo->query("SELECT id,name FROM salespersons WHERE status='active' ORDER BY name")->fetchAll();
$counts = $pdo->query("SELECT status, COUNT(*) c FROM inquiries GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$baseQ = $_GET; unset($baseQ['page'], $baseQ['view']);
$baseQuery = url('admin/inquiries.php') . ($baseQ ? '?' . http_build_query($baseQ) : '');

$viewId = (int)($_GET['view'] ?? 0);
$detail = null; $notes = [];
if ($viewId) {
    $d = $pdo->prepare("SELECT i.*, p.name prop_name, s.name sp_name FROM inquiries i LEFT JOIN properties p ON p.id=i.property_id LEFT JOIN salespersons s ON s.id=i.salesperson_id WHERE i.id=?");
    $d->execute([$viewId]); $detail = $d->fetch() ?: null;
    if ($detail) {
        $n = $pdo->prepare('SELECT n.*, u.name uname FROM inquiry_notes n LEFT JOIN users u ON u.id=n.user_id WHERE n.inquiry_id=? ORDER BY n.id DESC');
        $n->execute([$viewId]); $notes = $n->fetchAll();
    }
}

$admTitle = 'Inquiries'; $active = 'inquiries';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="card">
  <div class="card-h">
    <div><h3>Customer Inquiries</h3><div class="sub"><?= $pg['total'] ?> total · <?= $counts['New'] ?? 0 ?> awaiting first response</div></div>
  </div>

  <div style="display:flex;gap:8px;padding:14px 22px;border-bottom:1px solid var(--adm-line);flex-wrap:wrap">
    <?php foreach (array_merge(['' => 'All'], array_combine($statuses, $statuses)) as $v => $l): ?>
      <a class="tb-btn <?= $status === $v ? 'primary' : '' ?>" href="<?= url('admin/inquiries.php') . ($v ? '?status=' . urlencode($v) : '') ?>"><?= $l ?><?= $v && isset($counts[$v]) ? ' (' . $counts[$v] . ')' : '' ?></a>
    <?php endforeach; ?>
  </div>

  <form class="filter-bar" method="get">
    <input class="grow" type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, email, subject or message…">
    <select name="sp"><option value="">Any Consultant</option>
      <?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= $spF == $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
    </select>
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <button class="tb-btn primary" type="submit">Search</button>
    <a class="tb-btn" href="<?= url('admin/inquiries.php') ?>">Reset</a>
  </form>

  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>From</th><th>Subject</th><th>Property</th><th>Assigned To</th><th>Status</th><th>Received</th><th style="text-align:right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><div class="t-name"><?= e($r['name']) ?></div><div class="t-sub"><?= e($r['email']) ?></div></td>
      <td><div class="t-name" style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($r['subject']) ?></div>
          <div class="t-sub" style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($r['message']) ?></div></td>
      <td><div class="t-sub"><?= e($r['prop_name'] ?? '—') ?></div></td>
      <td><div class="t-sub"><?= e($r['sp_name'] ?? '—') ?></div></td>
      <td><span class="st <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td><div class="t-sub"><?= time_ago($r['created_at']) ?></div></td>
      <td><div class="row-actions"><a class="icon-btn" href="<?= url('admin/inquiries.php?view=' . $r['id']) ?>" title="Open"><?= icon('eye', 14) ?></a></div></td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="7" style="text-align:center;color:var(--adm-muted);padding:40px">No inquiries match your filters.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <div style="padding:18px"><?= page_links($pg, $baseQuery) ?></div>
</div>

<?php if ($detail): ?>
<div class="modal-back open">
  <div class="modal" style="max-width:620px">
    <a class="x" href="<?= url('admin/inquiries.php') ?>">✕</a>
    <h3>Inquiry #<?= (int)$detail['id'] ?></h3>
    <p class="sub"><span class="st <?= status_class($detail['status']) ?>"><?= e($detail['status']) ?></span> · <?= time_ago($detail['created_at']) ?> · via <?= e($detail['source']) ?></p>

    <dl class="dl" style="margin-bottom:18px">
      <dt>From</dt><dd><b><?= e($detail['name']) ?></b><br><a href="mailto:<?= e($detail['email']) ?>" style="color:var(--adm-gold)"><?= e($detail['email']) ?></a><?= $detail['phone'] ? ' · ' . e($detail['phone']) : '' ?></dd>
      <dt>Subject</dt><dd><?= e($detail['subject']) ?></dd>
      <?php if ($detail['prop_name']): ?><dt>Property</dt><dd><?= e($detail['prop_name']) ?></dd><?php endif; ?>
      <dt>Message</dt><dd style="white-space:pre-line"><?= e($detail['message']) ?></dd>
      <dt>Assigned To</dt><dd><?= e($detail['sp_name'] ?? 'Unassigned') ?></dd>
    </dl>

    <div class="grid-2e" style="margin-bottom:18px">
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
        <div class="fld"><label>Update Status</label>
          <select name="status" style="margin-bottom:10px"><?php foreach ($statuses as $s): ?><option <?= $detail['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-sm" type="submit" style="width:100%">Update Status</button>
      </form>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="act" value="assign"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
        <div class="fld"><label>Assign Consultant</label>
          <select name="salesperson_id" style="margin-bottom:10px"><option value="">— Unassigned —</option>
            <?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= $detail['salesperson_id'] == $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-ghost btn-sm" type="submit" style="width:100%">Reassign</button>
      </form>
    </div>

    <form method="post" style="margin-bottom:18px">
      <?= csrf_field() ?><input type="hidden" name="act" value="note"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
      <div class="fld"><label>Add Follow-up Note</label>
        <textarea name="note" rows="2" maxlength="1000" style="min-height:60px" placeholder="e.g. Called client — prefers weekend viewing…"></textarea></div>
      <button class="btn btn-ghost btn-sm" type="submit" style="width:100%"><?= icon('note', 13) ?> Add Note</button>
    </form>

    <?php if ($notes): ?>
    <div class="fld"><label>Follow-up History</label></div>
    <div class="notes-list" style="margin-top:8px;max-height:220px;overflow:auto">
      <?php foreach ($notes as $n): ?>
      <div class="note"><div class="meta"><b><?= e($n['uname'] ?? 'Staff') ?></b><span><?= time_ago($n['created_at']) ?></span></div><?= e($n['note']) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <a class="btn btn-gold btn-sm" href="mailto:<?= e($detail['email']) ?>?subject=RE: <?= e($detail['subject']) ?>" style="margin-top:16px;width:100%"><?= icon('mail', 13) ?> Reply by Email</a>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
