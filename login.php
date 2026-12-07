<?php
require_once __DIR__ . '/config/session.php';

// Jika sudah login, redirect ke index
if (isset($_SESSION['id_guru'])) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        // Gunakan Password Hashing (password_verify)
        $stmt = $conn->prepare("SELECT * FROM guru WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['id_guru']       = (int)$user['id_guru'];
            $_SESSION['nama']          = $user['nama'];
            $_SESSION['username']      = $user['username'];
            $_SESSION['is_mapel']      = $user['is_mapel'];
            $_SESSION['is_wali_kelas'] = $user['is_wali_kelas'];
            $_SESSION['is_ekskul']     = $user['is_ekskul'];
            $_SESSION['is_admin']      = $user['is_admin'];
            $_SESSION['is_kepsek']     = $user['is_kepsek'];

            header('Location: ' . BASE_URL . 'index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/login.css" rel="stylesheet">
</head>
<body class="login-page">

<div class="login-card">
    <div class="login-header">
        <div class="logo-icon"><i class="bi bi-mortarboard-fill"></i></div>
        <h4>SPK Siswa Berprestasi</h4>
        <p>SMA Negeri 14 Medan — Metode TOPSIS</p>
    </div>

    <div class="login-body">
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" 
                           placeholder="Masukkan username" required autofocus
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="inputPassword" 
                           class="form-control" placeholder="Masukkan password" required>
                    <button class="btn btn-outline-secondary" type="button" 
                            onclick="togglePassword()">
                        <i class="bi bi-eye" id="iconEye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login mt-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
            </button>
        </form>

        <div class="demo-accounts">
            <b><i class="bi bi-info-circle"></i> Akun demo:</b><br>
            Admin: <code>budi.admin</code> / <code>admin123</code><br>
            Wali + Mapel: <code>siti.rahmah</code> / <code>guru123</code><br>
            Kepsek: <code>kepsek</code> / <code>kepsek123</code>
        </div>
    </div>

    <div class="login-footer">
        &copy; <?= date('Y') ?> — Skripsi Sistem Pendukung Keputusan
    </div>
</div>

<script>
function togglePassword() {
    const inp = document.getElementById('inputPassword');
    const ico = document.getElementById('iconEye');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        inp.type = 'password';
        ico.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
</body>
</html>