<?php
session_start();
if (isset($_SESSION['admin_login']) && $_SESSION['admin_login'] === true) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_login'] = true;
        $_SESSION['admin_user']  = $username;
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password admin salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin PPDB - SMK PGRI 2 Ponorogo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 20px 40px -18px rgba(15, 23, 42, 0.12);
        }
    </style>
</head>
<body>
<div class="container" style="max-width: 420px;">
    <div class="login-card p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center mb-2" style="width: 48px; height: 48px;">
                <i class="bi bi-shield-lock-fill fs-4"></i>
            </div>
            <h4 class="fw-bold mb-0">Panel Admin PPDB</h4>
            <small class="text-muted">SMK PGRI 2 Ponorogo</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger small rounded-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold small">Username</label>
                <input type="text" name="username" class="form-control rounded-3" placeholder="admin" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold small">Password</label>
                <input type="password" name="password" class="form-control rounded-3" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2.5 rounded-3 fw-bold">
                Masuk ke Dashboard
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="../index.php" class="text-decoration-none small text-muted">&larr; Kembali ke Halaman Utama</a>
        </div>
    </div>
</div>
</body>
</html>