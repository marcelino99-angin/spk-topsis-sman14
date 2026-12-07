<?php
$page_title = 'Form Guru';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit = false;
$data = [
  'nama' => '', 'nip' => '',
  'is_mapel' => 'tidak', 'is_wali_kelas' => 'tidak',
  'is_ekskul' => 'tidak', 'is_admin' => 'tidak', 'is_kepsek' => 'tidak',
  'username' => '', 'password' => ''
];

if ($id > 0) {
  $stmt = $conn->prepare("SELECT * FROM guru WHERE id_guru = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if ($row) { $data = $row; $edit = true; }
}

// Cek siapa saja yang sudah jadi admin/kepsek (selain diri sendiri kalau edit)
if ($edit) {
  $r = $conn->query("SELECT nama FROM guru WHERE is_admin='ya' AND id_guru != $id LIMIT 1")->fetch_assoc();
  $admin_lain = $r ? $r['nama'] : null;
  $r = $conn->query("SELECT nama FROM guru WHERE is_kepsek='ya' AND id_guru != $id LIMIT 1")->fetch_assoc();
  $kepsek_lain = $r ? $r['nama'] : null;
} else {
  $r = $conn->query("SELECT nama FROM guru WHERE is_admin='ya' LIMIT 1")->fetch_assoc();
  $admin_lain = $r ? $r['nama'] : null;
  $r = $conn->query("SELECT nama FROM guru WHERE is_kepsek='ya' LIMIT 1")->fetch_assoc();
  $kepsek_lain = $r ? $r['nama'] : null;
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0"><?= $edit ? 'Edit' : 'Tambah' ?> Guru</h4>
    <p class="text-muted small mb-0">Centang role yang sesuai. Hanya 1 Kepsek & 1 Admin diizinkan.</p>
  </div>
  <a href="guru.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($_GET['err']) ?></div>
<?php endif; ?>

<form method="post" action="guru_aksi.php" class="card">
  <input type="hidden" name="aksi" value="<?= $edit ? 'edit' : 'tambah' ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($data['nama']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label small fw-semibold">NIP</label>
        <input type="text" name="nip" class="form-control" value="<?= htmlspecialchars($data['nip']) ?>">
      </div>

      <div class="col-md-12">
        <label class="form-label small fw-semibold">Role (bisa lebih dari satu)</label>
        <div class="row g-2">
          <?php
          $role_options = [
            'is_mapel'      => ['Guru Mapel (input PR/UH/PTS/PAS)', 'bi-book'],
            'is_wali_kelas' => ['Wali Kelas (input presensi, sikap)', 'bi-people'],
            'is_ekskul'     => ['Pembina Ekskul (input nilai ekskul)', 'bi-trophy'],
            'is_admin'      => ['Admin/Kesiswaan (CRUD + TOPSIS)', 'bi-gear'],
            'is_kepsek'     => ['Kepala Sekolah (laporan)', 'bi-patch-check'],
          ];
          foreach ($role_options as $field => $info):
            $checked = $data[$field] === 'ya' ? 'checked' : '';
            $disabled = '';
            $note = '';

            if ($field === 'is_admin' && $admin_lain && $data[$field] !== 'ya') {
              $disabled = 'disabled';
              $note = '<small class="text-danger d-block"><i class="bi bi-lock-fill"></i> Sudah dipakai: <b>' . htmlspecialchars($admin_lain) . '</b></small>';
            }
            if ($field === 'is_kepsek' && $kepsek_lain && $data[$field] !== 'ya') {
              $disabled = 'disabled';
              $note = '<small class="text-danger d-block"><i class="bi bi-lock-fill"></i> Sudah dipakai: <b>' . htmlspecialchars($kepsek_lain) . '</b></small>';
            }
          ?>
          <div class="col-md-6">
            <div class="form-check border rounded p-2 ps-4 <?= $disabled ? 'bg-light' : '' ?>">
              <input class="form-check-input" type="checkbox" name="<?= $field ?>"
                     id="<?= $field ?>" value="ya" <?= $checked ?> <?= $disabled ?>>
              <label class="form-check-label" for="<?= $field ?>">
                <i class="bi <?= $info[1] ?> text-primary me-1"></i>
                <?= $info[0] ?>
              </label>
              <?= $note ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-md-6">
        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
        <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($data['username']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">
          Password <?= $edit ? '<small class="text-muted">(kosongkan jika tidak ganti)</small>' : '<span class="text-danger">*</span>' ?>
        </label>
        <input type="text" name="password" class="form-control" <?= $edit ? '' : 'required' ?>
               placeholder="<?= $edit ? 'Biarkan kosong' : 'Password' ?>">
      </div>
    </div>
  </div>

  <div class="card-footer bg-white text-end">
    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>