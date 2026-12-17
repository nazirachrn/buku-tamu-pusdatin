<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Sesi admin berakhir. Silakan login kembali.']);
    exit;
}

$pdo = getDB();
$action = isset($_REQUEST['action']) ? trim((string)$_REQUEST['action']) : '';

if ($action === 'lookup') {
    $raw = isset($_GET['code']) ? trim((string)$_GET['code']) : '';
    if (strpos($raw, 'id=') !== false) {
        parse_str((string)parse_url($raw, PHP_URL_QUERY), $qParams);
        if (!empty($qParams['id'])) {
            $raw = trim((string)$qParams['id']);
        }
    } elseif (strpos($raw, '/success/') !== false) {
        $parts = explode('/success/', $raw);
        $raw = trim(explode('?', explode('#', end($parts))[0])[0]);
    }

    if ($raw === '') {
        echo json_encode(['ok' => false, 'message' => 'Kode tiket kosong.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE `id` = ? OR `visit_number` = ? LIMIT 1");
    $stmt->execute([$raw, $raw]);
    $visit = $stmt->fetch();

    if (!$visit) {
        echo json_encode(['ok' => false, 'message' => 'Data kunjungan untuk "' . $raw . '" tidak ditemukan.']);
        exit;
    }

    echo json_encode(['ok' => true, 'visit' => $visit]);
    exit;
}

if ($action === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $visitId = isset($_POST['visit_id']) ? trim((string)$_POST['visit_id']) : '';
    $rating = isset($_POST['rating']) && $_POST['rating'] !== '' ? (int)$_POST['rating'] : null;
    $feedback = isset($_POST['feedback']) ? trim((string)$_POST['feedback']) : '';

    if ($visitId === '') {
        echo json_encode(['ok' => false, 'message' => 'ID kunjungan tidak valid.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM `visits` WHERE `id` = ? LIMIT 1");
    $stmt->execute([$visitId]);
    $visit = $stmt->fetch();

    if (!$visit) {
        echo json_encode(['ok' => false, 'message' => 'Data kunjungan tidak ditemukan.']);
        exit;
    }

    if ($visit['status'] === 'Selesai') {
        echo json_encode(['ok' => true, 'visit' => $visit]);
        exit;
    }

    $durationMins = max(0, (int)round((time() - strtotime($visit['check_in_time'])) / 60));
    if ($rating !== null && ($rating < 1 || $rating > 5)) {
        $rating = 5;
    }

    $upd = $pdo->prepare("
        UPDATE `visits`
        SET `status` = 'Selesai',
            `check_out_time` = NOW(),
            `duration` = ?,
            `rating` = ?,
            `feedback` = ?
        WHERE `id` = ?
    ");
    $upd->execute([$durationMins, $rating, $feedback !== '' ? $feedback : null, $visitId]);

    logActivity('Check-out (QR)', 'Petugas check-out ' . $visit['visit_number'] . ' (' . $visit['guest_name'] . ')', currentAdminName());

    $stmt->execute([$visitId]);
    $updated = $stmt->fetch();
    echo json_encode(['ok' => true, 'visit' => $updated]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'message' => 'Permintaan tidak valid.']);
