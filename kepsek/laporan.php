<?php
$page_title = 'Laporan Hasil Perankingan';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_kepsek');

// Ambil semua periode
$periode_list = $conn->query("SELECT * FROM periode ORDER BY tahun_ajaran DESC, semester")->fetch_all(MYSQLI_ASSOC);
$kelas_list   = $conn->query("SELECT nama_kelas FROM kelas ORDER BY tingkat, nama_kelas")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Laporan Hasil Perankingan</h4>
<p class="text-muted small mb-4">Pilih periode dan kelas, lalu cetak laporan dalam format PDF atau Excel.</p>

<div class="card">
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label small fw-semibold">Periode</label>
        <select id="selPeriode" class="form-select">
          <?php foreach ($periode_list as $p): ?>
            <option value="<?= $p['id_periode'] ?>">
              <?= htmlspecialchars($p['tahun_ajaran'] . ' — ' . $p['semester']) ?>
              <?= $p['status'] === 'aktif' ? ' [AKTIF]' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Kelas</label>
        <select id="selKelas" class="form-select">
          <option value="semua">— Semua Kelas —</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= htmlspecialchars($k['nama_kelas']) ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <button type="button" onclick="bukaPDF()" class="btn btn-danger w-100 mb-2">
          <i class="bi bi-file-pdf me-1"></i> Buka PDF
        </button>
        <button type="button" onclick="unduhExcel()" class="btn btn-success w-100">
          <i class="bi bi-file-excel me-1"></i> Unduh Excel
        </button>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header"><i class="bi bi-info-circle text-primary me-1"></i> Keterangan</div>
  <div class="card-body small">
    <ul class="mb-0">
      <li><b>PDF</b>: laporan lengkap — halaman 1 ranking & nilai kriteria, halaman 2 data mentah siswa.</li>
      <li><b>Excel</b>: file CSV berisi 2 bagian yang sama.</li>
      <li>Hasil TOPSIS dihitung otomatis dari data terbaru.</li>
    </ul>
  </div>
</div>

<script>
function bukaPDF() {
  const p = document.getElementById('selPeriode').value;
  const k = document.getElementById('selKelas').value;
  window.open(`../admin/laporan_pdf.php?id_periode=${p}&kelas=${encodeURIComponent(k)}`, '_blank');
}
function unduhExcel() {
  const p = document.getElementById('selPeriode').value;
  const k = document.getElementById('selKelas').value;
  window.location.href = `../admin/laporan_excel.php?id_periode=${p}&kelas=${encodeURIComponent(k)}`;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>