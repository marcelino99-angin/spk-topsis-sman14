<?php
require_once __DIR__ . '/../config/session.php';
cek_login();

$user = get_user_login($conn);
if (!$user) {
    header('Location: ' . BASE_URL . 'logout.php');
    exit;
}

$page_title = isset($page_title) ? $page_title : 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> — <?= APP_NAME ?></title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<!-- Custom CSS -->
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">

</head>
<body>

<!-- Navbar Atas -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top shadow-sm">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>index.php">
      <i class="bi bi-mortarboard-fill me-2 fs-4"></i>
      <span class="fw-bold">SPK Siswa Berprestasi</span>
      <small class="ms-2 opacity-75 d-none d-md-inline">SMAN 14 Medan</small>
    </a>
    <div class="dropdown ms-auto">
      <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
        <i class="bi bi-person-circle me-1"></i>
        <?= htmlspecialchars($user['nama']) ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><span class="dropdown-item-text small text-muted">
          <?php
            $roles = [];
            if ($user['is_admin']      === 'ya') $roles[] = 'Admin';
            if ($user['is_mapel']      === 'ya') $roles[] = 'Guru Mapel';
            if ($user['is_wali_kelas'] === 'ya') $roles[] = 'Wali Kelas';
            if ($user['is_ekskul']     === 'ya') $roles[] = 'Pembina Ekskul';
            if ($user['is_kepsek']     === 'ya') $roles[] = 'Kepsek';
            echo implode(' • ', $roles);
          ?>
        </span></li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php">
            <i class="bi bi-box-arrow-right me-1"></i> Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container-fluid" style="margin-top:64px;">
  <div class="row">