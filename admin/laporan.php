<?php
$page_title = 'Laporan';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$tahun_list = $conn->query("SELECT DISTINCT tahun_ajaran FROM periode ORDER BY tahun_ajaran DESC")->fetch_all(MYSQLI_ASSOC);
$kelas_list = $conn->query("SELECT nama_kelas FROM kelas ORDER BY tingkat, nama_kelas")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Laporan</h4>
<p class="text-muted small mb-4">Cetak laporan perankingan TOPSIS dalam bentuk PDF atau Excel.</p>

<div class="card">
  <div class="card-body">
    <form method="get" action="laporan_pdf.php" target="_blank" class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Tahun Ajaran</label>
        <select name="tahun" class="form-select" required>
          <?php foreach ($tahun_list as $t): ?>
            <option value="<?= htmlspecialchars($t['tahun_ajaran']) ?>"><?= htmlspecialchars($t['tahun_ajaran']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Kelas</label>
        <select name="kelas" class="form-select">
          <option value="semua">— Semua Kelas —</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= htmlspecialchars($k['nama_kelas']) ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn btn-danger w-100 mb-2">
          <i class="bi bi-file-pdf me-1"></i> Cetak PDF
        </button>
      </div>
      <div class="col-md-4 offset-md-8">
        <button type="submit" formaction="laporan_excel.php" class="btn btn-success w-100">
          <i class="bi bi-file-excel me-1"></i> Export Excel (CSV)
        </button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>