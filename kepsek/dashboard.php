<?php
$page_title = 'Dashboard Kepala Sekolah';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_kepsek');

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Dashboard Kepala Sekolah</h4>
<p class="text-muted small mb-4">Selamat datang, <b><?= htmlspecialchars($user['nama']) ?></b></p>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="stat-card bg-grad-1">
      <i class="bi bi-calendar3 icon"></i>
      <h3 style="font-size:24px;"><?= $periode_aktif ? htmlspecialchars($periode_aktif['tahun_ajaran']) : 'Tidak ada' ?></h3>
      <p>Periode Aktif</p>
    </div>
  </div>
  <div class="col-md-6">
    <div class="stat-card bg-grad-5">
      <i class="bi bi-bookmark icon"></i>
      <h3 style="font-size:24px;"><?= $periode_aktif ? htmlspecialchars($periode_aktif['semester']) : '—' ?></h3>
      <p>Semester</p>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body text-center py-5">
    <i class="bi bi-file-earmark-text text-primary" style="font-size:56px;"></i>
    <h5 class="mt-3">Laporan Hasil Perankingan</h5>
    <p class="text-muted small mb-4">Lihat dan cetak laporan siswa berprestasi dalam format PDF atau Excel.</p>
    <a href="<?= BASE_URL ?>kepsek/laporan.php" class="btn btn-primary btn-lg">
      <i class="bi bi-printer me-1"></i> Buka Halaman Laporan
    </a>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>