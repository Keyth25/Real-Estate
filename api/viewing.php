<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit(json_encode(['ok'=>false,'message'=>'Method not allowed.'])); }
if (!csrf_check()) { http_response_code(419); exit(json_encode(['ok'=>false,'message'=>'Session expired. Please reload the page and try again.'])); }

// Honeypot (bots fill this)
if (!empty($_POST['website'])) exit(json_encode(['ok'=>true,'message'=>'Thank you! Your viewing request has been received.']));

// Rate limit: 5 requests / 10 min / IP
if (!rate_limit_ok('viewing', 5, 600)) {
    exit(json_encode(['ok'=>false,'message'=>'Too many requests. Please wait a few minutes and try again.']));
}

$errors = [];
$propertyId = (int)($_POST['property_id'] ?? 0);
$name  = clean($_POST['customer_name'] ?? '', 150);
$email = clean($_POST['customer_email'] ?? '', 190);
$phone = clean($_POST['customer_phone'] ?? '', 40);
$date  = clean($_POST['preferred_date'] ?? '', 12);
$time  = clean($_POST['preferred_time'] ?? '', 20);
$msg   = clean($_POST['message'] ?? '', 1000);

$prop = $propertyId ? get_property($propertyId) : null;
if (!$prop || !$prop['published']) $errors['property_id'] = 'Please select a valid property.';
elseif ($prop['status'] !== 'Available') $errors['property_id'] = 'This property is no longer available for viewing.';
if ($name === '' || mb_strlen($name) < 2) $errors['customer_name'] = 'Please enter your full name.';
if (!valid_email($email)) $errors['customer_email'] = 'Please enter a valid email address.';
if (!valid_phone($phone)) $errors['customer_phone'] = 'Please enter a valid contact number.';
$dt = DateTime::createFromFormat('Y-m-d', $date);
if (!$dt || $dt->format('Y-m-d') !== $date) $errors['preferred_date'] = 'Please choose a valid date.';
elseif ($date < date('Y-m-d')) $errors['preferred_date'] = 'Viewing date must be in the future.';
elseif ($date > date('Y-m-d', strtotime('+90 days'))) $errors['preferred_date'] = 'Please choose a date within the next 90 days.';
$validTimes = ['09:00 AM','10:30 AM','01:00 PM','02:30 PM','04:30 PM'];
if (!in_array($time, $validTimes, true)) $errors['preferred_time'] = 'Please choose a valid time slot.';

if ($errors) exit(json_encode(['ok'=>false,'message'=>'Please correct the highlighted fields.','errors'=>$errors]));

$pdo = db();

// Duplicate request guard: same email + property + date within 24h
$dup = $pdo->prepare("SELECT id FROM appointments WHERE customer_email=? AND property_id=? AND preferred_date=? AND status NOT IN ('Cancelled') AND created_at > NOW() - INTERVAL 1 DAY");
$dup->execute([$email, $propertyId, $date]);
if ($dup->fetch()) exit(json_encode(['ok'=>false,'message'=>'You already have a pending request for this property on that date. We will confirm shortly.']));

rate_limit_hit('viewing');

$spId = $prop['salesperson_id'];
$ins = $pdo->prepare("INSERT INTO appointments (property_id,salesperson_id,customer_name,customer_email,customer_phone,preferred_date,preferred_time,message,status,history) VALUES (?,?,?,?,?,?,?,?,'Pending',?)");
$ins->execute([$propertyId,$spId,$name,$email,$phone,$date,$time,$msg ?: null, json_encode([['at'=>date('c'),'by'=>$name,'note'=>'Request submitted via website.']])]);
$apptId = (int)$pdo->lastInsertId();

// Notifications
$sum = "$name requested a viewing of {$prop['name']} on " . date('M j, Y', strtotime($date)) . " at $time";
notify_admins('New viewing request', $sum, 'appointment', 'admin/appointments.php');
notify_salesperson($spId, 'New viewing request', $sum, 'appointment', 'portal/appointments.php');
log_activity('appointment_created', $sum);

echo json_encode(['ok'=>true,'message'=>"Thank you, $name! Your viewing request for {$prop['name']} on " . date('F j, Y', strtotime($date)) . " at $time has been received. Reference #TS-$apptId. We will confirm by email or phone within 24 hours."]);
