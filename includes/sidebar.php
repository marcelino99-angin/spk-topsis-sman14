<?php
$current = basename($_SERVER['PHP_SELF']);

function menu_active($file, $current) {
    return $file === $current ? 'active' : '';
}

// Cek real: apakah user benar-benar wali kelas (punya kelas di tabel kelas)
$stmt = $conn->prepare("SELECT COUNT(*) c FROM kelas WHERE id_guru = ?");
$stmt->bind_param("i", $user['id_guru']);
$stmt->execute();
$is_real_wali = $stmt->get_result()->fetch_assoc()['c'] > 0;
$stmt->close();
?>

<nav class="col-md-3 col-lg-2 d-md-block bg-white sidebar shadow-sm">
  <div class="position-sticky pt-3">

    <div class="px-3 mb-3">
      <div class="small text-muted text-uppercase fw-bold mb-2">Menu Utama</div>
      <ul class="nav flex-column">
        <li class="nav-item">
          <a class="nav-link <?= menu_active('dashboard.php', $current) ?>" href="<?= BASE_URL ?>index.php">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
          </a>
        </li>
      </ul>
    </div>

<?php if ($user['is_admin'] === 'ya'): ?>
<div class="px-3 mb-3">
  <div class="small text-muted text-uppercase fw-bold mb-2">Admin / Kesiswaan</div>
  <ul class="nav flex-column">
    <li><a class="nav-link <?= menu_active('guru.php', $current) ?>" href="<?= BASE_URL ?>admin/guru.php"><i class="bi bi-person-badge me-2"></i> Data Guru</a></li>
    <li><a class="nav-link <?= menu_active('kelas.php', $current) ?>" href="<?= BASE_URL ?>admin/kelas.php"><i class="bi bi-door-open me-2"></i> Data Kelas</a></li>
    <li><a class="nav-link <?= menu_active('siswa.php', $current) ?>" href="<?= BASE_URL ?>admin/siswa.php"><i class="bi bi-people me-2"></i> Data Siswa</a></li>
    <li><a class="nav-link <?= menu_active('mapel.php', $current) ?>" href="<?= BASE_URL ?>admin/mapel.php"><i class="bi bi-book me-2"></i> Mata Pelajaran</a></li>
    <li><a class="nav-link <?= menu_active('mapel_kelas.php', $current) ?>" href="<?= BASE_URL ?>admin/mapel_kelas.php"><i class="bi bi-grid-3x3-gap me-2"></i> Assign Mapel-Kelas</a></li>
    <li><a class="nav-link <?= menu_active('kriteria.php', $current) ?>" href="<?= BASE_URL ?>admin/kriteria.php"><i class="bi bi-list-check me-2"></i> Kriteria & Bobot</a></li>
    <li><a class="nav-link <?= menu_active('periode.php', $current) ?>" href="<?= BASE_URL ?>admin/periode.php"><i class="bi bi-calendar3 me-2"></i> Periode</a></li>
    <li><hr class="my-2"></li>
    <li><a class="nav-link <?= menu_active('topsis.php', $current) ?>" href="<?= BASE_URL ?>admin/topsis.php"><i class="bi bi-calculator me-2"></i> TOPSIS & Laporan</a></li>
  </ul>
</div>
<?php endif; ?>

<?php if ($user['is_mapel'] === 'ya'): ?>
<div class="px-3 mb-3">
  <div class="small text-muted text-uppercase fw-bold mb-2">Guru Mapel</div>
  <ul class="nav flex-column">
    <li><a class="nav-link <?= menu_active('nilai.php', $current) ?>" href="<?= BASE_URL ?>guru/nilai.php"><i class="bi bi-pencil-square me-2"></i> Input Nilai</a></li>
  </ul>
</div>
<?php endif; ?>

    <?php
// Cek real: apakah user benar-benar wali kelas?
$stmt_wali = $conn->prepare("SELECT COUNT(*) c FROM kelas WHERE id_guru = ?");
$stmt_wali->bind_param("i", $user['id_guru']);
$stmt_wali->execute();
$is_real_wali = $stmt_wali->get_result()->fetch_assoc()['c'] > 0;
$stmt_wali->close();
?>
<?php if ($is_real_wali): ?>
    <div class="px-3 mb-3">
      <div class="small text-muted text-uppercase fw-bold mb-2">Wali Kelas</div>
      <ul class="nav flex-column">
        <li><a class="nav-link <?= menu_active('presensi.php', $current) ?>" href="<?= BASE_URL ?>guru/presensi.php"><i class="bi bi-calendar-check me-2"></i> Input Presensi</a></li>
        <li><a class="nav-link <?= menu_active('sikap.php', $current) ?>" href="<?= BASE_URL ?>guru/sikap.php"><i class="bi bi-emoji-smile me-2"></i> Input Sikap</a></li>
        <li><a class="nav-link <?= menu_active('rekap_kelas.php', $current) ?>" href="<?= BASE_URL ?>guru/rekap_kelas.php"><i class="bi bi-people-fill me-2"></i> Rekap Kelas</a></li>
      </ul>
    </div>
    <?php endif; ?>

    <?php if ($user['is_ekskul'] === 'ya'): ?>
    <div class="px-3 mb-3">
      <div class="small text-muted text-uppercase fw-bold mb-2">Pembina Ekskul</div>
      <ul class="nav flex-column">
        <li><a class="nav-link <?= menu_active('ekskul.php', $current) ?>" href="<?= BASE_URL ?>guru/ekskul.php"><i class="bi bi-trophy me-2"></i> Input Ekskul</a></li>
      </ul>
    </div>
    <?php endif; ?>

<?php if ($user['is_kepsek'] === 'ya'): ?>
<div class="px-3 mb-3">
  <div class="small text-muted text-uppercase fw-bold mb-2">Kepala Sekolah</div>
  <ul class="nav flex-column">
    <li><a class="nav-link <?= menu_active('laporan.php', $current) ?>" href="<?= BASE_URL ?>kepsek/laporan.php"><i class="bi bi-printer me-2"></i> Cetak Laporan</a></li>
  </ul>
</div>
<?php endif; ?>

  </div>
</nav>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">