<?php
require_once __DIR__ . '/config/session.php';

if (!isset($_SESSION['id_guru'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Redirect berdasarkan role prioritas
if ($_SESSION['is_admin'] === 'ya') {
    header('Location: ' . BASE_URL . 'admin/dashboard.php');
} elseif ($_SESSION['is_kepsek'] === 'ya' && $_SESSION['is_mapel'] !== 'ya') {
    header('Location: ' . BASE_URL . 'kepsek/dashboard.php');
} elseif ($_SESSION['is_mapel'] === 'ya' || $_SESSION['is_wali_kelas'] === 'ya' || $_SESSION['is_ekskul'] === 'ya') {
    header('Location: ' . BASE_URL . 'guru/dashboard.php');
} else {
    // Fallback
    header('Location: ' . BASE_URL . 'login.php');
}
exit;
?>