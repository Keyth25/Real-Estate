<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$agent = $id ? get_salesperson($id) : null;
if ($id && !$agent) { flash('Salesperson not found.', 'error'); redirect('admin/salespersons.php'); }
$agentUser = $agent && $agent['user_id'] ? $pdo->prepare('SELECT email,status FROM users WHERE id=?') : null;
$userRow = null;
if ($agentUser) { $agentUser->execute([$agent['user_id']]); $userRow = $agentUser->fetch(); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $v = [
        'name'             => clean($_POST['name'] ?? '', 150),
        'title'            => clean($_POST['title'] ?? '', 120),
        'bio'              => clean($_POST['bio'] ?? '', 4000),
        'email'            => clean($_POST['email'] ?? '', 190),
        'phone'            => clean($_POST['phone'] ?? '', 40),
        'specialization'   => clean($_POST['specialization'] ?? '', 255),
        'experience_years' => min(60, (int)($_POST['experience_years'] ?? 0)),
        'facebook'         => clean($_POST['facebook'] ?? '', 255) ?: null,
        'instagram'        => clean($_POST['instagram'] ?? '', 255) ?: null,
        'linkedin'         => clean($_POST['linkedin'] ?? '', 255) ?: null,
        'twitter'          => clean($_POST['twitter'] ?? '', 255) ?: null,
        'featured'         => isset($_POST['featured']) ? 1 : 0,
        'status'           => in_array($_POST['status'] ?? '', ['active','inactive'], true) ? $_POST['status'] : 'active',
    ];
    $loginEmail  = clean($_POST['login_email'] ?? '', 190);
    $loginPass   = $_POST['login_password'] ?? '';
    $makeAccount = isset($_POST['create_account']);

    if ($v['name'] === '') $errors[] = 'Full name is required.';
    if ($v['email'] !== '' && !valid_email($v['email'])) $errors[] = 'Contact email is invalid.';
    if ($v['phone'] !== '' && !valid_phone($v['phone'])) $errors[] = 'Phone number is invalid.';
    if ($makeAccount && !valid_email($loginEmail)) $errors[] = 'A valid login email is required to create an account.';
    if ($makeAccount && !$id && strlen($loginPass) < 8) $errors[] = 'Account password must be at least 8 characters.';

    // Photo upload
    $photoPath = $agent['photo'] ?? null;
    if (!$errors) {
        try {
            $p = handle_image_upload($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'agents');
            if ($p) $photoPath = $p;
        } catch (Throwable $e) { $errors[] = $e->getMessage(); }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $userId = $agent['user_id'] ?? null;
            if ($makeAccount) {
                // check email availability
                $chk = $pdo->prepare('SELECT id FROM users WHERE email=? AND id<>?');
                $chk->execute([$loginEmail, $userId ?? 0]);
                if ($chk->fetch()) throw new RuntimeException('That login email is already in use.');
                if ($userId) {
                    if ($loginPass !== '') {
                        if (strlen($loginPass) < 8) throw new RuntimeException('Password must be at least 8 characters.');
                        $pdo->prepare('UPDATE users SET email=?, name=?, password=? WHERE id=?')->execute([$loginEmail, $v['name'], password_hash($loginPass, PASSWORD_DEFAULT), $userId]);
                    } else {
                        $pdo->prepare('UPDATE users SET email=?, name=? WHERE id=?')->execute([$loginEmail, $v['name'], $userId]);
                    }
                } else {
                    $pdo->prepare("INSERT INTO users (role_id,name,email,password,status) VALUES (2,?,?,?,'active')")
                        ->execute([$v['name'], $loginEmail, password_hash($loginPass, PASSWORD_DEFAULT)]);
                    $userId = (int)$pdo->lastInsertId();
                }
            }
            if ($id) {
                $pdo->prepare('UPDATE salespersons SET user_id=?,name=?,title=?,bio=?,email=?,phone=?,photo=?,specialization=?,experience_years=?,facebook=?,instagram=?,linkedin=?,twitter=?,featured=?,status=? WHERE id=?')
                    ->execute([$userId,$v['name'],$v['title'],$v['bio'],$v['email'],$v['phone'],$photoPath,$v['specialization'],$v['experience_years'],$v['facebook'],$v['instagram'],$v['linkedin'],$v['twitter'],$v['featured'],$v['status'],$id]);
                if ($userId) $pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$v['status'], $userId]);
            } else {
                $pdo->prepare('INSERT INTO salespersons (user_id,name,title,bio,email,phone,photo,specialization,experience_years,facebook,instagram,linkedin,twitter,featured,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$userId,$v['name'],$v['title'],$v['bio'],$v['email'],$v['phone'],$photoPath,$v['specialization'],$v['experience_years'],$v['facebook'],$v['instagram'],$v['linkedin'],$v['twitter'],$v['featured'],$v['status']]);
                $id = (int)$pdo->lastInsertId();
            }
            $pdo->commit();
            log_activity($id ? 'salesperson_saved' : 'salesperson_created', "Saved consultant: {$v['name']}");
            flash('Salesperson saved.');
            redirect('admin/salesperson-form.php?id=' . $id);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
    $agent = array_merge($agent ?? [], $v, ['photo' => $photoPath]);
}

