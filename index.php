<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/telemetry_engine.php';

require_login();
$userId = (int) $_SESSION['user_id'];
$prefs = get_user_prefs();
$flash = get_flash();
$token = csrf_token();

$readinessStmt = $pdo->prepare("SELECT * FROM readiness_logs WHERE user_id = :user_id ORDER BY log_date DESC, id DESC LIMIT 1");
$readinessStmt->execute(['user_id' => $userId]);
$latestReadiness = $readinessStmt->fetch() ?: [
    'sleep_hours' => 7.5,
    'soreness_level' => 4,
    'energy_level' => 7,
    'readiness_score' => 78
];
$readinessInfo = readiness_status_label((int) $latestReadiness['readiness_score']);

$sessionsStmt = $pdo->prepare("SELECT * FROM workout_sessions WHERE user_id = :user_id ORDER BY session_date DESC, id DESC");
$sessionsStmt->execute(['user_id' => $userId]);
$sessions = $sessionsStmt->fetchAll();

$exercises = $pdo->query("SELECT * FROM exercises ORDER BY name ASC")->fetchAll();

$setsStmt = $pdo->prepare("
    SELECT es.*, e.name AS exercise_name, e.muscle_group, ws.title AS session_title
    FROM exercise_sets es
    JOIN exercises e ON es.exercise_id = e.id
    JOIN workout_sessions ws ON es.session_id = ws.id
    WHERE ws.user_id = :user_id
    ORDER BY es.id DESC
    LIMIT 15
");
$setsStmt->execute(['user_id' => $userId]);
$recentSets = $setsStmt->fetchAll();

$totalVolumeKg = 0;
foreach ($recentSets as $s) {
    $totalVolumeKg += ((float) $s['weight']) * ((int) $s['reps']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>APEX LAB // Athletic Telemetry Command</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $prefs['view_mode'] === 'COMPACT' ? 'view-compact' : '' ?>">
    <header class="topbar">
        <div class="brand-group">
            <span class="pulse-dot"></span>
            <div>
                <div class="brand-title">APEX LAB // TELEMETRY</div>
                <div class="muted">Operator: <?= htmlspecialchars($_SESSION['full_name']) ?></div>
            </div>
        </div>

        <div class="topbar-controls">
            <select id="cookieUnitSelect" aria-label="Satuan Beban">
                <option value="KG" <?= $prefs['unit'] === 'KG' ? 'selected' : '' ?>>Unit: KG</option>
                <option value="LBS" <?= $prefs['unit'] === 'LBS' ? 'selected' : '' ?>>Unit: LBS</option>
            </select>
            <button type="button" id="toggleViewBtn" class="btn">Density Mode</button>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="bento-grid">
            <section class="panel span-4">
                <div class="panel-header">
                    <span class="panel-title">Daily Readiness Index</span>
                    <span class="badge badge-<?= $readinessInfo['tone'] ?>"><?= $readinessInfo['label'] ?></span>
                </div>
                <div class="readiness-wrap">
                    <div class="score-big mono"><?= (int) $latestReadiness['readiness_score'] ?><span class="muted">/100</span></div>
                    <p class="muted"><?= htmlspecialchars($readinessInfo['advice']) ?></p>
                </div>

                <form method="POST" action="session_action.php" class="stack-form" style="margin-top: 1rem;">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="action" value="log_readiness">
                    <div class="inline-grid cols-3">
                        <label>Tidur (jam)<input type="number" step="0.5" min="0" max="16" name="sleep_hours" value="<?= htmlspecialchars((string) $latestReadiness['sleep_hours']) ?>" required></label>
                        <label>Pegal (1-10)<input type="number" min="1" max="10" name="soreness_level" value="<?= (int) $latestReadiness['soreness_level'] ?>" required></label>
                        <label>Energi (1-10)<input type="number" min="1" max="10" name="energy_level" value="<?= (int) $latestReadiness['energy_level'] ?>" required></label>
                    </div>
                    <button type="submit" class="btn">Update Readiness</button>
                </form>
            </section>

            <section class="panel span-4">
                <div class="panel-header">
                    <span class="panel-title">Rest Clock & Load</span>
                    <span class="badge badge-cyan mono">VOL: <?= format_weight($totalVolumeKg, $prefs['unit']) ?></span>
                </div>
                <div id="restTimer" class="timer-display mono" data-default-rest="<?= $prefs['rest_sec'] ?>">01:30</div>
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <button type="button" id="startRestBtn" class="btn btn-primary">Start</button>
                    <button type="button" id="pauseRestBtn" class="btn">Pause</button>
                    <button type="button" id="resetRestBtn" class="btn">Reset (<?= $prefs['rest_sec'] ?>s)</button>
                </div>
            </section>

            <section class="panel span-4">
                <div class="panel-header">
                    <span class="panel-title">New Training Mission</span>
                </div>
                <form method="POST" action="session_action.php" class="stack-form">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="action" value="create_session">
                    <label>Judul Sesi<input type="text" name="title" placeholder="Contoh: Speed & Power Intervals" required></label>
                    <div class="inline-grid cols-3">
                        <label>Tanggal<input type="date" name="session_date" value="<?= date('Y-m-d') ?>" required></label>
                        <label>Status
                            <select name="status">
                                <option value="PLANNED">PLANNED</option>
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="COMPLETED">COMPLETED</option>
                            </select>
                        </label>
                        <label>Catatan<input type="text" name="notes" placeholder="Fokus teknik..."></label>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Tambah Sesi</button>
                </form>
            </section>

            <section class="panel span-5">
                <div class="panel-header">
                    <span class="panel-title">Log Set & PR Detector</span>
                </div>
                <form method="POST" action="set_action.php" class="stack-form">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="action" value="add_set">
                    <label>Sesi Latihan
                        <select name="session_id" required>
                            <?php foreach ($sessions as $ses): ?>
                                <option value="<?= (int) $ses['id'] ?>"><?= htmlspecialchars($ses['title']) ?> (<?= $ses['session_date'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Gerakan
                        <select name="exercise_id" required>
                            <?php foreach ($exercises as $ex): ?>
                                <option value="<?= (int) $ex['id'] ?>"><?= htmlspecialchars($ex['name']) ?> — <?= htmlspecialchars($ex['muscle_group']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="inline-grid cols-3">
                        <label>Beban (<?= $prefs['unit'] ?>)<input id="setWeight" type="number" step="0.5" min="0" name="weight" value="60" required></label>
                        <label>Reps<input id="setReps" type="number" min="1" name="reps" value="8" required></label>
                        <label>RPE (1-10)<input type="number" step="0.5" min="1" max="10" name="rpe" value="8.0" required></label>
                    </div>
                    <div id="liveCalcOutput" class="calc-preview mono">Volume Set: 0 | Est. 1RM: 0</div>
                    <button type="submit" class="btn btn-primary">Simpan Set</button>
                </form>
            </section>

            <section class="panel span-7">
                <div class="panel-header">
                    <span class="panel-title">Training Sessions Queue</span>
                    <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                        <button type="button" class="btn" data-filter-status="ALL">All</button>
                        <button type="button" class="btn" data-filter-status="ACTIVE">Active</button>
                        <button type="button" class="btn" data-filter-status="PLANNED">Planned</button>
                        <button type="button" class="btn" data-filter-status="COMPLETED">Completed</button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Sesi</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $ses): ?>
                                <tr data-session-status="<?= htmlspecialchars($ses['status']) ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($ses['title']) ?></strong>
                                        <div class="muted"><?= htmlspecialchars($ses['notes'] ?? '') ?></div>
                                    </td>
                                    <td class="mono"><?= htmlspecialchars($ses['session_date']) ?></td>
                                    <td><span class="badge badge-cyan"><?= htmlspecialchars($ses['status']) ?></span></td>
                                    <td style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                                        <button
                                            type="button"
                                            class="btn edit-session-btn"
                                            data-id="<?= (int) $ses['id'] ?>"
                                            data-title="<?= htmlspecialchars($ses['title'], ENT_QUOTES) ?>"
                                            data-date="<?= htmlspecialchars($ses['session_date'], ENT_QUOTES) ?>"
                                            data-status="<?= htmlspecialchars($ses['status'], ENT_QUOTES) ?>"
                                            data-notes="<?= htmlspecialchars($ses['notes'] ?? '', ENT_QUOTES) ?>"
                                        >Edit</button>
                                        <form method="POST" action="session_action.php">
                                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="session_id" value="<?= (int) $ses['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $ses['status'] === 'COMPLETED' ? 'ACTIVE' : 'COMPLETED' ?>">
                                            <button type="submit" class="btn">Toggle Done</button>
                                        </form>
                                        <form method="POST" action="session_action.php" onsubmit="return confirm('Hapus sesi ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                            <input type="hidden" name="action" value="delete_session">
                                            <input type="hidden" name="session_id" value="<?= (int) $ses['id'] ?>">
                                            <button type="submit" class="btn btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel span-12">
                <div class="panel-header">
                    <span class="panel-title">Recent Set Telemetry & PR Log</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Sesi</th>
                                <th>Gerakan</th>
                                <th>Beban</th>
                                <th>Reps</th>
                                <th>RPE</th>
                                <th>Est. 1RM</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSets as $row): ?>
                                <?php $est1rmKg = calculate_epley_1rm((float) $row['weight'], (int) $row['reps']); ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['session_title']) ?></td>
                                    <td><strong><?= htmlspecialchars($row['exercise_name']) ?></strong> <span class="muted">(<?= htmlspecialchars($row['muscle_group']) ?>)</span></td>
                                    <td class="mono"><?= format_weight((float) $row['weight'], $prefs['unit']) ?></td>
                                    <td class="mono"><?= (int) $row['reps'] ?></td>
                                    <td class="mono"><?= htmlspecialchars((string) $row['rpe']) ?></td>
                                    <td class="mono"><?= format_weight($est1rmKg, $prefs['unit']) ?></td>
                                    <td>
                                        <?php if ((int) $row['is_pr'] === 1): ?>
                                            <span class="badge badge-emerald">NEW PR</span>
                                        <?php else: ?>
                                            <span class="badge badge-amber">LOGGED</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="set_action.php" onsubmit="return confirm('Hapus set ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                            <input type="hidden" name="action" value="delete_set">
                                            <input type="hidden" name="set_id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <div id="editSessionModal" class="modal-backdrop">
        <div class="modal-box">
            <div class="panel-header">
                <span class="panel-title">Edit Training Session</span>
                <button type="button" id="closeEditModal" class="btn">Tutup</button>
            </div>
            <form method="POST" action="session_action.php" class="stack-form">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <input type="hidden" name="action" value="update_session">
                <input type="hidden" id="editSessionId" name="session_id">
                <label>Judul Sesi<input type="text" id="editSessionTitle" name="title" required></label>
                <div class="inline-grid cols-3">
                    <label>Tanggal<input type="date" id="editSessionDate" name="session_date" required></label>
                    <label>Status
                        <select id="editSessionStatus" name="status">
                            <option value="PLANNED">PLANNED</option>
                            <option value="ACTIVE">ACTIVE</option>
                            <option value="COMPLETED">COMPLETED</option>
                        </select>
                    </label>
                    <label>Catatan<input type="text" id="editSessionNotes" name="notes"></label>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
