<?php
require_once __DIR__ . '/db.php';

/* ---------------- Output helpers ---------------- */
function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}
function asset(string $path): string {
    return BASE_URL . '/assets/' . ltrim($path, '/');
}
function redirect(string $path): void {
    if (!preg_match('#^https?://#', $path)) $path = url($path);
    header('Location: ' . $path);
    exit;
}
function current_page(): string {
    return basename($_SERVER['SCRIPT_NAME'] ?? '');
}

/* ---------------- Settings ---------------- */
function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM system_settings') as $r) {
                $cache[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) { /* settings table may not exist yet */ }
    }
    return $cache[$key] ?? $default;
}
function save_setting(string $key, string $value): void {
    $s = db()->prepare('INSERT INTO system_settings (setting_key, setting_value) VALUES (?,?)
                        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $s->execute([$key, $value]);
}

/* ---------------- Formatting ---------------- */
function money(float|int|string $n): string {
    return setting('currency', '₱') . number_format((float)$n);
}
function money_short(float|int|string $n): string {
    $n = (float)$n;
    if ($n >= 1_000_000) return setting('currency', '₱') . rtrim(rtrim(number_format($n / 1_000_000, 1), '0'), '.') . 'M';
    if ($n >= 1_000)     return setting('currency', '₱') . rtrim(rtrim(number_format($n / 1_000, 1), '0'), '.') . 'K';
    return setting('currency', '₱') . number_format($n);
}
function area_fmt(?float $a): string {
    return $a ? number_format($a, 0) . ' sqm' : '—';
}
function date_fmt(?string $d, string $f = 'M j, Y'): string {
    return $d ? date($f, strtotime($d)) : '—';
}
function time_ago(?string $dt): string {
    if (!$dt) return '—';
    $diff = time() - strtotime($dt);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($dt));
}
function status_class(string $s): string {
    return 'st-' . strtolower(str_replace(' ', '-', $s));
}
function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(substr($p[0], 0, 1) . (isset($p[1]) ? substr(end($p), 0, 1) : ''));
}

