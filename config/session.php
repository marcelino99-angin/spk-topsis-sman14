<?php
/**
 * Session & Auth — SPK TOPSIS SMAN 14 Medan
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Muat koneksi: gunakan koneksi.php jika ada, kalau tidak ada fallback ke koneksi.example.php
if (file_exists(__DIR__ . '/koneksi.php')) {
    require_once __DIR__ . '/koneksi.php';
} else {
    require_once __DIR__ . '/koneksi.example.php';
}

/**
 * Cek apakah user sudah login. Kalau belum, redirect ke login.php
 */
function cek_login() {
    if (!isset($_SESSION['id_guru'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

/**
 * Cek role. Jika user tidak punya role yang diminta, tampilkan pesan.
 * Contoh: cek_role('is_admin') untuk akses halaman admin.
 */
function cek_role($role_field) {
    cek_login();
    if (!isset($_SESSION[$role_field]) || $_SESSION[$role_field] !== 'ya') {
        die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
            <h2 style="color:#c00;">Akses Ditolak</h2>
            <p>Anda tidak memiliki hak akses untuk halaman ini.</p>
            <a href="' . BASE_URL . 'index.php" style="color:#0066cc;">← Kembali ke Dashboard</a>
        </div>');
    }
}

/**
 * Ambil data user yang sedang login dari DB (fresh)
 */
function get_user_login($conn) {
    if (!isset($_SESSION['id_guru'])) return null;
    $id = (int)$_SESSION['id_guru'];
    $stmt = $conn->prepare("SELECT * FROM guru WHERE id_guru = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $user;
}
?>