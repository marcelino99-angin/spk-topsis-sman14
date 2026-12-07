<?php
$page_title = 'Data Siswa';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$filter_kelas = $_GET['kelas'] ?? '';

$sql = "SELECT s.*, k.nama_kelas FROM siswa s
        JOIN kelas k ON s.id_kelas = k.id_kelas";
if ($filter_kelas !== '') {
    $fk = $conn->real_escape_string($filter_kelas);
    $sql .= " WHERE k.nama_kelas = '$fk'";
}
$sql .= " ORDER BY k.nama_kelas, s.nama";
$siswa_list = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
$kelas_list = $conn->query("SELECT nama_kelas FROM kelas ORDER BY tingkat, nama_kelas")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Data Siswa</h4>
    <p class="text-muted small mb-0">Total <?= count($siswa_list) ?> siswa</p>
  </div>
  <a href="siswa_form.php" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i> Tambah Siswa
  </a>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-auto-hide">
    <i class="bi bi-check-circle me-1"></i>
    <?php
      $m = $_GET['msg'];
      if ($m === 'tambah') echo 'Siswa berhasil ditambahkan.';
      elseif ($m === 'edit') echo 'Siswa berhasil diperbarui.';
      elseif ($m === 'hapus') echo 'Siswa berhasil dihapus.';
    ?>
  </div>
<?php endif; ?>
<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($_GET['err']) ?></div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="get" class="row g-2 align-items-center">
      <div class="col-auto"><label class="small fw-semibold">Filter Kelas:</label></div>
      <div class="col-md-3">
        <select name="kelas" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="">— Semua Kelas —</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= htmlspecialchars($k['nama_kelas']) ?>" <?= $filter_kelas === $k['nama_kelas'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($k['nama_kelas']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($filter_kelas): ?>
        <div class="col-auto"><a href="siswa.php" class="btn btn-sm btn-outline-secondary">Reset</a></div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th width="50">#</th>
            <th>NIS</th>
            <th>Nama</th>
            <th>JK</th>
            <th>Kelas</th>
            <th width="130" class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($siswa_list)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada siswa.</td></tr>
          <?php else: ?>
            <?php foreach ($siswa_list as $i => $s): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><code><?= htmlspecialchars($s['nis']) ?></code></td>
              <td class="fw-semibold"><?= htmlspecialchars($s['nama']) ?></td>
              <td><?= $s['jenis_kelamin'] === 'L' ? 'L' : 'P' ?></td>
              <td><span class="badge bg-info text-dark"><?= htmlspecialchars($s['nama_kelas']) ?></span></td>
              <td class="text-center">
                <a href="siswa_form.php?id=<?= $s['id_siswa'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil"></i>
                </a>
                <a href="siswa_aksi.php?aksi=hapus&id=<?= $s['id_siswa'] ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return konfirmasiHapus('Yakin hapus siswa <?= htmlspecialchars(addslashes($s['nama'])) ?>?')">
                  <i class="bi bi-trash"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>