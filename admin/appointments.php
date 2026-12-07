<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();
$validTimes = ['09:00 AM','10:30 AM','01:00 PM','02:30 PM','04:30 PM'];

/* ---------- Helpers ---------- */
function appt_history(?string $json): array {
    $h = json_decode($json ?? '[]', true);
    return is_array($h) ? $h : [];
}
function appt_log(PDO $pdo, int $id, string $note): void {
    $h = appt_history($pdo->query("SELECT history FROM appointments WHERE id=$id")->fetchColumn());
    $h[] = ['at' => date('M j, Y g:i A'), 'by' => auth_user()['name'], 'note' => $note];
    $pdo->prepare('UPDATE appointments SET history=? WHERE id=?')->execute([json_encode($h), $id]);
}

/* ---------- Actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? '';
    $aid = (int)($_POST['id'] ?? 0);
    $a   = $aid ? $pdo->prepare('SELECT a.*, p.name prop_name, s.name sp_name, s.id sp_id FROM appointments a JOIN properties p ON p.id=a.property_id LEFT JOIN salespersons s ON s.id=a.salesperson_id WHERE a.id=?') : null;
    $appt = null;
    if ($a) { $a->execute([$aid]); $appt = $a->fetch(); }
    if (!$appt && $act !== '') { flash('Appointment not found.', 'error'); redirect('admin/appointments.php'); }

    $conflict = function (int $spId, string $date, string $time, int $excludeId) use ($pdo): ?array {
        $s = $pdo->prepare("SELECT a.id, p.name prop_name, a.customer_name FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.salesperson_id=? AND a.preferred_date=? AND a.preferred_time=? AND a.status IN ('Confirmed','Rescheduled') AND a.id<>?");
        $s->execute([$spId, $date, $time, $excludeId]);
        return $s->fetch() ?: null;
    };

    if ($act === 'confirm') {
        $newDate = $_POST['preferred_date'] ?: $appt['preferred_date'];
        $newTime = in_array($_POST['preferred_time'] ?? '', $validTimes, true) ? $_POST['preferred_time'] : $appt['preferred_time'];
        $spId = (int)($_POST['salesperson_id'] ?? 0) ?: $appt['salesperson_id'];
        if ($spId && ($c = $conflict($spId, $newDate, $newTime, $aid))) {
            flash("Conflict: {$c['customer_name']} is already confirmed for {$c['prop_name']} at that slot.", 'error');
        } else {
            $wasResched = ($newDate !== $appt['preferred_date'] || $newTime !== $appt['preferred_time']);
            $pdo->prepare('UPDATE appointments SET status=?, preferred_date=?, preferred_time=?, salesperson_id=? WHERE id=?')
                ->execute([$wasResched ? 'Rescheduled' : 'Confirmed', $newDate, $newTime, $spId, $aid]);
            $newSlot = date('F j, Y', strtotime($newDate)) . ' at ' . $newTime;
            $emailed = notify_customer($appt, $wasResched ? 'rescheduled' : 'confirmed', $newSlot);
            appt_log($pdo, $aid, ($wasResched ? 'Rescheduled' : 'Confirmed') . " to $newSlot by admin" . ($emailed ? ' — customer emailed' : ' — customer email unavailable'));
            notify_salesperson($spId, 'Appointment ' . ($wasResched ? 'rescheduled' : 'confirmed'), "{$appt['customer_name']} — {$appt['prop_name']} on " . date('M j', strtotime($newDate)) . " $newTime", 'appointment', 'portal/appointments.php');
            flash('Appointment ' . ($wasResched ? 'rescheduled' : 'confirmed') . '.' . ($emailed ? ' Customer notified by email.' : ' (Customer email could not be sent on this server.)'));
            log_activity('appointment_' . ($wasResched ? 'rescheduled' : 'confirmed'), "Appt #$aid {$appt['prop_name']}");
        }
    } elseif ($act === 'cancel') {
        $pdo->prepare("UPDATE appointments SET status='Cancelled' WHERE id=?")->execute([$aid]);
        $emailed = notify_customer($appt, 'cancelled');
        appt_log($pdo, $aid, 'Cancelled by admin' . (!empty($_POST['reason']) ? ': ' . clean($_POST['reason'], 200) : '') . ($emailed ? ' — customer emailed' : ''));
        flash('Appointment cancelled.' . ($emailed ? ' Customer notified by email.' : ''));
        log_activity('appointment_cancelled', "Appt #$aid {$appt['prop_name']}");
    } elseif ($act === 'complete') {
        $pdo->prepare("UPDATE appointments SET status='Completed' WHERE id=?")->execute([$aid]);
        appt_log($pdo, $aid, 'Marked completed');
        flash('Appointment marked as completed.');
    } elseif ($act === 'pending') {
        $pdo->prepare("UPDATE appointments SET status='Pending' WHERE id=?")->execute([$aid]);
        appt_log($pdo, $aid, 'Returned to pending');
        flash('Appointment returned to pending.');
    } elseif ($act === 'assign') {
        $spId = (int)($_POST['salesperson_id'] ?? 0) ?: null;
        $pdo->prepare('UPDATE appointments SET salesperson_id=? WHERE id=?')->execute([$spId, $aid]);
        appt_log($pdo, $aid, 'Reassigned consultant');
        if ($spId) notify_salesperson($spId, 'Viewing assigned to you', "{$appt['customer_name']} — {$appt['prop_name']}", 'appointment', 'portal/appointments.php');
        flash('Consultant assignment updated.');
    } elseif ($act === 'note') {
        $note = clean($_POST['note'] ?? '', 1000);
        if ($note !== '') {
            $cur = $pdo->query("SELECT internal_notes FROM appointments WHERE id=$aid")->fetchColumn();
            $new = ($cur ? $cur . "\n" : '') . '[' . date('M j, g:iA') . ' ' . auth_user()['name'] . '] ' . $note;
            $pdo->prepare('UPDATE appointments SET internal_notes=? WHERE id=?')->execute([$new, $aid]);
            appt_log($pdo, $aid, 'Internal note added');
            flash('Note added.');
        }
    }
    redirect('admin/appointments.php' . (isset($_GET['view']) ? '?view=' . $aid : ''));
}

/* ---------- Filters ---------- */
$status = clean($_GET['status'] ?? '', 20);
$spF    = (int)($_GET['sp'] ?? 0);
$q      = clean($_GET['q'] ?? '', 100);
$from   = clean($_GET['from'] ?? '', 12);
$to     = clean($_GET['to'] ?? '', 12);
$page   = max(1, (int)($_GET['page'] ?? 1));

