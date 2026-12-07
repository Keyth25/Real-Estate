<?php
require_once __DIR__ . '/../includes/auth.php';
require_salesperson();

$pdo = db();
$sp = my_salesperson();
$spid = (int)$sp['id'];
$validTimes = ['09:00 AM','10:30 AM','01:00 PM','02:30 PM','04:30 PM'];

function appt_history(?string $json): array { $h = json_decode($json ?? '[]', true); return is_array($h) ? $h : []; }
function appt_log(PDO $pdo, int $id, string $note): void {
    $h = appt_history($pdo->query("SELECT history FROM appointments WHERE id=$id")->fetchColumn());
    $h[] = ['at' => date('M j, Y g:i A'), 'by' => auth_user()['name'], 'note' => $note];
    $pdo->prepare('UPDATE appointments SET history=? WHERE id=?')->execute([json_encode($h), $id]);
}

/* ---------- Actions (scoped to own appointments) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? '';
    $aid = (int)($_POST['id'] ?? 0);
    $q = $pdo->prepare("SELECT a.*, p.name prop_name FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.id=? AND a.salesperson_id=?");
    $q->execute([$aid, $spid]);
    $appt = $q->fetch();
    if (!$appt && $act !== '') { flash('Appointment not found or not assigned to you.', 'error'); redirect('portal/appointments.php'); }

    $conflict = function (string $date, string $time, int $excludeId) use ($pdo, $spid): ?array {
        $s = $pdo->prepare("SELECT a.id, p.name prop_name, a.customer_name FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.salesperson_id=? AND a.preferred_date=? AND a.preferred_time=? AND a.status IN ('Confirmed','Rescheduled') AND a.id<>?");
        $s->execute([$spid, $date, $time, $excludeId]);
        return $s->fetch() ?: null;
    };

    if ($act === 'confirm') {
        $newDate = $_POST['preferred_date'] ?: $appt['preferred_date'];
        $newTime = in_array($_POST['preferred_time'] ?? '', $validTimes, true) ? $_POST['preferred_time'] : $appt['preferred_time'];
        if ($c = $conflict($newDate, $newTime, $aid)) {
            flash("Conflict: you already have a confirmed viewing ({$c['prop_name']} — {$c['customer_name']}) at that slot.", 'error');
        } else {
            $wasResched = ($newDate !== $appt['preferred_date'] || $newTime !== $appt['preferred_time']);
            $pdo->prepare('UPDATE appointments SET status=?, preferred_date=?, preferred_time=? WHERE id=?')
                ->execute([$wasResched ? 'Rescheduled' : 'Confirmed', $newDate, $newTime, $aid]);
            $emailed = notify_customer($appt, $wasResched ? 'rescheduled' : 'confirmed', date('F j, Y', strtotime($newDate)) . ' at ' . $newTime);
            appt_log($pdo, $aid, ($wasResched ? 'Rescheduled' : 'Confirmed') . " to " . date('M j, Y', strtotime($newDate)) . " $newTime by {$sp['name']}" . ($emailed ? ' — customer emailed' : ''));
            notify_admins('Appointment ' . ($wasResched ? 'rescheduled' : 'confirmed'), "{$sp['name']} — {$appt['prop_name']} — {$appt['customer_name']}", 'appointment', 'admin/appointments.php');
            flash('Appointment ' . ($wasResched ? 'rescheduled' : 'confirmed') . '.');
        }
    } elseif ($act === 'cancel') {
        $pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?")->execute([$aid]);
        $emailed = notify_customer($appt, 'cancelled');
        appt_log($pdo, $aid, 'Cancelled by consultant' . (!empty($_POST['reason']) ? ': ' . clean($_POST['reason'], 200) : '') . ($emailed ? ' — customer emailed' : ''));
        notify_admins('Viewing cancelled', "{$sp['name']} cancelled: {$appt['prop_name']} — {$appt['customer_name']}", 'appointment', 'admin/appointments.php');
        flash('Appointment cancelled.');
    } elseif ($act === 'complete') {
        $pdo->prepare("UPDATE appointments SET status='Completed' WHERE id=?")->execute([$aid]);
        appt_log($pdo, $aid, 'Marked completed');
        flash('Marked as completed.');
    } elseif ($act === 'note') {
        $note = clean($_POST['note'] ?? '', 1000);
        if ($note !== '') {
            $cur = $pdo->query("SELECT internal_notes FROM appointments WHERE id=$aid")->fetchColumn();
            $new = ($cur ? $cur . "\n" : '') . '[' . date('M j, g:iA') . ' ' . $sp['name'] . '] ' . $note;
            $pdo->prepare('UPDATE appointments SET internal_notes=? WHERE id=?')->execute([$new, $aid]);
            appt_log($pdo, $aid, 'Note added');
            flash('Note added.');
        }
    }
    redirect('portal/appointments.php' . (isset($_GET['view']) ? '?view=' . $aid : ''));
}

$status = clean($_GET['status'] ?? '', 20);
$q      = clean($_GET['q'] ?? '', 100);
$page   = max(1, (int)($_GET['page'] ?? 1));

$where = ['a.salesperson_id=?']; $params = [$spid];
if ($status) { $where[] = 'a.status=?'; $params[] = $status; }
if ($q)      { $where[] = '(a.customer_name LIKE ? OR a.customer_email LIKE ? OR p.name LIKE ?)'; $l="%$q%"; array_push($params,$l,$l,$l); }
$w = implode(' AND ', $where);

$cs = $pdo->prepare("SELECT COUNT(*) c FROM appointments a JOIN properties p ON p.id=a.property_id WHERE $w");
$cs->execute($params);
$pg = paginate((int)$cs->fetch()['c'], 12, $page);

$st = $pdo->prepare("SELECT a.*, p.name prop_name, p.city prop_city
    FROM appointments a JOIN properties p ON p.id=a.property_id WHERE $w
    ORDER BY FIELD(a.status,'Pending','Confirmed','Rescheduled','Completed','Cancelled'), a.preferred_date DESC, a.id DESC
    LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$cnt = $pdo->prepare("SELECT status, COUNT(*) c FROM appointments WHERE salesperson_id=? GROUP BY status");
$cnt->execute([$spid]); $counts = $cnt->fetchAll(PDO::FETCH_KEY_PAIR);

$baseQ = $_GET; unset($baseQ['page'], $baseQ['view']);
$baseQuery = url('portal/appointments.php') . ($baseQ ? '?' . http_build_query($baseQ) : '');

$viewId = (int)($_GET['view'] ?? 0);
$detail = null;
if ($viewId) {
    $d = $pdo->prepare("SELECT a.*, p.name prop_name, p.city, p.type FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.id=? AND a.salesperson_id=?");
    $d->execute([$viewId, $spid]); $detail = $d->fetch() ?: null;
}

$admTitle = 'My Appointments'; $active = 'appointments';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="card">
  <div class="card-h"><div><h3>Viewing Appointments</h3><div class="sub"><?= $pg['total'] ?> assigned to you · <?= $counts['Pending'] ?? 0 ?> pending</div></div></div>

  <div style="display:flex;gap:8px;padding:14px 22px;border-bottom:1px solid var(--adm-line);flex-wrap:wrap">
    <?php foreach ([''=>'All','Pending'=>'Pending','Confirmed'=>'Confirmed','Rescheduled'=>'Rescheduled','Completed'=>'Completed','Cancelled'=>'Cancelled'] as $v=>$l): ?>
      <a class="tb-btn <?= $status === $v ? 'primary' : '' ?>" href="<?= url('portal/appointments.php') . ($v ? '?status=' . urlencode($v) : '') ?>"><?= $l ?><?= $v && isset($counts[$v]) ? ' (' . $counts[$v] . ')' : '' ?></a>
    <?php endforeach; ?>
  </div>

  <form class="filter-bar" method="get">
    <input class="grow" type="text" name="q" value="<?= e($q) ?>" placeholder="Search customer or property…">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <button class="tb-btn primary" type="submit">Search</button>
    <a class="tb-btn" href="<?= url('portal/appointments.php') ?>">Reset</a>
  </form>

  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Customer</th><th>Property</th><th>Requested Slot</th><th>Status</th><th>Requested</th><th style="text-align:right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><div class="t-name"><?= e($r['customer_name']) ?></div><div class="t-sub"><?= e($r['customer_email']) ?><br><?= e($r['customer_phone']) ?></div></td>
      <td><div class="t-name"><?= e($r['prop_name']) ?></div><div class="t-sub"><?= e($r['prop_city']) ?></div></td>
      <td><div class="t-name"><?= date_fmt($r['preferred_date'], 'D, M j Y') ?></div><div class="t-sub"><?= e($r['preferred_time']) ?></div></td>
      <td><span class="st <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td><div class="t-sub"><?= time_ago($r['created_at']) ?></div></td>
      <td><div class="row-actions"><a class="icon-btn" href="<?= url('portal/appointments.php?view=' . $r['id']) ?>" title="Review"><?= icon('eye', 14) ?></a></div></td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="6" style="text-align:center;color:var(--adm-muted);padding:40px">No appointments found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <div style="padding:18px"><?= page_links($pg, $baseQuery) ?></div>
</div>

<?php if ($detail): $hist = appt_history($detail['history']); ?>
<div class="modal-back open">
  <div class="modal" style="max-width:640px">
    <a class="x" href="<?= url('portal/appointments.php') ?>">✕</a>
    <h3>Appointment #<?= (int)$detail['id'] ?></h3>
    <p class="sub"><span class="st <?= status_class($detail['status']) ?>"><?= e($detail['status']) ?></span> · Requested <?= time_ago($detail['created_at']) ?></p>

    <dl class="dl" style="margin-bottom:20px">
      <dt>Customer</dt><dd><b><?= e($detail['customer_name']) ?></b><br><?= e($detail['customer_email']) ?> · <?= e($detail['customer_phone']) ?></dd>
      <dt>Property</dt><dd><?= e($detail['prop_name']) ?> — <?= e($detail['type']) ?>, <?= e($detail['city']) ?></dd>
      <dt>Requested Slot</dt><dd><?= date_fmt($detail['preferred_date'], 'l, F j, Y') ?> at <?= e($detail['preferred_time']) ?></dd>
      <?php if ($detail['message']): ?><dt>Customer Note</dt><dd><?= e($detail['message']) ?></dd><?php endif; ?>
      <?php if ($detail['internal_notes']): ?><dt>Internal Notes</dt><dd style="white-space:pre-line;font-size:12.5px"><?= e($detail['internal_notes']) ?></dd><?php endif; ?>
    </dl>

    <div class="grid-2e">
      <form method="post" style="border:1px solid var(--adm-line);border-radius:6px;padding:16px">
        <?= csrf_field() ?><input type="hidden" name="act" value="confirm"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
        <div class="fld"><label>Confirm / Reschedule To</label></div>
        <div class="fld" style="margin-bottom:10px"><input type="date" name="preferred_date" value="<?= e($detail['preferred_date']) ?>" min="<?= date('Y-m-d') ?>"></div>
        <div class="fld" style="margin-bottom:14px">
          <select name="preferred_time"><?php foreach ($validTimes as $t): ?><option <?= $detail['preferred_time'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-sm" type="submit" style="width:100%"><?= icon('check', 13) ?> Confirm Appointment</button>
        <div class="hint" style="margin-top:8px">Changing the schedule marks it Rescheduled. Double-booking your calendar is blocked.</div>
      </form>
      <div style="border:1px solid var(--adm-line);border-radius:6px;padding:16px">
        <div class="fld"><label>Other Actions</label></div>
        <form method="post" style="margin-bottom:10px" data-confirm="Cancel this appointment?">
          <?= csrf_field() ?><input type="hidden" name="act" value="cancel"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <input type="text" name="reason" placeholder="Reason (optional)" style="width:100%;border:1px solid var(--adm-line);border-radius:4px;padding:8px 10px;font-size:13px;margin-bottom:8px">
          <button class="btn btn-danger btn-sm" type="submit" style="width:100%"><?= icon('x', 13) ?> Cancel</button>
        </form>
        <?php if (in_array($detail['status'], ['Confirmed','Rescheduled'])): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="complete"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <button class="btn btn-ghost btn-sm" style="width:100%" type="submit"><?= icon('check-c', 13) ?> Mark Completed</button></form>
        <?php endif; ?>
        <form method="post" style="margin-top:14px">
          <?= csrf_field() ?><input type="hidden" name="act" value="note"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <div class="fld"><label>Internal Note</label><textarea name="note" rows="2" maxlength="1000" style="min-height:56px"></textarea></div>
          <button class="btn btn-ghost btn-sm" type="submit" style="width:100%">Add Note</button>
        </form>
      </div>
    </div>

    <?php if ($hist): ?>
    <div style="margin-top:22px">
      <div class="fld"><label>History</label></div>
      <div class="timeline" style="margin-top:8px">
        <?php foreach (array_reverse($hist) as $h): ?>
        <div class="ti"><b><?= e($h['note'] ?? '') ?></b><small><?= e($h['at'] ?? '') ?> · <?= e($h['by'] ?? '') ?></small></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
