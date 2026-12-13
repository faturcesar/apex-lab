<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/telemetry_engine.php';

require_login();
$userId = (int) $_SESSION['user_id'];
$prefs = get_user_prefs();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('rose', 'Token keamanan tidak valid.');
    header('Location: index.php');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add_set') {
    $sessionId = (int) ($_POST['session_id'] ?? 0);
    $exerciseId = (int) ($_POST['exercise_id'] ?? 0);
    $rawWeight = max(0, (float) ($_POST['weight'] ?? 0));
    $reps = max(1, (int) ($_POST['reps'] ?? 1));
    $rpe = max(1.0, min(10.0, (float) ($_POST['rpe'] ?? 8.0)));

    $check = $pdo->prepare("SELECT id FROM workout_sessions WHERE id = :id AND user_id = :user_id LIMIT 1");
    $check->execute(['id' => $sessionId, 'user_id' => $userId]);
    if (!$check->fetch() || $exerciseId <= 0) {
        set_flash('rose', 'Data sesi atau gerakan tidak ditemukan.');
        header('Location: index.php');
        exit;
    }

    $weightKg = to_kg($rawWeight, $prefs['unit']);
    $prFlag = is_new_pr($pdo, $userId, $exerciseId, $weightKg, $reps) ? 1 : 0;

    $orderStmt = $pdo->prepare("SELECT COALESCE(MAX(set_order), 0) + 1 AS next_order FROM exercise_sets WHERE session_id = :session_id");
    $orderStmt->execute(['session_id' => $sessionId]);
    $nextOrder = (int) $orderStmt->fetchColumn();

    $insert = $pdo->prepare("
        INSERT INTO exercise_sets (session_id, exercise_id, set_order, weight, reps, rpe, is_pr)
        VALUES (:session_id, :exercise_id, :set_order, :weight, :reps, :rpe, :is_pr)
    ");
    $insert->execute([
        'session_id' => $sessionId,
        'exercise_id' => $exerciseId,
        'set_order' => $nextOrder,
        'weight' => $weightKg,
        'reps' => $reps,
        'rpe' => $rpe,
        'is_pr' => $prFlag
    ]);

    set_flash('cyan', $prFlag ? 'NEW PERSONAL RECORD tercatat! Set tersimpan.' : 'Set latihan berhasil dicatat.');
} elseif ($action === 'delete_set') {
    $setId = (int) ($_POST['set_id'] ?? 0);
    $stmt = $pdo->prepare("
        DELETE es FROM exercise_sets es
        JOIN workout_sessions ws ON es.session_id = ws.id
        WHERE es.id = :set_id AND ws.user_id = :user_id
    ");
    $stmt->execute(['set_id' => $setId, 'user_id' => $userId]);
    set_flash('amber', 'Set latihan dihapus.');
}

header('Location: index.php');
exit;
