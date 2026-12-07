<?php
$page_title = 'Kriteria & Bobot';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$list = $conn->query("SELECT * FROM kriteria ORDER BY kode")->fetch_all(MYSQLI_ASSOC);
$total_bobot = array_sum(array_column($list, 'bobot'));

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Kriteria & Bobot</h4>
    <p class="text-muted small mb-0">Total bobot saat ini: <b><?= number_format($total_bobot, 2) ?>%</b>
      <?php if (abs($total_bobot - 100) > 0.01): ?>
        <span class="badge bg-warning text-dark ms-1"><i class="bi bi-exclamation-triangle"></i> Harus 100%</span>
      <?php else: ?>
        <span class="badge bg-success ms-1"><i class="bi bi-check-circle"></i> Valid</span>
      <?php endif; ?>
    </p>
  </div>
  <a href="kriteria_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Kriteria</a>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-auto-hide"><i class="bi bi-check-circle me-1"></i>
    <?php
      $m = $_GET['msg'];
      if ($m === 'tambah') echo 'Kriteria berhasil ditambahkan.';
      elseif ($m === 'edit') echo 'Kriteria berhasil diperbarui.';
      elseif ($m === 'hapus') echo 'Kriteria berhasil dihapus.';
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
          <th width="60">Kode</th>
          <th>Nama Kriteria</th>
          <th class="text-end">Bobot</th>
          <th>Jenis</th>
          <th width="130" class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($list as $k): ?>
        <tr>
          <td><span class="badge bg-primary fs-6"><?= htmlspecialchars($k['kode']) ?></span></td>
          <td class="fw-semibold"><?= htmlspecialchars($k['nama_kriteria']) ?></td>
          <td class="text-end"><b><?= number_format($k['bobot'], 2) ?>%</b></td>
          <td>
            <?php if ($k['jenis'] === 'benefit'): ?>
              <span class="badge bg-success">Benefit</span>
            <?php else: ?>
              <span class="badge bg-danger">Cost</span>
            <?php endif; ?>
          </td>
          <td class="text-center">
            <a href="kriteria_form.php?id=<?= $k['id_kriteria'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <a href="kriteria_aksi.php?aksi=hapus&id=<?= $k['id_kriteria'] ?>"
               class="btn btn-sm btn-outline-danger"
               onclick="return konfirmasiHapus('Yakin hapus kriteria <?= htmlspecialchars(addslashes($k['kode'])) ?>?')">
              <i class="bi bi-trash"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot class="table-light">
        <tr><th colspan="2" class="text-end">TOTAL</th><th class="text-end"><?= number_format($total_bobot, 2) ?>%</th><th colspan="2"></th></tr>
      </tfoot>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>