<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(json_encode(['ok'=>false,'message'=>'Method not allowed.'])); }
if (!csrf_check()) { http_response_code(419); exit(json_encode(['ok'=>false,'message'=>'Session expired. Please reload the page and try again.'])); }

if (!empty($_POST['website'])) exit(json_encode(['ok'=>true,'message'=>'Thank you! Your inquiry has been sent.']));

if (!rate_limit_ok('inquiry', 6, 600)) {
    exit(json_encode(['ok'=>false,'message'=>'Too many submissions. Please wait a few minutes and try again.']));
}

$errors = [];
$name    = clean($_POST['name'] ?? '', 150);
$email   = clean($_POST['email'] ?? '', 190);
$phone   = clean($_POST['phone'] ?? '', 40);
$subject = clean($_POST['subject'] ?? '', 190);
$msg     = clean($_POST['message'] ?? '', 2000);
$propId  = (int)($_POST['property_id'] ?? 0) ?: null;
$spId    = (int)($_POST['salesperson_id'] ?? 0) ?: null;

if ($name === '' || mb_strlen($name) < 2) $errors['name'] = 'Please enter your full name.';
if (!valid_email($email)) $errors['email'] = 'Please enter a valid email address.';
if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Please enter a valid contact number.';
if ($subject === '') $errors['subject'] = 'Please choose a subject.';
if (mb_strlen($msg) < 10) $errors['message'] = 'Please write a short message (at least 10 characters).';
if ($propId && !get_property($propId)) $propId = null;
if ($spId && !get_salesperson($spId)) $spId = null;

if ($errors) exit(json_encode(['ok'=>false,'message'=>'Please correct the highlighted fields.','errors'=>$errors]));

$pdo = db();

// Duplicate/spam guard: same email + subject within 5 minutes
$dup = $pdo->prepare("SELECT id FROM inquiries WHERE email=? AND subject=? AND created_at > NOW() - INTERVAL 5 MINUTE");
$dup->execute([$email, $subject]);
if ($dup->fetch()) exit(json_encode(['ok'=>false,'message'=>'A similar inquiry was already sent. Our team will reply shortly.']));

rate_limit_hit('inquiry');

$ins = $pdo->prepare("INSERT INTO inquiries (name,email,phone,subject,property_id,salesperson_id,message,status,source) VALUES (?,?,?,?,?,?,?,'New','website')");
$ins->execute([$name,$email,$phone ?: null,$subject,$propId,$spId,$msg]);
$inqId = (int)$pdo->lastInsertId();

$sum = "$name — $subject";
notify_admins('New inquiry', $sum, 'inquiry', 'admin/inquiries.php');
notify_salesperson($spId, 'New inquiry assigned to you', $sum, 'inquiry', 'portal/inquiries.php');
log_activity('inquiry_created', $sum);

echo json_encode(['ok'=>true,'message'=>"Thank you, $name! Your inquiry has been sent (Ref #IN-$inqId). A consultant will reach out within one business day."]);
