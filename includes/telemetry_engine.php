<?php

function calculate_readiness_score(float $sleepHours, int $soreness, int $energy): int {
    $sleepRatio = min(1.0, max(0.0, $sleepHours / 8.0));
    $sleepPoints = $sleepRatio * 40;

    $energyPoints = (min(10, max(1, $energy)) / 10) * 35;

    $sorenessClean = 11 - min(10, max(1, $soreness));
    $sorenessPoints = ($sorenessClean / 10) * 25;

    $total = (int) round($sleepPoints + $energyPoints + $sorenessPoints);
    return max(0, min(100, $total));
}

function readiness_status_label(int $score): array {
    if ($score >= 80) {
        return ['label' => 'PEAK READY', 'tone' => 'cyan', 'advice' => 'Kondisi prima untuk beban tinggi atau PR attempt.'];
    }
    if ($score >= 60) {
        return ['label' => 'MODERATE', 'tone' => 'amber', 'advice' => 'Pertahankan intensitas terukur dan pantau RPE.'];
    }
    return ['label' => 'RECOVERY NEEDED', 'tone' => 'rose', 'advice' => 'Prioritaskan mobilitas, tidur cukup, dan kurangi beban.'];
}

function calculate_epley_1rm(float $weightKg, int $reps): float {
    if ($reps <= 1) {
        return round($weightKg, 2);
    }
    return round($weightKg * (1 + ($reps / 30)), 2);
}

function is_new_pr(PDO $pdo, int $userId, int $exerciseId, float $weightKg, int $reps): bool {
    $new1rm = calculate_epley_1rm($weightKg, $reps);

    $stmt = $pdo->prepare("
        SELECT es.weight, es.reps
        FROM exercise_sets es
        JOIN workout_sessions ws ON es.session_id = ws.id
        WHERE ws.user_id = :user_id AND es.exercise_id = :exercise_id
    ");
    $stmt->execute([
        'user_id' => $userId,
        'exercise_id' => $exerciseId
    ]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $prev1rm = calculate_epley_1rm((float) $row['weight'], (int) $row['reps']);
        if ($new1rm <= $prev1rm) {
            return false;
        }
    }
    return true;
}
