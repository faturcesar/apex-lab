<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/telemetry_engine.php';

require_login();
$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('rose', 'Permintaan tidak valid atau token kadaluarsa.');
    header('Location: index.php');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'create_session') {
    $title = trim($_POST['title'] ?? '');
    $sessionDate = $_POST['session_date'] ?? date('Y-m-d');
    $status = in_array($_POST['status'] ?? '', ['PLANNED', 'ACTIVE', 'COMPLETED'], true) ? $_POST['status'] : 'PLANNED';
    $notes = trim($_POST['notes'] ?? '');

    if ($title === '') {
        set_flash('rose', 'Judul misi/sesi latihan wajib diisi.');
        header('Location: index.php');
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO workout_sessions (user_id, title, session_date, status, notes)
        VALUES (:user_id, :title, :session_date, :status, :notes)
    ");
    $stmt->execute([
        'user_id' => $userId,
        'title' => $title,
        'session_date' => $sessionDate,
        'status' => $status,
        'notes' => $notes
    ]);

    set_flash('cyan', 'Sesi latihan baru ditambahkan ke command queue.');
} elseif ($action === 'update_session') {
    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $sessionDate = $_POST['session_date'] ?? date('Y-m-d');
    $status = in_array($_POST['status'] ?? '', ['PLANNED', 'ACTIVE', 'COMPLETED'], true) ? $_POST['status'] : 'PLANNED';
    $notes = trim($_POST['notes'] ?? '');

    if ($sessionId > 0 && $title !== '') {
        $stmt = $pdo->prepare("
            UPDATE workout_sessions
            SET title = :title, session_date = :session_date, status = :status, notes = :notes
            WHERE id = :id AND user_id = :user_id
        ");
        $stmt->execute([
            'title' => $title,
            'session_date' => $sessionDate,
            'status' => $status,
            'notes' => $notes,
            'id' => $sessionId,
            'user_id' => $userId
        ]);
        set_flash('cyan', 'Data sesi latihan berhasil diperbarui.');
    }
} elseif ($action === 'update_status') {
    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['PLANNED', 'ACTIVE', 'COMPLETED'], true) ? $_POST['status'] : 'PLANNED';

    $stmt = $pdo->prepare("UPDATE workout_sessions SET status = :status WHERE id = :id AND user_id = :user_id");
    $stmt->execute([
        'status' => $status,
        'id' => $sessionId,
        'user_id' => $userId
    ]);
    set_flash('cyan', 'Status sesi diperbarui menjadi ' . $status . '.');
} elseif ($action === 'delete_session') {
    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM workout_sessions WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $sessionId, 'user_id' => $userId]);
    set_flash('amber', 'Sesi latihan dihapus.');
} elseif ($action === 'log_readiness') {
    $sleep = max(0, min(16, (float) ($_POST['sleep_hours'] ?? 7)));
    $soreness = max(1, min(10, (int) ($_POST['soreness_level'] ?? 5)));
    $energy = max(1, min(10, (int) ($_POST['energy_level'] ?? 5)));
    $score = calculate_readiness_score($sleep, $soreness, $energy);

    $stmt = $pdo->prepare("
        INSERT INTO readiness_logs (user_id, log_date, sleep_hours, soreness_level, energy_level, readiness_score)
        VALUES (:user_id, CURDATE(), :sleep, :soreness, :energy, :score)
    ");
    $stmt->execute([
        'user_id' => $userId,
        'sleep' => $sleep,
        'soreness' => $soreness,
        'energy' => $energy,
        'score' => $score
    ]);
    set_flash('cyan', 'Readiness score diperbarui: ' . $score . '/100.');
}

header('Location: index.php');
exit;
