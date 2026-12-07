<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : (is_salesperson() ? 'portal/index.php' : 'index.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Session expired. Please try again.';
    } elseif (!rate_limit_ok('login', 8, 300)) {
        $error = 'Too many attempts. Please wait a few minutes.';
    } else {
        rate_limit_hit('login');
        $email = clean($_POST['email'] ?? '', 190);
        $pass  = $_POST['password'] ?? '';
        if (attempt_login($email, $pass)) {
            redirect(is_admin() ? 'admin/index.php' : 'portal/index.php');
        }
        $error = 'Invalid credentials or inactive account.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Sign In — <?= e(setting('site_name', 'threestack')) ?></title>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<div class="login-wrap">
  <div class="login-visual">
    <img src="<?= url('uploads/properties/prop-01.jpg') ?>" alt="">
    <div class="lv-body">
      <a class="logo" href="<?= url('index.php') ?>" style="color:#fff;margin-bottom:30px"><span class="mark">T</span><span><?= e(setting('site_name')) ?></span></a>
      <h2>Manage the collection behind the curtain.</h2>
      <p style="color:rgba(255,255,255,.7);margin-top:12px;font-weight:300">Property listings, appointments, inquiries and site content — one elegant dashboard.</p>
    </div>
  </div>
  <div class="login-form">
    <div class="box">
      <a class="logo" href="<?= url('index.php') ?>"><span class="mark">T</span><span><?= e(setting('site_name')) ?></span></a>
      <h3>Welcome Back</h3>
      <p class="sub">Sign in to your staff account</p>
      <?php if ($error): ?><div class="inline-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="fld"><label>Email Address</label><input type="email" name="email" required autofocus placeholder="you@threestack.com" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="fld"><label>Password</label><input type="password" name="password" required placeholder="••••••••"></div>
        <button class="btn btn-block" type="submit">Sign In</button>
      </form>
      <p class="fine"><a href="<?= url('index.php') ?>" class="link-arrow" style="justify-content:center">← Back to website</a></p>
      <div class="demo-box">
        <b>Demo credentials</b><br>
        Administrator — admin@threestack.com / admin123<br>
        Salesperson — maria.santos@threestack.com / agent123
      </div>
    </div>
  </div>
</div>
</body>
</html>