$props = $id ? $pdo->prepare('SELECT id,name,city,status FROM properties WHERE salesperson_id=?') : null;
$assigned = [];
if ($props) { $props->execute([$id]); $assigned = $props->fetchAll(); }
$apptCount = $id ? (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE salesperson_id=$id")->fetchColumn() : 0;
$inqCount  = $id ? (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE salesperson_id=$id")->fetchColumn() : 0;

function fv2(array $a, string $k): string { return e($a[$k] ?? $_POST[$k] ?? ''); }

$admTitle = $id ? 'Edit Salesperson' : 'Add Salesperson'; $active = 'salespersons';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<?php foreach ($errors as $er): ?><div class="alert err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="grid-2" style="grid-template-columns:2fr 1fr">
    <div>
      <div class="card">
        <div class="card-h"><h3>Profile Information</h3></div>
        <div class="card-b frm-grid">
          <div class="fld"><label>Full Name <i>*</i></label><input type="text" name="name" value="<?= fv2($agent ?? [], 'name') ?>" required maxlength="150"></div>
          <div class="fld"><label>Professional Title</label><input type="text" name="title" value="<?= fv2($agent ?? [], 'title') ?>" placeholder="Senior Property Consultant" maxlength="120"></div>
          <div class="fld"><label>Email (public)</label><input type="email" name="email" value="<?= fv2($agent ?? [], 'email') ?>" maxlength="190"></div>
          <div class="fld"><label>Phone (public)</label><input type="text" name="phone" value="<?= fv2($agent ?? [], 'phone') ?>" maxlength="40"></div>
          <div class="fld"><label>Areas of Specialization</label><input type="text" name="specialization" value="<?= fv2($agent ?? [], 'specialization') ?>" placeholder="e.g. Luxury Condominiums, BGC" maxlength="255"></div>
          <div class="fld"><label>Years of Experience</label><input type="number" name="experience_years" value="<?= fv2($agent ?? [], 'experience_years') ?>" min="0" max="60"></div>
          <div class="fld full"><label>Biography</label><textarea name="bio" rows="6" maxlength="4000"><?= fv2($agent ?? [], 'bio') ?></textarea></div>
        </div>
      </div>
      <div class="card">
        <div class="card-h"><h3>Social Links</h3></div>
        <div class="card-b frm-grid">
          <div class="fld"><label>Facebook</label><input type="url" name="facebook" value="<?= fv2($agent ?? [], 'facebook') ?>" placeholder="https://facebook.com/…"></div>
          <div class="fld"><label>Instagram</label><input type="url" name="instagram" value="<?= fv2($agent ?? [], 'instagram') ?>" placeholder="https://instagram.com/…"></div>
          <div class="fld"><label>LinkedIn</label><input type="url" name="linkedin" value="<?= fv2($agent ?? [], 'linkedin') ?>" placeholder="https://linkedin.com/in/…"></div>
          <div class="fld"><label>Twitter / X</label><input type="url" name="twitter" value="<?= fv2($agent ?? [], 'twitter') ?>" placeholder="https://twitter.com/…"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-h"><h3>Portal Account</h3><div class="sub">Allow this consultant to sign in to the portal</div></div>
        <div class="card-b">
          <div class="fld inline" style="margin-bottom:16px"><input type="checkbox" name="create_account" id="ca" <?= ($userRow || isset($_POST['create_account'])) ? 'checked' : '' ?>><label for="ca">Enable login account for this consultant</label></div>
          <div class="frm-grid">
            <div class="fld"><label>Login Email</label><input type="email" name="login_email" value="<?= e($userRow['email'] ?? '') ?>" placeholder="consultant@threestack.com"></div>
            <div class="fld"><label><?= $userRow ? 'New Password (leave blank to keep)' : 'Password' ?></label><input type="password" name="login_password" autocomplete="new-password" placeholder="min. 8 characters"></div>
          </div>
        </div>
      </div>
    </div>

    <div>
      <div class="card">
        <div class="card-h"><h3>Photo & Status</h3></div>
        <div class="card-b">
          <div style="width:120px;height:140px;border-radius:6px;overflow:hidden;background:var(--adm-bg);margin-bottom:14px">
            <img id="photoPrev" src="<?= e(($agent['photo'] ?? '') ? url($agent['photo']) : asset('img/no-image.svg')) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
          </div>
          <div class="fld"><label>Profile Photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" onchange="document.getElementById('photoPrev').src=URL.createObjectURL(this.files[0])"></div>
          <div class="fld" style="margin-top:14px"><label>Status</label>
            <select name="status"><option value="active" <?= ($agent['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= ($agent['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
          <div class="fld inline" style="margin-top:14px"><input type="checkbox" name="featured" id="feat" <?= !empty($agent['featured']) ? 'checked' : '' ?>><label for="feat">Featured consultant</label></div>
        </div>
      </div>
      <?php if ($id): ?>
      <div class="card">
        <div class="card-h"><h3>Activity</h3></div>
        <div class="card-b">
          <dl class="dl">
            <dt>Assigned listings</dt><dd><?= count($assigned) ?></dd>
            <dt>Appointments</dt><dd><?= $apptCount ?></dd>
            <dt>Inquiries</dt><dd><?= $inqCount ?></dd>
          </dl>
          <?php if ($assigned): ?>
          <div style="margin-top:14px">
            <?php foreach (array_slice($assigned, 0, 6) as $ap): ?>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;padding:6px 0;border-bottom:1px solid #f0ece5">
              <a href="<?= url('admin/property-form.php?id=' . $ap['id']) ?>" style="color:var(--adm-gold)"><?= e($ap['name']) ?></a>
              <span class="st <?= status_class($ap['status']) ?>"><?= e($ap['status']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="card"><div class="card-b">
        <button class="btn" type="submit" style="width:100%"><?= $id ? 'Save Changes' : 'Create Salesperson' ?></button>
        <a class="btn btn-ghost" href="<?= url('admin/salespersons.php') ?>" style="width:100%;margin-top:10px">Cancel</a>
      </div></div>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
