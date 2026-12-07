<?php
$page_title = 'Mata Pelajaran';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();
$ip = $periode_aktif['id_periode'] ?? 0;

// Ambil mapel + guru + kelas yang diajarkan (per periode aktif)
$sql = "SELECT m.*, g.nama AS nama_guru,
        (SELECT GROUP_CONCAT(k.nama_kelas SEPARATOR ', ')
         FROM mapel_kelas mk
         JOIN kelas k ON mk.id_kelas = k.id_kelas
         WHERE mk.id_mapel = m.id_mapel AND mk.id_periode = $ip) AS kelas_diajarkan
        FROM mata_pelajaran m
        JOIN guru g ON m.id_guru = g.id_guru
        ORDER BY m.nama_mapel";
$mapel_list = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Mata Pelajaran</h4>
    <p class="text-muted small mb-0">
      1 mapel diampu 1 guru. Assign kelas di menu <a href="mapel_kelas.php">Assign Mapel ke Kelas</a>.
    </p>
  </div>
  <div>
    <a href="mapel_kelas.php" class="btn btn-outline-primary">
      <i class="bi bi-grid-3x3-gap me-1"></i> Assign ke Kelas
    </a>
    <a href="mapel_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Mapel</a>
  </div>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-auto-hide"><i class="bi bi-check-circle me-1"></i>
    <?php
      $m = $_GET['msg'];
      if ($m === 'tambah') echo 'Mata pelajaran berhasil ditambahkan.';
      elseif ($m === 'edit') echo 'Mata pelajaran berhasil diperbarui.';
      elseif ($m === 'hapus') echo 'Mata pelajaran berhasil dihapus.';
    ?>
  </div>
<?php endif; ?>
<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($_GET['err']) ?></div>
<?php endif; ?>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Belum ada periode aktif.</div>
<?php endif; ?>

<div class="card">
  <div class="card-body p-0">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th width="50">#</th>
          <th>Nama Mapel</th>
          <th>Guru Pengampu</th>
          <th>Kelas Diajarkan (Periode Aktif)</th>
          <th width="130" class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($mapel_list)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Belum ada mata pelajaran.</td></tr>
        <?php else: ?>
          <?php foreach ($mapel_list as $i => $m): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw-semibold"><?= htmlspecialchars($m['nama_mapel']) ?></td>
            <td><i class="bi bi-person-badge text-primary me-1"></i><?= htmlspecialchars($m['nama_guru']) ?></td>
            <td>
              <?php if ($m['kelas_diajarkan']): ?>
                <?php foreach (explode(', ', $m['kelas_diajarkan']) as $kk): ?>
                  <span class="badge bg-info text-dark me-1 mb-1"><?= htmlspecialchars($kk) ?></span>
                <?php endforeach; ?>
              <?php else: ?>
                <span class="text-muted small fst-italic">Belum di-assign</span>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <a href="mapel_form.php?id=<?= $m['id_mapel'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
              <a href="mapel_aksi.php?aksi=hapus&id=<?= $m['id_mapel'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return konfirmasiHapus('Yakin hapus mapel <?= htmlspecialchars(addslashes($m['nama_mapel'])) ?>? Semua assignment kelas juga akan terhapus.')">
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