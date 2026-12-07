<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
require_staff();

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$uid = auth_user()['id'];
$role = user_role();

if (!empty($in['all'])) {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? OR role_target = ?')->execute([$uid, $role]);
} elseif (!empty($in['id'])) {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND (user_id = ? OR role_target = ?)')->execute([(int)$in['id'], $uid, $role]);
}
echo json_encode(['ok' => true]);
