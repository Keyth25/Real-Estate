<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$admTitle = 'Dashboard'; $active = 'dashboard';
require_once __DIR__ . '/../includes/staff_header.php';

/* ---------- KPI data ---------- */
$k = [];
$k['props']     = (int)$pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
$k['avail']     = (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status='Available' AND published=1")->fetchColumn();
$k['sold']      = (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status='Sold'")->fetchColumn();
$k['reserved']  = (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE status='Reserved'")->fetchColumn();
$k['agents']    = (int)$pdo->query("SELECT COUNT(*) FROM salespersons WHERE status='active'")->fetchColumn();
$k['appts']     = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$k['apptPend']  = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status='Pending'")->fetchColumn();
$k['apptConf']  = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status='Confirmed'")->fetchColumn();
$k['inq']       = (int)$pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
$k['inqNew']    = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='New'")->fetchColumn();
$k['value']     = (float)$pdo->query("SELECT COALESCE(SUM(price),0) FROM properties WHERE status='Available'")->fetchColumn();
$k['views']     = (int)$pdo->query("SELECT COALESCE(SUM(views),0) FROM properties")->fetchColumn();

/* ---------- Charts data ---------- */
// Appointments per month, last 6 months
$apptChart = $pdo->query("SELECT DATE_FORMAT(preferred_date,'%Y-%m') m, COUNT(*) c FROM appointments WHERE preferred_date > DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m ORDER BY m")->fetchAll(PDO::FETCH_KEY_PAIR);
$months = []; $apptVals = [];
for ($i = 5; $i >= 0; $i--) {
    $mk = date('Y-m', strtotime("-$i months"));
    $months[] = date('M', strtotime($mk . '-01'));
    $apptVals[] = (int)($apptChart[$mk] ?? 0);
}
// Inquiries per month
$inqChart = $pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) c FROM inquiries WHERE created_at > DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY m ORDER BY m")->fetchAll(PDO::FETCH_KEY_PAIR);
$inqVals = []; foreach ($months as $i => $ml) { $mk = date('Y-m', strtotime("-" . (5 - $i) . " months")); $inqVals[] = (int)($inqChart[$mk] ?? 0); }
// Status doughnut
$statusDist = $pdo->query("SELECT status, COUNT(*) c FROM properties GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
// Type distribution
$typeDist = $pdo->query("SELECT type, COUNT(*) c FROM properties GROUP BY type ORDER BY c DESC")->fetchAll(PDO::FETCH_KEY_PAIR);

/* ---------- Recent ---------- */
$upcoming = $pdo->query("SELECT a.*, p.name AS prop_name FROM appointments a JOIN properties p ON p.id=a.property_id WHERE a.preferred_date >= CURDATE() AND a.status IN ('Pending','Confirmed','Rescheduled') ORDER BY a.preferred_date, a.preferred_time LIMIT 6")->fetchAll();
$latestInq = $pdo->query("SELECT i.*, p.name AS prop_name FROM inquiries i LEFT JOIN properties p ON p.id=i.property_id ORDER BY i.id DESC LIMIT 5")->fetchAll();
$latestProps = $pdo->query("SELECT p.*, (SELECT image_path FROM property_images pi WHERE pi.property_id=p.id ORDER BY pi.is_primary DESC LIMIT 1) img FROM properties p ORDER BY p.id DESC LIMIT 5")->fetchAll();
$activity  = $pdo->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 8")->fetchAll();
$topProps  = $pdo->query("SELECT name, views, city FROM properties WHERE published=1 ORDER BY views DESC LIMIT 5")->fetchAll();
?>

<!-- ============ KPIs ============ -->
<div class="kpi-grid">
  <div class="kpi dark"><div><span class="lbl">Portfolio Value</span><div class="val"><?= money_short($k['value']) ?></div><div class="sub">Available listings</div></div><span class="ic"><?= icon('gem', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Total Properties</span><div class="val"><?= $k['props'] ?></div><div class="sub"><?= $k['avail'] ?> available</div></div><span class="ic"><?= icon('home', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Sold / Reserved</span><div class="val"><?= $k['sold'] ?><span style="font-size:20px;color:var(--adm-muted)"> / <?= $k['reserved'] ?></span></div><div class="sub">all time</div></div><span class="ic"><?= icon('key', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Consultants</span><div class="val"><?= $k['agents'] ?></div><div class="sub">active</div></div><span class="ic"><?= icon('users', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Viewing Requests</span><div class="val"><?= $k['appts'] ?></div><div class="sub"><?= $k['apptPend'] ?> pending · <?= $k['apptConf'] ?> confirmed</div></div><span class="ic"><?= icon('calendar', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Inquiries</span><div class="val"><?= $k['inq'] ?></div><div class="sub"><?= $k['inqNew'] ?> new</div></div><span class="ic"><?= icon('inbox', 19) ?></span></div>
  <div class="kpi"><div><span class="lbl">Listing Views</span><div class="val"><?= number_format($k['views']) ?></div><div class="sub">all time</div></div><span class="ic"><?= icon('eye', 19) ?></span></div>
</div>

<!-- ============ CHARTS ============ -->
<div class="grid-2">
  <div class="card">
    <div class="card-h"><div><h3>Appointment & Inquiry Activity</h3><div class="sub">Last 6 months</div></div></div>
    <div class="chart-box"><canvas id="trendChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-h"><div><h3>Property Status</h3><div class="sub">Listing distribution</div></div></div>
    <div class="chart-box"><canvas id="statusChart"></canvas></div>
  </div>
</div>

<div class="grid-3">
  <!-- Upcoming appointments -->
  <div class="card">
    <div class="card-h"><h3>Upcoming Viewings</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin/appointments.php') ?>">View All</a></div>
    <div class="tbl-wrap"><table class="tbl">
      <tbody>
      <?php foreach ($upcoming as $a): ?>
      <tr>
        <td><div class="t-name"><?= e($a['customer_name']) ?></div><div class="t-sub"><?= e($a['prop_name']) ?></div></td>
        <td style="text-align:right"><div class="t-name"><?= date_fmt($a['preferred_date'], 'M j') ?></div><div class="t-sub"><?= e($a['preferred_time']) ?></div></td>
        <td><span class="st <?= status_class($a['status']) ?>"><?= e($a['status']) ?></span></td>
      </tr>
      <?php endforeach; if (!$upcoming): ?><tr><td style="color:var(--adm-muted)">No upcoming viewings.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>

  <!-- Latest inquiries -->
  <div class="card">
    <div class="card-h"><h3>Latest Inquiries</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin/inquiries.php') ?>">View All</a></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($latestInq as $i): ?>
      <tr>
        <td><div class="t-name"><?= e($i['name']) ?></div><div class="t-sub"><?= e($i['subject']) ?></div></td>
        <td><span class="st <?= status_class($i['status']) ?>"><?= e($i['status']) ?></span></td>
        <td style="text-align:right"><div class="t-sub"><?= time_ago($i['created_at']) ?></div></td>
      </tr>
      <?php endforeach; if (!$latestInq): ?><tr><td style="color:var(--adm-muted)">No inquiries yet.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>

  <!-- Top viewed -->
  <div class="card">
    <div class="card-h"><h3>Most Viewed</h3><div class="sub">Property views</div></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($topProps as $t): ?>
      <tr><td><div class="t-name"><?= e($t['name']) ?></div><div class="t-sub"><?= e($t['city']) ?></div></td>
      <td style="text-align:right"><b><?= number_format($t['views']) ?></b></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>

<div class="grid-2">
  <!-- Latest properties -->
  <div class="card">
    <div class="card-h"><h3>Latest Listings</h3><a class="btn btn-ghost btn-sm" href="<?= url('admin/properties.php') ?>">Manage</a></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($latestProps as $p): ?>
      <tr>
        <td style="width:60px"><img class="t-img" src="<?= e($p['img'] ? url($p['img']) : asset('img/no-image.svg')) ?>" alt=""></td>
        <td><div class="t-name"><?= e($p['name']) ?></div><div class="t-sub"><?= e($p['type']) ?> · <?= e($p['city']) ?></div></td>
        <td style="text-align:right"><b><?= money_short($p['price']) ?></b></td>
        <td><span class="st <?= status_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>

  <!-- Recent activity -->
  <div class="card">
    <div class="card-h"><h3>Recent Activity</h3></div>
    <div class="card-b feed" style="padding-top:8px">
      <?php foreach ($activity as $a): ?>
      <div class="fi"><span class="dot"></span><div><div><?= e($a['description']) ?></div><small><?= e($a['user_name']) ?> · <?= time_ago($a['created_at']) ?></small></div></div>
      <?php endforeach; if (!$activity): ?><div class="fi">No activity yet.</div><?php endif; ?>
    </div>
  </div>
</div>

<script src="<?= asset('js/vendor/chart.umd.min.js') ?>"></script>
<script>
const gold = '#A98A5B', ink = '#211E1B', mut = '#8A8178';
Chart.defaults.font.family = 'Jost, sans-serif';
Chart.defaults.color = mut;

new Chart(document.getElementById('trendChart'), {
  data: {
    labels: <?= json_encode($months) ?>,
    datasets: [
      { type:'bar', label:'Viewings', data:<?= json_encode($apptVals) ?>, backgroundColor: gold, borderRadius:4, barPercentage:.55 },
      { type:'line', label:'Inquiries', data:<?= json_encode($inqVals) ?>, borderColor: ink, backgroundColor: ink, tension:.35, pointRadius:4, pointBackgroundColor: ink }
    ]
  },
  options: { maintainAspectRatio:false, plugins:{legend:{position:'bottom',labels:{boxWidth:10,boxHeight:10,usePointStyle:true}}},
    scales:{ y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#EEE9E0'}}, x:{grid:{display:false}} } }
});
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: { labels: <?= json_encode(array_keys($statusDist)) ?>,
    datasets:[{ data:<?= json_encode(array_values($statusDist)) ?>, backgroundColor:['#A98A5B','#4A6B8A','#7C3328','#C2A878'], borderWidth:3, borderColor:'#fff' }]},
  options: { maintainAspectRatio:false, cutout:'64%', plugins:{legend:{position:'bottom',labels:{boxWidth:10,boxHeight:10,usePointStyle:true}}} }
});
</script>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
