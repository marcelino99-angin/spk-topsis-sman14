<?php
$page_title = 'Periode Penilaian';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$list = $conn->query("SELECT * FROM periode ORDER BY tahun_ajaran DESC, semester")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Periode Penilaian</h4>
    <p class="text-muted small mb-0">Hanya 1 periode aktif dalam satu waktu</p>
  </div>
  <a href="periode_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Periode</a>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-auto-hide"><i class="bi bi-check-circle me-1"></i>
    <?php
      $m = $_GET['msg'];
      if ($m === 'tambah')     echo 'Periode berhasil ditambahkan.';
      elseif ($m === 'edit')   echo 'Periode berhasil diperbarui.';
      elseif ($m === 'hapus')  echo 'Periode berhasil dihapus.';
      elseif ($m === 'aktif')  echo 'Periode berhasil diaktifkan.';
      elseif ($m === 'nonaktif') echo 'Periode dinonaktifkan.';
      elseif ($m === 'unlock') echo 'Periode berhasil dibuka kuncinya. Hasil TOPSIS lama dihapus.';
    ?>
  </div>
<?php endif; ?>
<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($_GET['err']) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th width="50">#</th>
          <th>Tahun Ajaran</th>
          <th>Semester</th>
          <th>Status</th>
          <th width="230" class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($list)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada periode.</td></tr>
        <?php else: ?>
          <?php foreach ($list as $i => $p): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($p['tahun_ajaran']) ?></td>
            <td><?= htmlspecialchars($p['semester']) ?></td>
            <td>
              <?php if ($p['status'] === 'aktif'): ?>
                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>
              <?php elseif ($p['status'] === 'terkunci'): ?>
                <span class="badge bg-secondary"><i class="bi bi-lock me-1"></i>Terkunci</span>
              <?php else: ?>
                <span class="badge bg-light text-dark">Nonaktif</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <?php if ($p['status'] === 'aktif'): ?>
                <a href="periode_aksi.php?aksi=nonaktif&id=<?= $p['id_periode'] ?>"
                   class="btn btn-sm btn-outline-warning"
                   onclick="return confirm('Nonaktifkan periode ini?')">
                  <i class="bi bi-pause-circle"></i> Nonaktifkan
                </a>
              <?php elseif ($p['status'] === 'terkunci'): ?>
                <a href="periode_aksi.php?aksi=unlock&id=<?= $p['id_periode'] ?>"
                   class="btn btn-sm btn-warning"
                   onclick="return confirm('Buka kunci periode ini? Hasil TOPSIS lama akan dihapus dan periode kembali aktif.')">
                  <i class="bi bi-unlock"></i> Buka Kunci
                </a>
              <?php else: ?>
                <a href="periode_aksi.php?aksi=aktif&id=<?= $p['id_periode'] ?>"
                   class="btn btn-sm btn-success"
                   onclick="return confirm('Aktifkan periode ini? Periode lain yang aktif akan otomatis dinonaktifkan.')">
                  <i class="bi bi-play-circle"></i> Aktifkan
                </a>
              <?php endif; ?>
              <a href="periode_form.php?id=<?= $p['id_periode'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
              <a href="periode_aksi.php?aksi=hapus&id=<?= $p['id_periode'] ?>"
                 class="btn btn-sm btn-outline-danger"
                 onclick="return konfirmasiHapus('Yakin hapus periode ini? Semua data nilai terkait akan terhapus.')">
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>