$where = ['1=1']; $params = [];
if ($status) { $where[] = 'a.status=?'; $params[] = $status; }
if ($spF)    { $where[] = 'a.salesperson_id=?'; $params[] = $spF; }
if ($q)      { $where[] = '(a.customer_name LIKE ? OR a.customer_email LIKE ? OR p.name LIKE ?)'; $l="%$q%"; array_push($params,$l,$l,$l); }
if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'a.preferred_date>=?'; $params[] = $from; }
if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))     { $where[] = 'a.preferred_date<=?'; $params[] = $to; }
$w = implode(' AND ', $where);

$cs = $pdo->prepare("SELECT COUNT(*) c FROM appointments a JOIN properties p ON p.id=a.property_id WHERE $w");
$cs->execute($params);
$pg = paginate((int)$cs->fetch()['c'], 12, $page);

$st = $pdo->prepare("SELECT a.*, p.name prop_name, p.city prop_city, s.name sp_name
    FROM appointments a JOIN properties p ON p.id=a.property_id LEFT JOIN salespersons s ON s.id=a.salesperson_id
    WHERE $w ORDER BY FIELD(a.status,'Pending','Confirmed','Rescheduled','Completed','Cancelled'), a.preferred_date DESC, a.id DESC
    LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$st->execute($params);
$rows = $st->fetchAll();

$agents = $pdo->query("SELECT id,name FROM salespersons WHERE status='active' ORDER BY name")->fetchAll();
$counts = $pdo->query("SELECT status, COUNT(*) c FROM appointments GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$baseQ = $_GET; unset($baseQ['page'], $baseQ['view']);
$baseQuery = url('admin/appointments.php') . ($baseQ ? '?' . http_build_query($baseQ) : '');

/* ---------- Detail view ---------- */
$viewId = (int)($_GET['view'] ?? 0);
$detail = null;
if ($viewId) {
    $d = $pdo->prepare("SELECT a.*, p.name prop_name, p.city, p.type, s.name sp_name FROM appointments a JOIN properties p ON p.id=a.property_id LEFT JOIN salespersons s ON s.id=a.salesperson_id WHERE a.id=?");
    $d->execute([$viewId]);
    $detail = $d->fetch() ?: null;
}

$admTitle = 'Appointments'; $active = 'appointments';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="card">
  <div class="card-h">
    <div><h3>Viewing Appointments</h3><div class="sub"><?= $pg['total'] ?> total · <?= $counts['Pending'] ?? 0 ?> pending review</div></div>
  </div>

  <div style="display:flex;gap:8px;padding:14px 22px;border-bottom:1px solid var(--adm-line);flex-wrap:wrap">
    <?php foreach ([''=>'All','Pending'=>'Pending','Confirmed'=>'Confirmed','Rescheduled'=>'Rescheduled','Completed'=>'Completed','Cancelled'=>'Cancelled'] as $v=>$l):
      $href = url('admin/appointments.php') . ($v ? '?status=' . urlencode($v) : ''); ?>
      <a class="tb-btn <?= $status === $v ? 'primary' : '' ?>" href="<?= e($href) ?>" style="<?= $status === $v ? '' : '' ?>"><?= $l ?> <?= isset($counts[$v]) && $v ? '(' . $counts[$v] . ')' : '' ?></a>
    <?php endforeach; ?>
  </div>

  <form class="filter-bar" method="get">
    <input class="grow" type="text" name="q" value="<?= e($q) ?>" placeholder="Search customer, email or property…">
    <select name="sp"><option value="">Any Consultant</option>
      <?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= $spF == $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="from" value="<?= e($from) ?>" title="From date">
    <input type="date" name="to" value="<?= e($to) ?>" title="To date">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <button class="tb-btn primary" type="submit">Filter</button>
    <a class="tb-btn" href="<?= url('admin/appointments.php') ?>">Reset</a>
  </form>

  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Customer</th><th>Property</th><th>Requested Slot</th><th>Consultant</th><th>Status</th><th>Requested</th><th style="text-align:right">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><div class="t-name"><?= e($r['customer_name']) ?></div><div class="t-sub"><?= e($r['customer_email']) ?><br><?= e($r['customer_phone']) ?></div></td>
      <td><div class="t-name"><?= e($r['prop_name']) ?></div><div class="t-sub"><?= e($r['prop_city']) ?></div></td>
      <td><div class="t-name"><?= date_fmt($r['preferred_date'], 'D, M j Y') ?></div><div class="t-sub"><?= e($r['preferred_time']) ?></div></td>
      <td><div class="t-sub"><?= e($r['sp_name'] ?? '—') ?></div></td>
      <td><span class="st <?= status_class($r['status']) ?>"><?= e($r['status']) ?></span></td>
      <td><div class="t-sub"><?= time_ago($r['created_at']) ?></div></td>
      <td><div class="row-actions"><a class="icon-btn" href="<?= url('admin/appointments.php?view=' . $r['id']) ?>" title="Review"><?= icon('eye', 14) ?></a></div></td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="7" style="text-align:center;color:var(--adm-muted);padding:40px">No appointments match your filters.</td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
  <div style="padding:18px"><?= page_links($pg, $baseQuery) ?></div>
</div>

<!-- ============ DETAIL MODAL ============ -->
<?php if ($detail): $hist = appt_history($detail['history']); ?>
<div class="modal-back open" id="apptDetail">
  <div class="modal" style="max-width:640px">
    <a class="x" href="<?= url('admin/appointments.php') ?>">✕</a>
    <h3>Appointment #<?= (int)$detail['id'] ?></h3>
    <p class="sub"><span class="st <?= status_class($detail['status']) ?>"><?= e($detail['status']) ?></span> · Requested <?= time_ago($detail['created_at']) ?></p>

    <dl class="dl" style="margin-bottom:20px">
      <dt>Customer</dt><dd><b><?= e($detail['customer_name']) ?></b><br><?= e($detail['customer_email']) ?> · <?= e($detail['customer_phone']) ?></dd>
      <dt>Property</dt><dd><?= e($detail['prop_name']) ?> — <?= e($detail['type']) ?>, <?= e($detail['city']) ?></dd>
      <dt>Requested Slot</dt><dd><?= date_fmt($detail['preferred_date'], 'l, F j, Y') ?> at <?= e($detail['preferred_time']) ?></dd>
      <dt>Consultant</dt><dd><?= e($detail['sp_name'] ?? 'Unassigned') ?></dd>
      <?php if ($detail['message']): ?><dt>Customer Note</dt><dd><?= e($detail['message']) ?></dd><?php endif; ?>
      <?php if ($detail['internal_notes']): ?><dt>Internal Notes</dt><dd style="white-space:pre-line;font-size:12.5px"><?= e($detail['internal_notes']) ?></dd><?php endif; ?>
    </dl>

    <div class="grid-2e">
      <!-- Confirm / reschedule -->
      <form method="post" style="border:1px solid var(--adm-line);border-radius:6px;padding:16px">
        <?= csrf_field() ?><input type="hidden" name="act" value="confirm"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
        <div class="fld"><label>Confirm / Reschedule To</label></div>
        <div class="fld" style="margin-bottom:10px"><input type="date" name="preferred_date" value="<?= e($detail['preferred_date']) ?>" min="<?= date('Y-m-d') ?>"></div>
        <div class="fld" style="margin-bottom:10px">
          <select name="preferred_time"><?php foreach ($validTimes as $t): ?><option <?= $detail['preferred_time'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <div class="fld" style="margin-bottom:14px">
          <select name="salesperson_id"><option value="">Consultant: <?= e($detail['sp_name'] ?? 'Unassigned') ?></option>
            <?php foreach ($agents as $a): ?><option value="<?= $a['id'] ?>" <?= $detail['salesperson_id'] == $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-sm" type="submit" style="width:100%"><?= icon('check', 13) ?> Confirm Appointment</button>
        <div class="hint" style="margin-top:8px">Changing the date/time marks it Rescheduled. Conflicts with the consultant's confirmed schedule are blocked.</div>
      </form>

      <!-- Other actions -->
      <div style="border:1px solid var(--adm-line);border-radius:6px;padding:16px">
        <div class="fld"><label>Other Actions</label></div>
        <form method="post" style="margin-bottom:10px" data-confirm="Cancel this appointment?">
          <?= csrf_field() ?><input type="hidden" name="act" value="cancel"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <input type="text" name="reason" placeholder="Cancellation reason (optional)" style="width:100%;border:1px solid var(--adm-line);border-radius:4px;padding:8px 10px;font-size:13px;margin-bottom:8px">
          <button class="btn btn-danger btn-sm" type="submit" style="width:100%"><?= icon('x', 13) ?> Cancel Appointment</button>
        </form>
        <?php if (in_array($detail['status'], ['Confirmed','Rescheduled'])): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="complete"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <button class="btn btn-ghost btn-sm" style="width:100%;margin-bottom:8px" type="submit"><?= icon('check-c', 13) ?> Mark Completed</button></form>
        <?php endif; ?>
        <?php if ($detail['status'] === 'Cancelled'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="pending"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <button class="btn btn-ghost btn-sm" style="width:100%" type="submit">Restore to Pending</button></form>
        <?php endif; ?>
        <form method="post" style="margin-top:14px">
          <?= csrf_field() ?><input type="hidden" name="act" value="note"><input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
          <div class="fld"><label>Internal Note</label><textarea name="note" rows="2" maxlength="1000" style="min-height:56px" placeholder="Private note — not visible to customer"></textarea></div>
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
