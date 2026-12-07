<?php
require_once __DIR__ . '/../includes/auth.php';
require_salesperson();

$pdo = db();
$sp = my_salesperson();
$spid = (int)$sp['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? 'save';

    if ($act === 'password') {
        $cur = $_POST['current_password'] ?? '';
        $np  = $_POST['new_password'] ?? '';
        $cf  = $_POST['confirm_password'] ?? '';
        $u = $pdo->prepare('SELECT password FROM users WHERE id=?'); $u->execute([auth_user()['id']]);
        if (!password_verify($cur, $u->fetch()['password'])) $errors[] = 'Current password is incorrect.';
        elseif (strlen($np) < 8) $errors[] = 'New password must be at least 8 characters.';
        elseif ($np !== $cf) $errors[] = 'New passwords do not match.';
        else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($np, PASSWORD_DEFAULT), auth_user()['id']]);
            log_activity('password_changed', $sp['name'] . ' changed password');
            flash('Password updated.');
            redirect('portal/profile.php');
        }
    } else {
        $v = [
            'title'            => clean($_POST['title'] ?? '', 120),
            'bio'              => clean($_POST['bio'] ?? '', 4000),
            'email'            => clean($_POST['email'] ?? '', 190),
            'phone'            => clean($_POST['phone'] ?? '', 40),
            'specialization'   => clean($_POST['specialization'] ?? '', 255),
            'facebook'         => clean($_POST['facebook'] ?? '', 255) ?: null,
            'instagram'        => clean($_POST['instagram'] ?? '', 255) ?: null,
            'linkedin'         => clean($_POST['linkedin'] ?? '', 255) ?: null,
            'twitter'          => clean($_POST['twitter'] ?? '', 255) ?: null,
        ];
        if ($v['email'] !== '' && !valid_email($v['email'])) $errors[] = 'Invalid email address.';
        if ($v['phone'] !== '' && !valid_phone($v['phone'])) $errors[] = 'Invalid phone number.';
        $photoPath = $sp['photo'];
        if (!$errors) {
            try { $p = handle_image_upload($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'agents'); if ($p) $photoPath = $p; }
            catch (Throwable $e) { $errors[] = $e->getMessage(); }
        }
        if (!$errors) {
            $pdo->prepare('UPDATE salespersons SET title=?,bio=?,email=?,phone=?,photo=?,specialization=?,facebook=?,instagram=?,linkedin=?,twitter=? WHERE id=?')
                ->execute([$v['title'],$v['bio'],$v['email'],$v['phone'],$photoPath,$v['specialization'],$v['facebook'],$v['instagram'],$v['linkedin'],$v['twitter'],$spid]);
            log_activity('profile_updated', $sp['name'] . ' updated their profile');
            flash('Profile updated.');
            redirect('portal/profile.php');
        }
        $sp = array_merge($sp, $v, ['photo' => $photoPath]);
    }
}

$stats = [
    'listings' => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE salesperson_id=$spid")->fetchColumn(),
    'sold'     => (int)$pdo->query("SELECT COUNT(*) FROM properties WHERE salesperson_id=$spid AND status='Sold'")->fetchColumn(),
    'appts'    => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE salesperson_id=$spid AND status='Completed'")->fetchColumn(),
];

$admTitle = 'My Profile'; $active = 'profile';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<?php foreach ($errors as $er): ?><div class="alert err"><?= e($er) ?></div><?php endforeach; ?>

<div class="grid-2" style="grid-template-columns:2fr 1fr">
  <form method="post" enctype="multipart/form-data" class="card" style="margin-bottom:0">
    <?= csrf_field() ?>
    <div class="card-h"><h3>Professional Profile</h3><div class="sub">Shown on your public agent page</div></div>
    <div class="card-b frm-grid">
      <div class="fld"><label>Full Name</label><input type="text" value="<?= e($sp['name']) ?>" disabled><span class="hint">Contact admin to change your name.</span></div>
      <div class="fld"><label>Professional Title</label><input type="text" name="title" value="<?= e($sp['title']) ?>" maxlength="120"></div>
      <div class="fld"><label>Public Email</label><input type="email" name="email" value="<?= e($sp['email']) ?>" maxlength="190"></div>
      <div class="fld"><label>Public Phone</label><input type="text" name="phone" value="<?= e($sp['phone']) ?>" maxlength="40"></div>
      <div class="fld"><label>Areas of Specialization</label><input type="text" name="specialization" value="<?= e($sp['specialization']) ?>" maxlength="255"></div>
      <div class="fld"><label>Profile Photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
      <div class="fld full"><label>Biography</label><textarea name="bio" rows="7" maxlength="4000"><?= e($sp['bio']) ?></textarea></div>
      <div class="fld"><label>Facebook</label><input type="url" name="facebook" value="<?= e($sp['facebook']) ?>"></div>
      <div class="fld"><label>Instagram</label><input type="url" name="instagram" value="<?= e($sp['instagram']) ?>"></div>
      <div class="fld"><label>LinkedIn</label><input type="url" name="linkedin" value="<?= e($sp['linkedin']) ?>"></div>
      <div class="fld"><label>Twitter / X</label><input type="url" name="twitter" value="<?= e($sp['twitter']) ?>"></div>
    </div>
    <div class="card-b" style="padding-top:0">
      <button class="btn" type="submit"><?= icon('check', 15) ?> Save Profile</button>
      <a class="btn btn-ghost" href="<?= url('agent.php?id=' . $spid) ?>" target="_blank" style="margin-left:8px"><?= icon('eye', 14) ?> View Public Profile</a>
    </div>
  </form>

  <div>
    <div class="card">
      <div class="card-b" style="text-align:center;padding:30px">
        <img src="<?= e($sp['photo'] ? url($sp['photo']) : asset('img/no-image.svg')) ?>" alt="" style="width:110px;height:126px;object-fit:cover;border-radius:8px;margin:0 auto 16px">
        <h3 style="font-size:22px"><?= e($sp['name']) ?></h3>
        <div style="color:var(--adm-gold);font-size:11px;letter-spacing:.2em;text-transform:uppercase;margin:4px 0 16px"><?= e($sp['title']) ?></div>
        <div style="display:flex;justify-content:center;gap:26px;border-top:1px solid var(--adm-line);padding-top:18px">
          <div><b style="font-family:var(--ff-d);font-size:24px"><?= $stats['listings'] ?></b><br><small style="color:var(--adm-muted);font-size:11px">LISTINGS</small></div>
          <div><b style="font-family:var(--ff-d);font-size:24px"><?= $stats['sold'] ?></b><br><small style="color:var(--adm-muted);font-size:11px">SOLD</small></div>
          <div><b style="font-family:var(--ff-d);font-size:24px"><?= $stats['appts'] ?></b><br><small style="color:var(--adm-muted);font-size:11px">VIEWINGS DONE</small></div>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-h"><h3>Change Password</h3></div>
      <div class="card-b">
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="act" value="password">
          <div class="fld" style="margin-bottom:12px"><label>Current Password</label><input type="password" name="current_password" required></div>
          <div class="fld" style="margin-bottom:12px"><label>New Password</label><input type="password" name="new_password" required placeholder="min. 8 characters"></div>
          <div class="fld" style="margin-bottom:16px"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div>
          <button class="btn btn-ghost" type="submit" style="width:100%">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
