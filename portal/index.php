<?php
require_once __DIR__ . '/../includes/auth.php';
require_salesperson();

$pdo = db();
$sp = my_salesperson();
if (!$sp) { flash('Your account is not linked to a consultant profile. Contact the administrator.', 'error'); logout(); redirect('login.php'); }
$spid = (int)$sp['id'];

$k = [];
$s = $pdo->prepare("SELECT COUNT(*) FROM properties WHERE salesperson_id=?"); $s->execute([$spid]); $k['listings'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM properties WHERE salesperson_id=? AND status='Available' AND published=1"); $s->execute([$spid]); $k['avail'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE salesperson_id=? AND status='Pending'"); $s->execute([$spid]); $k['pendAppt'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE salesperson_id=? AND status IN ('Confirmed','Rescheduled') AND preferred_date >= CURDATE()"); $s->execute([$spid]); $k['upcoming'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE salesperson_id=?"); $s->execute([$spid]); $k['appts'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM inquiries WHERE salesperson_id=? AND status='New'"); $s->execute([$spid]); $k['newInq'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM inquiries WHERE salesperson_id=?"); $s->execute([$spid]); $k['inqs'] = (int)$s->fetchColumn();
$s = $pdo->prepare("SELECT COALESCE(SUM(views),0) FROM properties WHERE salesperson_id=?"); $s->execute([$spid]); $k['views'] = (int)$s->fetchColumn();

$upcoming = $pdo->prepare("SELECT a.*, p.name prop_name FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.salesperson_id=? AND a.preferred_date >= CURDATE() AND a.status IN ('Pending','Confirmed','Rescheduled') ORDER BY FIELD(a.status,'Pending','Confirmed','Rescheduled'), a.preferred_date LIMIT 6");
$upcoming->execute([$spid]); $upcoming = $upcoming->fetchAll();

$latestInq = $pdo->prepare("SELECT i.*, p.name prop_name FROM inquiries i LEFT JOIN properties p ON p.id=i.property_id WHERE i.salesperson_id=? ORDER BY i.id DESC LIMIT 5");
$latestInq->execute([$spid]); $latestInq = $latestInq->fetchAll();

$myProps = $pdo->prepare("SELECT p.*, (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) img FROM properties p WHERE p.salesperson_id=? ORDER BY p.views DESC LIMIT 5");
$myProps->execute([$spid]); $myProps = $myProps->fetchAll();

// weekly appointments for mini chart
$week = $pdo->prepare("SELECT DATE_FORMAT(preferred_date,'%Y-%m-%d') d, COUNT(*) c FROM appointments WHERE salesperson_id=? AND preferred_date BETWEEN CURDATE() AND CURDATE()+INTERVAL 14 DAY GROUP BY d");
$week->execute([$spid]); $weekMap = $week->fetchAll(PDO::FETCH_KEY_PAIR);
$days = []; $counts = [];
for ($i = 0; $i < 14; $i++) { $dk = date('Y-m-d', strtotime("+$i days")); $days[] = date('D j', strtotime($dk)); $counts[] = (int)($weekMap[$dk] ?? 0); }

$admTitle = 'Welcome, ' . explode(' ', $sp['name'])[0]; $active = 'dashboard';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div class="kpi-grid">
  <div class="kpi dark"><div><span class="lbl">My Listings</span><div class="val"><?= $k['listings'] ?></div><div class="sub"><?= $k['avail'] ?> available</div></div><span class="ic"><?= icon('home', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Pending Requests</span><div class="val"><?= $k['pendAppt'] ?></div><div class="sub">awaiting your response</div></div><span class="ic"><?= icon('bell', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Upcoming Viewings</span><div class="val"><?= $k['upcoming'] ?></div><div class="sub">confirmed ahead</div></div><span class="ic"><?= icon('calendar', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">New Inquiries</span><div class="val"><?= $k['newInq'] ?></div><div class="sub">of <?= $k['inqs'] ?> total</div></div><span class="ic"><?= icon('inbox', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Listing Views</span><div class="val"><?= number_format($k['views']) ?></div><div class="sub">across your properties</div></div><span class="ic"><?= icon('eye', 19) ?></span></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-h"><div><h3>Viewings — Next 14 Days</h3><div class="sub">Your scheduled appointments</div></div></div>
    <div class="chart-box"><canvas id="weekChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Upcoming Viewings</h3><a class="btn btn-ghost btn-sm" href="<?= url('portal/appointments.php') ?>">Manage</a></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($upcoming as $a): ?>
      <tr>
        <td><div class="t-name"><?= e($a['customer_name']) ?></div><div class="t-sub"><?= e($a['prop_name']) ?></div></td>
        <td style="text-align:right"><div class="t-name"><?= date_fmt($a['preferred_date'], 'M j') ?></div><div class="t-sub"><?= e($a['preferred_time']) ?></div></td>
        <td><span class="st <?= status_class($a['status']) ?>"><?= e($a['status']) ?></span></td>
      </tr>
      <?php endforeach; if (!$upcoming): ?><tr><td style="color:var(--adm-muted)">No upcoming viewings.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-h"><h3>Latest Inquiries</h3><a class="btn btn-ghost btn-sm" href="<?= url('portal/inquiries.php') ?>">View All</a></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($latestInq as $i): ?>
      <tr>
        <td><div class="t-name"><?= e($i['name']) ?></div><div class="t-sub"><?= e($i['subject']) ?></div></td>
        <td><span class="st <?= status_class($i['status']) ?>"><?= e($i['status']) ?></span></td>
        <td style="text-align:right"><div class="t-sub"><?= time_ago($i['created_at']) ?></div></td>
      </tr>
      <?php endforeach; if (!$latestInq): ?><tr><td style="color:var(--adm-muted)">No inquiries assigned to you yet.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
  <div class="card">
    <div class="card-h"><h3>My Top Listings</h3><a class="btn btn-ghost btn-sm" href="<?= url('portal/properties.php') ?>">View All</a></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($myProps as $p): ?>
      <tr>
        <td style="width:56px"><img class="t-img" src="<?= e($p['img'] ? url($p['img']) : asset('img/no-image.svg')) ?>"></td>
        <td><div class="t-name"><?= e($p['name']) ?></div><div class="t-sub"><?= e($p['city']) ?> · <?= number_format($p['views']) ?> views</div></td>
        <td style="text-align:right"><b><?= money_short($p['price']) ?></b></td>
        <td><span class="st <?= status_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
      </tr>
      <?php endforeach; if (!$myProps): ?><tr><td style="color:var(--adm-muted)">No properties assigned yet.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
</div>

<script src="<?= asset('js/vendor/chart.umd.min.js') ?>"></script>
<script>
Chart.defaults.font.family='Jost,sans-serif';Chart.defaults.color='#8A8178';
new Chart(document.getElementById('weekChart'),{type:'bar',data:{labels:<?= json_encode($days) ?>,datasets:[{label:'Appointments',data:<?= json_encode($counts) ?>,backgroundColor:'#A98A5B',borderRadius:4,barPercentage:.5}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#EEE9E0'}},x:{grid:{display:false}}}}});
</script>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
