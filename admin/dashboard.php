<?php
$page_title = 'Dashboard Admin';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

// Statistik
$total_guru   = $conn->query("SELECT COUNT(*) c FROM guru")->fetch_assoc()['c'];
$total_siswa  = $conn->query("SELECT COUNT(*) c FROM siswa")->fetch_assoc()['c'];
$total_kelas  = $conn->query("SELECT COUNT(*) c FROM kelas")->fetch_assoc()['c'];
$total_mapel  = $conn->query("SELECT COUNT(*) c FROM mata_pelajaran")->fetch_assoc()['c'];

// Periode aktif
$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();

// Hasil TOPSIS terbaru
$top5 = [];
if ($periode_aktif) {
    $stmt = $conn->prepare("SELECT h.ranking, h.nilai_vi, s.nama, s.nis, k.nama_kelas
                            FROM hasil_topsis h
                            JOIN siswa s ON h.id_siswa = s.id_siswa
                            JOIN kelas k ON s.id_kelas = k.id_kelas
                            WHERE h.id_periode = ?
                            ORDER BY h.ranking ASC LIMIT 5");
    $stmt->bind_param("i", $periode_aktif['id_periode']);
    $stmt->execute();
    $top5 = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Dashboard Admin</h4>
<p class="text-muted small mb-4">
    <?php
// Cek apakah user ini di-set wali kelas tapi belum punya kelas
if ($user['is_wali_kelas'] === 'ya') {
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM kelas WHERE id_guru = ?");
    $stmt->bind_param("i", $user['id_guru']);
    $stmt->execute();
    $punya_kelas = $stmt->get_result()->fetch_assoc()['c'] > 0;
    $stmt->close();
    if (!$punya_kelas):
?>
  <div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-1"></i>
    <b>Anda di-set sebagai Wali Kelas, tapi belum di-assign ke kelas manapun.</b>
    <br>Menu wali kelas (Input Presensi, Sikap, Rekap Kelas) tidak akan muncul sampai admin meng-assign Anda ke sebuah kelas.
  </div>
<?php
    endif;
}
?>
  Selamat datang, <b><?= htmlspecialchars($user['nama']) ?></b>.
  <?php if ($periode_aktif): ?>
    Periode aktif: <span class="badge bg-success"><?= htmlspecialchars($periode_aktif['tahun_ajaran'] . ' — ' . $periode_aktif['semester']) ?></span>
  <?php else: ?>
    <span class="badge bg-warning text-dark">Tidak ada periode aktif</span>
  <?php endif; ?>
</p>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="stat-card bg-grad-1">
      <i class="bi bi-person-badge icon"></i>
      <h3><?= $total_guru ?></h3>
      <p>Total Guru</p>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card bg-grad-2">
      <i class="bi bi-people icon"></i>
      <h3><?= $total_siswa ?></h3>
      <p>Total Siswa</p>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card bg-grad-3">
      <i class="bi bi-door-open icon"></i>
      <h3><?= $total_kelas ?></h3>
      <p>Total Kelas</p>
    </div>
  </div>
  <div class="col-md-3">
    <div class="stat-card bg-grad-4">
      <i class="bi bi-book icon"></i>
      <h3><?= $total_mapel ?></h3>
      <p>Mata Pelajaran</p>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-trophy-fill text-warning me-2"></i> Top 5 Siswa Berprestasi</span>
        <?php if ($periode_aktif): ?>
          <a href="<?= BASE_URL ?>admin/topsis.php" class="btn btn-sm btn-primary">Proses TOPSIS</a>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($top5)): ?>
          <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
            Belum ada hasil TOPSIS untuk periode ini.
          </div>
        <?php else: ?>
          <table class="table table-hover mb-0 align-middle">
            <thead>
              <tr>
                <th width="60">Rank</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th class="text-end">Nilai Vi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($top5 as $t): ?>
              <tr>
                <td>
                  <?php if ($t['ranking'] == 1): ?>
                    <span class="badge bg-warning text-dark"><i class="bi bi-trophy-fill"></i> 1</span>
                  <?php else: ?>
                    <span class="badge bg-secondary"><?= $t['ranking'] ?></span>
                  <?php endif; ?>
                </td>
                <td><code><?= htmlspecialchars($t['nis']) ?></code></td>
                <td class="fw-semibold"><?= htmlspecialchars($t['nama']) ?></td>
                <td><?= htmlspecialchars($t['nama_kelas']) ?></td>
                <td class="text-end"><b><?= number_format($t['nilai_vi'], 4) ?></b></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-5">
    <div class="card">
      <div class="card-header"><i class="bi bi-list-check text-primary me-2"></i> Bobot Kriteria</div>
      <div class="card-body p-0">
        <table class="table mb-0 small">
          <thead>
            <tr><th>Kode</th><th>Kriteria</th><th class="text-end">Bobot</th></tr>
          </thead>
          <tbody>
            <?php
            $kriteria = $conn->query("SELECT * FROM kriteria ORDER BY kode");
            while ($k = $kriteria->fetch_assoc()):
            ?>
            <tr>
              <td><span class="badge bg-primary"><?= htmlspecialchars($k['kode']) ?></span></td>
              <td><?= htmlspecialchars($k['nama_kriteria']) ?></td>
              <td class="text-end fw-bold"><?= number_format($k['bobot'], 2) ?>%</td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>