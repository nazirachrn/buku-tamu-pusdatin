<?php
date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'buku_tamu_pusdatin');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Mengembalikan koneksi PDO MySQL dan otomatis menyiapkan tabel & data awal
 * jika database belum pernah diimpor secara manual.
 */
function getDB()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $dsnServer = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
        $pdo = new PDO($dsnServer, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NAME . '`');
        ensureSchemaInitialized($pdo);

        return $pdo;
    } catch (PDOException $ex) {
        http_response_code(500);
        die(
            '<div style="font-family:sans-serif;max-width:520px;margin:48px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">'
            . '<h3 style="margin:0 0 8px;">Koneksi Database MySQL Gagal</h3>'
            . '<p style="margin:0 0 8px;font-size:14px;">Pastikan service <strong>Apache</strong> dan <strong>MySQL</strong> sudah dijalankan di XAMPP Control Panel.</p>'
            . '<p style="margin:0;font-size:12px;color:#7f1d1d;">Detail: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div>'
        );
    }
}

function ensureSchemaInitialized(PDO $pdo)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admins` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `email` VARCHAR(120) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `name` VARCHAR(120) NOT NULL DEFAULT 'Administrator',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `units` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(180) NOT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `visits` (
            `id` CHAR(36) NOT NULL PRIMARY KEY,
            `visit_number` VARCHAR(40) NOT NULL UNIQUE,
            `guest_name` VARCHAR(150) NOT NULL,
            `guest_phone` VARCHAR(40) NOT NULL,
            `guest_email` VARCHAR(120) DEFAULT '',
            `guest_institution` VARCHAR(180) NOT NULL,
            `guest_position` VARCHAR(120) DEFAULT '',
            `target_unit` VARCHAR(180) NOT NULL,
            `target_person` VARCHAR(150) DEFAULT '',
            `visit_type` VARCHAR(80) NOT NULL,
            `visit_type_other` VARCHAR(150) DEFAULT '',
            `visit_purpose` TEXT NOT NULL,
            `guest_photo` VARCHAR(255) DEFAULT '',
            `status` VARCHAR(40) NOT NULL DEFAULT 'Sedang Berkunjung',
            `check_in_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `check_out_time` DATETIME NULL DEFAULT NULL,
            `duration` INT NOT NULL DEFAULT 0,
            `auto_checked_out` TINYINT(1) NOT NULL DEFAULT 0,
            `check_out_note` VARCHAR(255) DEFAULT '',
            `rating` TINYINT UNSIGNED NULL DEFAULT NULL,
            `feedback` TEXT NULL,
            INDEX `idx_visit_number` (`visit_number`),
            INDEX `idx_status` (`status`),
            INDEX `idx_check_in` (`check_in_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `activity_logs` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `action` VARCHAR(80) NOT NULL,
            `details` TEXT NOT NULL,
            `user_name` VARCHAR(120) NOT NULL DEFAULT 'Admin Petugas',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM `admins`")->fetchColumn();
    if ($adminCount === 0) {
        $stmt = $pdo->prepare("INSERT INTO `admins` (`email`, `password_hash`, `name`) VALUES (?, ?, ?)");
        $stmt->execute(['admin@pusdatin.go.id', password_hash('admin123', PASSWORD_DEFAULT), 'Admin Petugas']);
    }

    $unitCount = (int)$pdo->query("SELECT COUNT(*) FROM `units`")->fetchColumn();
    if ($unitCount === 0) {
        $defaultUnits = [
            'Bagian Tata Usaha',
            'Bidang Perencanaan Strategi dan Pengelolaan Data',
            'Bidang Layanan dan Sistem Informasi',
            'Bidang Infrastruktur Teknologi dan Keamanan Informasi',
        ];
        $stmt = $pdo->prepare("INSERT INTO `units` (`name`, `is_active`) VALUES (?, 1)");
        foreach ($defaultUnits as $unitName) {
            $stmt->execute([$unitName]);
        }
    }
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function generateUuidV4()
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function generateVisitNumber()
{
    return 'PUS-' . date('Ymd') . '-' . random_int(100, 999);
}

function saveGuestPhotoDataUrl($dataUrl, $visitId)
{
    if (!$dataUrl || strpos($dataUrl, 'data:image/') !== 0) {
        return '';
    }

    $parts = explode(',', $dataUrl, 2);
    if (count($parts) !== 2) {
        return '';
    }

    $binary = base64_decode($parts[1], true);
    if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
        return '';
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'photos';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $visitId) . '.jpg';
    $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;
    if (file_put_contents($fullPath, $binary) === false) {
        return '';
    }

    return 'uploads/photos/' . $safeName;
}

function logActivity($action, $details, $userName = 'Admin Petugas')
{
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO `activity_logs` (`action`, `details`, `user_name`) VALUES (?, ?, ?)");
        $stmt->execute([$action, $details, $userName]);
    } catch (Exception $e) {
        // Jangan menggagalkan aksi utama jika logging gagal
    }
}

function formatTimeWib($dateTimeStr)
{
    if (empty($dateTimeStr)) {
        return '-';
    }
    $ts = strtotime($dateTimeStr);
    return $ts ? date('H:i:s', $ts) : '-';
}

function formatDateIndo($dateTimeStr, $withTime = true)
{
    if (empty($dateTimeStr)) {
        return '-';
    }
    $ts = strtotime($dateTimeStr);
    if (!$ts) {
        return '-';
    }
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $d = date('d', $ts);
    $m = $bulan[(int)date('n', $ts)];
    $y = date('Y', $ts);
    if ($withTime) {
        return "$d $m $y, " . date('H:i:s', $ts);
    }
    return "$d $m $y";
}

function getRatingLabel($rating)
{
    $labels = [
        1 => 'Sangat Kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Puas',
        5 => 'Sangat Puas',
    ];
    $r = (int)$rating;
    return isset($labels[$r]) ? $labels[$r] : 'Puas';
}
