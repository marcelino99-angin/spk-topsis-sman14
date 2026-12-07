<?php
$page_title = 'Form Siswa';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = false;
$data = ['nis' => '', 'nama' => '', 'jenis_kelamin' => 'L', 'id_kelas' => ''];

if ($id > 0) {
  $stmt = $conn->prepare("SELECT * FROM siswa WHERE id_siswa = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if ($row) { $data = $row; $edit = true; }
}

$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY tingkat, nama_kelas")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><?= $edit ? 'Edit' : 'Tambah' ?> Siswa</h4>
  <a href="siswa.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<form method="post" action="siswa_aksi.php" class="card">
  <input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">NIS <span class="text-danger">*</span></label>
        <input type="text" name="nis" class="form-control" required
               value="<?= htmlspecialchars($data['nis']) ?>">
      </div>
      <div class="col-md-8">
        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" name="nama" class="form-control" required
               value="<?= htmlspecialchars($data['nama']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="form-select">
          <option value="L" <?= $data['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= $data['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Kelas <span class="text-danger">*</span></label>
        <select name="id_kelas" class="form-select" required>
          <option value="">— Pilih Kelas —</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= $k['id_kelas'] ?>" <?= $data['id_kelas'] == $k['id_kelas'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($k['nama_kelas']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
  <div class="card-footer bg-white text-end">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>