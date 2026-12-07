<?php
$page_title = 'Data Kelas';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$sql = "SELECT k.*, g.nama AS nama_wali, g.nip AS nip_wali,
        (SELECT COUNT(*) FROM siswa WHERE id_kelas = k.id_kelas) AS jml_siswa
        FROM kelas k
        LEFT JOIN guru g ON k.id_guru = g.id_guru
        ORDER BY k.tingkat, k.nama_kelas";
$kelas_list = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Data Kelas</h4>
    <p class="text-muted small mb-0">Kelola kelas dan wali kelas</p>
  </div>
  <a href="kelas_form.php" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i> Tambah Kelas
  </a>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-auto-hide">
    <i class="bi bi-check-circle me-1"></i>
    <?php
      $m = $_GET['msg'];
      if ($m === 'tambah') echo 'Kelas berhasil ditambahkan.';
      elseif ($m === 'edit') echo 'Kelas berhasil diperbarui.';
      elseif ($m === 'hapus') echo 'Kelas berhasil dihapus.';
    ?>
  </div>
<?php endif; ?>

<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle me-1"></i>
    <?= htmlspecialchars($_GET['err']) ?>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th width="50">#</th>
            <th>Nama Kelas</th>
            <th>Tingkat</th>
            <th>Wali Kelas</th>
            <th class="text-center">Jml Siswa</th>
            <th width="130" class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($kelas_list)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kelas.</td></tr>
          <?php else: ?>
            <?php foreach ($kelas_list as $i => $k): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="fw-semibold"><?= htmlspecialchars($k['nama_kelas']) ?></td>
              <td><span class="badge bg-secondary"><?= htmlspecialchars($k['tingkat']) ?></span></td>
              <td>
                <?php if ($k['nama_wali']): ?>
                  <i class="bi bi-person-check text-success me-1"></i>
                  <?= htmlspecialchars($k['nama_wali']) ?>
                <?php else: ?>
                  <span class="text-muted small fst-italic">Belum ditentukan</span>
                <?php endif; ?>
              </td>
              <td class="text-center"><?= $k['jml_siswa'] ?></td>
              <td class="text-center">
                <a href="kelas_form.php?id=<?= $k['id_kelas'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil"></i>
                </a>
                <a href="kelas_aksi.php?aksi=hapus&id=<?= $k['id_kelas'] ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return konfirmasiHapus('Yakin hapus kelas <?= htmlspecialchars(addslashes($k['nama_kelas'])) ?>?')">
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