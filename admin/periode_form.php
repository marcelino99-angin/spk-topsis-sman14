<?php
$page_title = 'Form Periode';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = false;
$data = ['tahun_ajaran' => '', 'semester' => 'Ganjil', 'status' => 'nonaktif'];

if ($id > 0) {
  $stmt = $conn->prepare("SELECT * FROM periode WHERE id_periode = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if ($row) { $data = $row; $edit = true; }
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><?= $edit ? 'Edit' : 'Tambah' ?> Periode</h4>
  <a href="periode.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<form method="post" action="periode_aksi.php" class="card">
  <input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
        <input type="text" name="tahun_ajaran" class="form-control" required
               placeholder="Contoh: 2025/2026"
               value="<?= htmlspecialchars($data['tahun_ajaran']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Semester <span class="text-danger">*</span></label>
        <select name="semester" class="form-select" required>
          <option value="Ganjil" <?= $data['semester'] === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
          <option value="Genap"  <?= $data['semester'] === 'Genap'  ? 'selected' : '' ?>>Genap</option>
        </select>
      </div>
      <div class="col-md-12">
        <label class="form-label small fw-semibold">Status</label>
        <select name="status" class="form-select">
          <option value="nonaktif" <?= $data['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          <option value="aktif"    <?= $data['status'] === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
        </select>
        <small class="text-muted"><i class="bi bi-info-circle"></i> Jika diset aktif, periode lain yang aktif akan otomatis dinonaktifkan.</small>
      </div>
    </div>
  </div>
  <div class="card-footer bg-white text-end">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>