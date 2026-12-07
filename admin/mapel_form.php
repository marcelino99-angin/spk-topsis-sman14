<?php
$page_title = 'Form Mapel';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = false;
$data = ['nama_mapel' => '', 'id_guru' => ''];

if ($id > 0) {
  $stmt = $conn->prepare("SELECT * FROM mata_pelajaran WHERE id_mapel = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if ($row) { $data = $row; $edit = true; }
}

$guru_list = $conn->query("SELECT id_guru, nama, is_mapel FROM guru ORDER BY nama")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><?= $edit ? 'Edit' : 'Tambah' ?> Mata Pelajaran</h4>
  <a href="mapel.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<form method="post" action="mapel_aksi.php" class="card">
  <input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
        <input type="text" name="nama_mapel" class="form-control" required
               placeholder="Contoh: Biologi"
               value="<?= htmlspecialchars($data['nama_mapel']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Guru Pengampu <span class="text-danger">*</span></label>
        <select name="id_guru" class="form-select" required>
          <option value="">— Pilih Guru —</option>
          <?php foreach ($guru_list as $g): ?>
            <option value="<?= $g['id_guru'] ?>" <?= $data['id_guru'] == $g['id_guru'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($g['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="text-muted"><i class="bi bi-info-circle"></i> Sistem otomatis men-set role "Guru Mapel".</small>
      </div>
    </div>
  </div>
  <div class="card-footer bg-white text-end">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>