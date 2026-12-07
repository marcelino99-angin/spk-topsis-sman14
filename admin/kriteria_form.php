<?php
$page_title = 'Form Kelas';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = false;
$data = ['nama_kelas' => '', 'tingkat' => 'X', 'id_guru' => ''];

if ($id > 0) {
  $stmt = $conn->prepare("SELECT * FROM kelas WHERE id_kelas = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if ($row) { $data = $row; $edit = true; }
}

// Ambil guru + kelas yang sudah diwalikan (untuk disable dropdown)
$guru_list = $conn->query("
  SELECT g.id_guru, g.nama, g.is_wali_kelas,
  (SELECT GROUP_CONCAT(k.nama_kelas SEPARATOR ', ') FROM kelas k WHERE k.id_guru = g.id_guru) AS kelas_wali
  FROM guru g ORDER BY g.nama
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="fw-bold mb-0"><?= $edit ? 'Edit' : 'Tambah' ?> Kelas</h4>
  <a href="kelas.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($_GET['err']) ?></div>
<?php endif; ?>

<form method="post" action="kelas_aksi.php">
  <input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <div class="card">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Nama Kelas <span class="text-danger">*</span></label>
          <input type="text" name="nama_kelas" class="form-control" required placeholder="Contoh: XII-A"
                 value="<?= htmlspecialchars($data['nama_kelas']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Tingkat <span class="text-danger">*</span></label>
          <select name="tingkat" class="form-select" required>
            <?php foreach (['X','XI','XII'] as $t): ?>
              <option value="<?= $t ?>" <?= $data['tingkat'] === $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-12">
          <label class="form-label small fw-semibold">Wali Kelas</label>
          <select name="id_guru" class="form-select">
            <option value="">— Belum ditentukan —</option>
            <?php foreach ($guru_list as $g):
              // Disable kalau guru ini sudah jadi wali kelas LAIN (bukan kelas yang sedang diedit)
              $sudah_wali_lain = $g['kelas_wali'] && $g['id_guru'] != $data['id_guru'];
            ?>
              <option value="<?= $g['id_guru'] ?>"
                      <?= $data['id_guru'] == $g['id_guru'] ? 'selected' : '' ?>
                      <?= $sudah_wali_lain ? 'disabled' : '' ?>>
                <?= htmlspecialchars($g['nama']) ?>
                <?= $sudah_wali_lain ? ' [SUDAH WALI: ' . htmlspecialchars($g['kelas_wali']) . ']' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">
            <i class="bi bi-info-circle"></i>
            Guru yang sudah menjadi wali kelas lain otomatis ter-disable. Satu guru hanya boleh wali 1 kelas.
          </small>
        </div>
      </div>
    </div>
    <div class="card-footer bg-white text-end">
      <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>