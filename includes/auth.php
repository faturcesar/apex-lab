<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function get_user_prefs(): array {
    $unit = (isset($_COOKIE['apex_unit']) && $_COOKIE['apex_unit'] === 'LBS') ? 'LBS' : 'KG';
    $restSec = isset($_COOKIE['apex_rest']) ? max(15, min(300, (int) $_COOKIE['apex_rest'])) : 90;
    $viewMode = (isset($_COOKIE['apex_view']) && $_COOKIE['apex_view'] === 'COMPACT') ? 'COMPACT' : 'TACTICAL';

    return [
        'unit' => $unit,
        'rest_sec' => $restSec,
        'view_mode' => $viewMode,
    ];
}

function format_weight(float $kgWeight, string $unit): string {
    $val = ($unit === 'LBS') ? round($kgWeight * 2.20462, 1) : round($kgWeight, 1);
    return number_format($val, 1) . ' ' . $unit;
}

function to_kg(float $inputWeight, string $unit): float {
    return ($unit === 'LBS') ? round($inputWeight / 2.20462, 2) : round($inputWeight, 2);
}
