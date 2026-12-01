<?php
// Environment variables are supported. .env.example lists placeholders for hosts
// that provide environment configuration. Never commit real secrets.
define('ADMIN_PASSWORD', getenv('ADMIN_PASSWORD') !== false ? getenv('ADMIN_PASSWORD') : 'admin123');
define('TOTAL_FLOORS', (int)(getenv('TOTAL_FLOORS') !== false ? getenv('TOTAL_FLOORS') : 3));

// MySQL (phpMyAdmin) settings. XAMPP default: user root, empty password
define('DB_HOST', getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost');
define('DB_NAME', getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'entry_system');
define('DB_USER', getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('TIMEZONE', 'Asia/Kolkata');
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024); // 10 MB
define('MAX_IMAGE_PIXELS', 20000000);
// =================================================

date_default_timezone_set(TIMEZONE);
session_start();

define('UPLOAD_DIR', __DIR__ . '/uploads/');

function db() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        // Tables are created automatically on first run (same as schema.sql)
        $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            token_hash CHAR(64) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            created_at DATETIME NOT NULL,
            last_seen_at DATETIME NOT NULL,
            INDEX idx_phone (phone)
        ) CHARACTER SET utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            floor TINYINT NOT NULL,
            purpose VARCHAR(150) DEFAULT NULL,
            photo VARCHAR(100) NOT NULL,
            visitor_profile_id INT DEFAULT NULL,
            public_consent TINYINT(1) NOT NULL DEFAULT 0,
            consent_at DATETIME DEFAULT NULL,
            entered_at DATETIME NOT NULL,
            ip VARCHAR(45) DEFAULT NULL,
            INDEX idx_time (entered_at)
        ) CHARACTER SET utf8mb4");
        // Lightweight in-app migration for databases created by an earlier version.
        $columns = $pdo->query("SHOW COLUMNS FROM visitors")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('visitor_profile_id', $columns, true)) {
            $pdo->exec("ALTER TABLE visitors ADD COLUMN visitor_profile_id INT DEFAULT NULL");
        }
        if (!in_array('public_consent', $columns, true)) {
            $pdo->exec("ALTER TABLE visitors ADD COLUMN public_consent TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!in_array('consent_at', $columns, true)) {
            $pdo->exec("ALTER TABLE visitors ADD COLUMN consent_at DATETIME DEFAULT NULL");
        }
    }
    return $pdo;
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function base_url() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $dir . '/';
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_ok($t) { return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$t); }

/** A random, HttpOnly browser cookie identifies a returning visitor without exposing it in URLs. */
function visitor_profile_id() {
    $cookieName = 'visitor_identity';
    $token = isset($_COOKIE[$cookieName]) ? (string)$_COOKIE[$cookieName] : '';
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $token = bin2hex(random_bytes(32));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie($cookieName, $token, [
            'expires' => time() + 365 * 24 * 60 * 60,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $hash = hash('sha256', $token);
    $st = db()->prepare("SELECT id, name, phone FROM visitor_profiles WHERE token_hash = ?");
    $st->execute([$hash]);
    $profile = $st->fetch();
    if ($profile) return ['id' => (int)$profile['id'], 'name' => $profile['name'], 'phone' => $profile['phone']];

    $now = date('Y-m-d H:i:s');
    $st = db()->prepare("INSERT INTO visitor_profiles (token_hash, name, phone, created_at, last_seen_at) VALUES (?,?,?,?,?)");
    $st->execute([$hash, '', '', $now, $now]);
    return ['id' => (int)db()->lastInsertId(), 'name' => '', 'phone' => ''];
}

function update_visitor_profile($id, $name, $phone) {
    $st = db()->prepare("UPDATE visitor_profiles SET name=?, phone=?, last_seen_at=? WHERE id=?");
    $st->execute([$name, $phone, date('Y-m-d H:i:s'), $id]);
}

/** Validate, auto-rotate, shrink and save an uploaded image. Returns filename or false. */
function save_photo($tmp) {
    if (!is_uploaded_file($tmp)) return false;
    $info = @getimagesize($tmp);
    if (!$info) return false;
    if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > MAX_IMAGE_PIXELS) return false;
    $type = $info[2];
    $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
    if (!in_array($type, $allowed, true)) return false;

    $base = bin2hex(random_bytes(10));

    if (function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
        switch ($type) {
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($tmp); break;
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng($tmp);  break;
            case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false; break;
            default:             $img = @imagecreatefromgif($tmp);
        }
        if ($img) {
            // Fix phone camera rotation
            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($tmp);
                if (!empty($exif['Orientation'])) {
                    $deg = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation']] ?? 0;
                    if ($deg) { $rot = imagerotate($img, $deg, 0); if ($rot) $img = $rot; }
                }
            }
            $w = imagesx($img); $h = imagesy($img); $max = 900;
            if ($w > $max || $h > $max) {
                $r = min($max / $w, $max / $h);
                $nw = (int)($w * $r); $nh = (int)($h * $r);
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                $img = $dst;
            }
            $name = $base . '.jpg';
            if (imagejpeg($img, UPLOAD_DIR . $name, 85)) return $name;
        }
        return false;
    }

    // Fallback without GD: store as-is with a safe extension
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$type];
    $name = $base . '.' . $ext;
    return move_uploaded_file($tmp, UPLOAD_DIR . $name) ? $name : false;
}
