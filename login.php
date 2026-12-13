<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $unit = ($_POST['unit'] ?? 'KG') === 'LBS' ? 'LBS' : 'KG';

    $stmt = $pdo->prepare("SELECT id, username, full_name, password_hash FROM users WHERE username = :username LIMIT 1");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        csrf_token();

        setcookie('apex_unit', $unit, time() + (86400 * 30), '/');
        set_flash('cyan', 'Telemetry link aktif. Selamat datang kembali, ' . $user['full_name'] . '.');
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password tidak valid.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>APEX LAB // Command Access</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card">
        <div class="brand-tag">APEX LAB // TELEMETRY OS</div>
        <h1>ATHLETE ACCESS</h1>
        <p class="muted">Masuk untuk memantau kesiapan fisik, sesi latihan, dan rekor performa.</p>

        <?php if ($error): ?>
            <div class="alert alert-rose"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="stack-form" style="margin-top: 1rem;">
            <label>
                <span>Username</span>
                <input type="text" name="username" value="athlete" required>
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" value="password123" required>
            </label>
            <label>
                <span>Satuan Beban Default (Cookie)</span>
                <select name="unit">
                    <option value="KG">Kilogram (KG)</option>
                    <option value="LBS">Pounds (LBS)</option>
                </select>
            </label>
            <button type="submit" class="btn btn-primary">INITIALIZE SESSION</button>
        </form>
    </div>
</body>
</html>