/* ---------------- CSRF ---------------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_check(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------------- Flash messages ---------------- */
function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}
function flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------------- Rate limiting (IP-based, DB-backed) ---------------- */
function rate_limit_ok(string $formKey, int $maxAttempts = 5, int $windowSec = 600): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $pdo = db();
    $pdo->exec("DELETE FROM form_attempts WHERE created_at < NOW() - INTERVAL 1 DAY");
    $s = $pdo->prepare("SELECT COUNT(*) c FROM form_attempts WHERE form_key=? AND ip_address=? AND created_at > NOW() - INTERVAL ? SECOND");
    $s->execute([$formKey, $ip, $windowSec]);
    return (int)$s->fetch()['c'] < $maxAttempts;
}
function rate_limit_hit(string $formKey): void {
    db()->prepare("INSERT INTO form_attempts (form_key, ip_address) VALUES (?,?)")
        ->execute([$formKey, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
}

/* ---------------- Validation ---------------- */
function valid_email(string $v): bool {
    return (bool)filter_var($v, FILTER_VALIDATE_EMAIL) && strlen($v) <= 190;
}
function valid_phone(string $v): bool {
    return (bool)preg_match('/^[+0-9][0-9\s\-()]{6,24}$/', $v);
}
function clean(string $v, int $max = 500): string {
    return mb_substr(trim($v), 0, $max);
}

/* ---------------- Domain data helpers ---------------- */
function property_primary_image(array $prop): string {
    if (!empty($prop['primary_image'])) return url($prop['primary_image']);
    return asset('img/no-image.svg');
}
function get_property(int $id): ?array {
    $s = db()->prepare('SELECT p.*, s.name AS sp_name, s.title AS sp_title, s.photo AS sp_photo, s.email AS sp_email, s.phone AS sp_phone
                        FROM properties p LEFT JOIN salespersons s ON s.id = p.salesperson_id WHERE p.id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}
function get_property_images(int $id): array {
    $s = db()->prepare('SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
    $s->execute([$id]);
    return $s->fetchAll();
}
function get_property_amenities(int $id): array {
    $s = db()->prepare('SELECT a.* FROM amenities a JOIN property_amenities pa ON pa.amenity_id = a.id WHERE pa.property_id = ? ORDER BY a.name');
    $s->execute([$id]);
    return $s->fetchAll();
}
function get_salesperson(int $id): ?array {
    $s = db()->prepare('SELECT * FROM salespersons WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}
function all_salespersons(bool $activeOnly = true): array {
    $q = 'SELECT * FROM salespersons' . ($activeOnly ? " WHERE status='active'" : '') . ' ORDER BY featured DESC, name';
    return db()->query($q)->fetchAll();
}

/* ---------------- Notifications ---------------- */
function notify(?int $userId, ?string $roleTarget, string $title, string $message = '', string $type = 'info', ?string $link = null): void {
    db()->prepare('INSERT INTO notifications (user_id, role_target, title, message, type, link) VALUES (?,?,?,?,?,?)')
        ->execute([$userId, $roleTarget, $title, $message, $type, $link]);
}
function notify_admins(string $title, string $message = '', string $type = 'info', ?string $link = null): void {
    notify(null, 'admin', $title, $message, $type, $link);
}
function notify_salesperson(?int $salespersonId, string $title, string $message = '', string $type = 'info', ?string $link = null): void {
    if (!$salespersonId) return;
    $s = db()->prepare('SELECT user_id FROM salespersons WHERE id = ?');
    $s->execute([$salespersonId]);
    $uid = $s->fetch()['user_id'] ?? null;
    if ($uid) notify((int)$uid, null, $title, $message, $type, $link);
}
function unread_notifications(int $userId, string $role): array {
    $s = db()->prepare('SELECT * FROM notifications WHERE (user_id = ? OR role_target = ?) AND is_read = 0 ORDER BY id DESC LIMIT 20');
    $s->execute([$userId, $role]);
    return $s->fetchAll();
}

/* ---------------- Customer email (best-effort via mail()) ---------------- */
function send_customer_email(string $to, string $subject, string $body): bool {
    if (!valid_email($to)) return false;
    $site = setting('site_name', 'threestack');
    $headers = "From: " . $site . " <" . setting('contact_email', 'noreply@localhost') . ">\r\n"
             . "Reply-To: " . setting('contact_email', 'noreply@localhost') . "\r\n"
             . "Content-Type: text/plain; charset=utf-8\r\n";
    $body = "Dear client,\n\n" . $body . "\n\nWarm regards,\n" . $site . "\n" . setting('contact_phone') . "\n" . setting('contact_email');
    try {
        return @mail($to, "[$site] " . $subject, $body, $headers);
    } catch (Throwable $e) {
        return false;
    }
}
function notify_customer(array $appt, string $type, ?string $newSlot = null): bool {
    $site = setting('site_name', 'threestack');
    $when = $newSlot ?: (date('F j, Y', strtotime($appt['preferred_date'])) . ' at ' . $appt['preferred_time']);
    $msg = match ($type) {
        'confirmed'   => "Great news — your property viewing of \"{$appt['prop_name']}\" has been CONFIRMED for {$when}.",
        'rescheduled' => "Your property viewing of \"{$appt['prop_name']}\" has been RESCHEDULED to {$when}. We apologize for any inconvenience.",
        'cancelled'   => "We're sorry — your property viewing of \"{$appt['prop_name']}\" scheduled for {$when} has been CANCELLED. Please contact us to rebook at your convenience.",
        default       => "Update on your viewing of \"{$appt['prop_name']}\" ({$when}).",
    };
    return send_customer_email($appt['customer_email'], "Viewing " . ucfirst($type) . " — {$appt['prop_name']}", $msg);
}

/* ---------------- Activity log ---------------- */
function log_activity(string $action, string $description = ''): void {
    db()->prepare('INSERT INTO activity_logs (user_id, user_name, action, description) VALUES (?,?,?,?)')
        ->execute([$_SESSION['user']['id'] ?? null, $_SESSION['user']['name'] ?? 'System', $action, mb_substr($description, 0, 250)]);
}

/* ---------------- Image upload ---------------- */
function handle_image_upload(array $file, string $subdir): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (error ' . $file['error'] . ').');
    if ($file['size'] > MAX_UPLOAD_SIZE) throw new RuntimeException('Image exceeds the 6MB limit.');

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) throw new RuntimeException('Only JPG, PNG, WebP or GIF images are allowed.');

    // Re-encode through GD when possible (strips anything malicious).
    $ext = match ($mime) {
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        default      => 'jpg',
    };
    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = $subdir . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    // Re-encode through GD when available (strips anything malicious);
    // otherwise store the file directly — MIME is already verified above
    // and the uploads .htaccess blocks script execution.
    $img = null;
    if (extension_loaded('gd')) {
        $img = match ($mime) {
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            'image/gif'  => @imagecreatefromgif($file['tmp_name']),
            default      => @imagecreatefromjpeg($file['tmp_name']),
        };
    }
    if ($img) {
        // Cap width at 1920px.
        $w = imagesx($img); $h = imagesy($img);
        if ($w > 1920) {
            $nw = 1920; $nh = (int)($h * 1920 / $w);
            $tmp = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($tmp, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img); $img = $tmp;
        }
        $saved = match ($ext) {
            'png'  => imagepng($img, $dest, 8),
            'webp' => imagewebp($img, $dest, 82),
            'gif'  => imagegif($img, $dest),
            default=> imagejpeg($img, $dest, 85),
        };
        imagedestroy($img);
        if (!$saved) throw new RuntimeException('Could not save image.');
    } else {
        if (!move_uploaded_file($file['tmp_name'], $dest)) throw new RuntimeException('Could not store uploaded file.');
    }
    return 'uploads/' . $subdir . '/' . $name;
}

/* ---------------- Pagination ---------------- */
function paginate(int $total, int $perPage, int $page): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    return ['total' => $total, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $perPage, 'per' => $perPage];
}
function page_links(array $pg, string $baseQuery): string {
    if ($pg['pages'] <= 1) return '';
    $html = '<div class="pagination">';
    $build = fn($p) => $baseQuery . (str_contains($baseQuery, '?') ? '&' : '?') . 'page=' . $p;
    if ($pg['page'] > 1) $html .= '<a class="pg-btn" href="' . e($build($pg['page'] - 1)) . '">‹ Prev</a>';
    $start = max(1, $pg['page'] - 2); $end = min($pg['pages'], $pg['page'] + 2);
    if ($start > 1) { $html .= '<a class="pg-btn" href="' . e($build(1)) . '">1</a>'; if ($start > 2) $html .= '<span class="pg-dots">…</span>'; }
    for ($i = $start; $i <= $end; $i++) {
        $html .= $i === $pg['page'] ? '<span class="pg-btn active">' . $i . '</span>' : '<a class="pg-btn" href="' . e($build($i)) . '">' . $i . '</a>';
    }
    if ($end < $pg['pages']) { if ($end < $pg['pages'] - 1) $html .= '<span class="pg-dots">…</span>'; $html .= '<a class="pg-btn" href="' . e($build($pg['pages'])) . '">' . $pg['pages'] . '</a>'; }
    if ($pg['page'] < $pg['pages']) $html .= '<a class="pg-btn" href="' . e($build($pg['page'] + 1)) . '">Next ›</a>';
    return $html . '</div>';
}
