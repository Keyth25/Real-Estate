<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $keys = ['site_name','tagline','contact_email','contact_phone','contact_mobile','office_address','office_hours',
             'facebook','instagram','linkedin','twitter','currency','hero_title','hero_subtitle','about_text','items_per_page'];
    foreach ($keys as $k) {
        if (array_key_exists($k, $_POST)) save_setting($k, clean((string)$_POST[$k], 2000));
    }
    // hero image upload
    try {
        $hero = handle_image_upload($_FILES['hero_image'] ?? ['error' => UPLOAD_ERR_NO_FILE], 'properties');
        if ($hero) save_setting('hero_image', $hero);
    } catch (Throwable $e) { flash('Hero image: ' . $e->getMessage(), 'error'); }

    // admin password change
    $np = $_POST['new_password'] ?? '';
    if ($np !== '') {
        if (strlen($np) < 8) flash('New admin password must be at least 8 characters.', 'error');
        elseif ($np !== ($_POST['confirm_password'] ?? '')) flash('Passwords do not match.', 'error');
        else {
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($np, PASSWORD_DEFAULT), auth_user()['id']]);
            log_activity('password_changed', 'Admin password updated');
            flash('Admin password updated.');
        }
    }
    log_activity('settings_saved', 'Site settings updated');
    flash('Settings saved.');
    redirect('admin/settings.php');
}

// password strength for users
$admTitle = 'Settings'; $active = 'settings';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<form method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<div class="grid-2" style="grid-template-columns:1fr 1fr">
  <div>
    <div class="card">
      <div class="card-h"><h3>Branding</h3></div>
      <div class="card-b">
        <div class="fld" style="margin-bottom:14px"><label>Site Name</label><input type="text" name="site_name" value="<?= e(setting('site_name')) ?>" maxlength="100"></div>
        <div class="fld" style="margin-bottom:14px"><label>Tagline</label><input type="text" name="tagline" value="<?= e(setting('tagline')) ?>" maxlength="200"></div>
        <div class="fld" style="margin-bottom:14px"><label>Currency Symbol</label><input type="text" name="currency" value="<?= e(setting('currency', '₱')) ?>" maxlength="4" style="max-width:90px"></div>
        <div class="fld"><label>Items Per Page (listings)</label><input type="number" name="items_per_page" value="<?= e(setting('items_per_page', '9')) ?>" min="3" max="30" style="max-width:110px"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-h"><h3>Homepage Hero</h3></div>
      <div class="card-b">
        <div style="aspect-ratio:16/8;border-radius:5px;overflow:hidden;margin-bottom:14px;background:var(--adm-bg)">
          <img id="heroPrev" src="<?= url(setting('hero_image')) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
        </div>
        <div class="fld" style="margin-bottom:14px"><label>Hero Image</label><input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp" onchange="document.getElementById('heroPrev').src=URL.createObjectURL(this.files[0])"></div>
        <div class="fld" style="margin-bottom:14px"><label>Hero Title</label><input type="text" name="hero_title" value="<?= e(setting('hero_title')) ?>" maxlength="190"></div>
        <div class="fld"><label>Hero Subtitle</label><input type="text" name="hero_subtitle" value="<?= e(setting('hero_subtitle')) ?>" maxlength="255"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-h"><h3>About Page Text</h3></div>
      <div class="card-b"><div class="fld"><label>Company Description</label><textarea name="about_text" rows="5"><?= e(setting('about_text')) ?></textarea></div></div>
    </div>
  </div>
  <div>
    <div class="card">
      <div class="card-h"><h3>Contact Information</h3><div class="sub">Shown in footer & contact page</div></div>
      <div class="card-b">
        <div class="fld" style="margin-bottom:14px"><label>Email</label><input type="email" name="contact_email" value="<?= e(setting('contact_email')) ?>"></div>
        <div class="frm-grid">
          <div class="fld" style="margin-bottom:14px"><label>Phone</label><input type="text" name="contact_phone" value="<?= e(setting('contact_phone')) ?>"></div>
          <div class="fld" style="margin-bottom:14px"><label>Mobile</label><input type="text" name="contact_mobile" value="<?= e(setting('contact_mobile')) ?>"></div>
        </div>
        <div class="fld" style="margin-bottom:14px"><label>Office Address</label><input type="text" name="office_address" value="<?= e(setting('office_address')) ?>"></div>
        <div class="fld"><label>Office Hours</label><input type="text" name="office_hours" value="<?= e(setting('office_hours')) ?>"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-h"><h3>Social Media</h3></div>
      <div class="card-b">
        <div class="fld" style="margin-bottom:14px"><label>Facebook</label><input type="url" name="facebook" value="<?= e(setting('facebook')) ?>"></div>
        <div class="fld" style="margin-bottom:14px"><label>Instagram</label><input type="url" name="instagram" value="<?= e(setting('instagram')) ?>"></div>
        <div class="fld" style="margin-bottom:14px"><label>LinkedIn</label><input type="url" name="linkedin" value="<?= e(setting('linkedin')) ?>"></div>
        <div class="fld"><label>Twitter / X</label><input type="url" name="twitter" value="<?= e(setting('twitter')) ?>"></div>
      </div>
    </div>
    <div class="card">
      <div class="card-h"><h3>Admin Security</h3><div class="sub">Change your password</div></div>
      <div class="card-b">
        <div class="frm-grid">
          <div class="fld"><label>New Password</label><input type="password" name="new_password" autocomplete="new-password" placeholder="min. 8 characters"></div>
          <div class="fld"><label>Confirm Password</label><input type="password" name="confirm_password" autocomplete="new-password"></div>
        </div>
      </div>
    </div>
    <div class="card"><div class="card-b">
      <button class="btn" type="submit" style="width:100%"><?= icon('check', 15) ?> Save All Settings</button>
    </div></div>
  </div>
</div>
</form>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
