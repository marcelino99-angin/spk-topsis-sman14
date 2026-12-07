<?php
$page_title = 'Dashboard Guru';
require_once __DIR__ . '/../includes/header.php';
cek_login();

// Cek minimal salah satu role guru
if ($user['is_mapel'] !== 'ya' && $user['is_wali_kelas'] !== 'ya' && $user['is_ekskul'] !== 'ya') {
    die('Anda tidak punya role guru.');
}

$id_guru = $user['id_guru'];

// Statistik guru ini
$mapel_diampu = $conn->query("SELECT COUNT(*) c FROM mata_pelajaran WHERE id_guru=$id_guru")->fetch_assoc()['c'];

// Kelas yang diwalikan
$kelas_wali = null;
$stmt = $conn->prepare("SELECT k.* FROM kelas k WHERE k.id_guru = ? LIMIT 1");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$kelas_wali = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Nilai yang sudah diinput
$stmt = $conn->prepare("SELECT COUNT(*) c FROM nilai_akademik WHERE id_guru = ?");
$stmt->bind_param("i", $id_guru);
$stmt->execute();
$jml_nilai = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Dashboard Guru</h4>
<p class="text-muted small mb-4">Selamat datang, <b><?= htmlspecialchars($user['nama']) ?></b></p>

<div class="row g-3 mb-4">
  <?php if ($user['is_mapel'] === 'ya'): ?>
  <div class="col-md-4">
    <div class="stat-card bg-grad-1">
      <i class="bi bi-book icon"></i>
      <h3><?= $mapel_diampu ?></h3>
      <p>Mata Pelajaran Diampu</p>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card bg-grad-3">
      <i class="bi bi-pencil-square icon"></i>
      <h3><?= $jml_nilai ?></h3>
      <p>Nilai Terinput</p>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($user['is_wali_kelas'] === 'ya'): ?>
  <div class="col-md-4">
    <div class="stat-card bg-grad-2">
      <i class="bi bi-people icon"></i>
      <h3><?= $kelas_wali ? htmlspecialchars($kelas_wali['nama_kelas']) : '—' ?></h3>
      <p>Kelas Diwalikan</p>
    </div>
  </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header"><i class="bi bi-info-circle text-primary me-2"></i> Role Anda</div>
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2">
      <?php if ($user['is_mapel'] === 'ya'): ?>
        <span class="badge bg-primary fs-6 py-2 px-3"><i class="bi bi-book me-1"></i> Guru Mapel</span>
      <?php endif; ?>
      <?php if ($user['is_wali_kelas'] === 'ya'): ?>
        <span class="badge bg-success fs-6 py-2 px-3"><i class="bi bi-people me-1"></i> Wali Kelas</span>
      <?php endif; ?>
      <?php if ($user['is_ekskul'] === 'ya'): ?>
        <span class="badge bg-warning text-dark fs-6 py-2 px-3"><i class="bi bi-trophy me-1"></i> Pembina Ekskul</span>
      <?php endif; ?>
    </div>
    <p class="text-muted small mt-3 mb-0">
      Menu di sidebar sudah otomatis menyesuaikan dengan role Anda.
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>