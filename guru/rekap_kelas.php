<?php
$page_title = 'Rekap Kelas';
require_once __DIR__ . '/../includes/header.php';
cek_login();
$user = get_user_login($conn);

// Cek real wali kelas
$stmt = $conn->prepare("SELECT * FROM kelas WHERE id_guru = ? LIMIT 1");
$stmt->bind_param("i", $user['id_guru']);
$stmt->execute();
$kelas_wali = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$kelas_wali) die('Akses ditolak. Anda bukan wali kelas.');

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Rekap Kelas <?= htmlspecialchars($kelas_wali['nama_kelas']) ?></h4>
<p class="text-muted small mb-4">Ringkasan presensi, sikap, dan ekskul seluruh siswa.</p>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning">Belum ada periode aktif.</div>
<?php else:
  $ip = $periode_aktif['id_periode'];
  $ik = $kelas_wali['id_kelas'];

  $q = $conn->prepare("
      SELECT s.id_siswa, s.nis, s.nama,
          (SELECT COUNT(*) FROM presensi WHERE id_siswa=s.id_siswa AND id_periode=? AND status='hadir') AS hadir,
          (SELECT COUNT(*) FROM presensi WHERE id_siswa=s.id_siswa AND id_periode=? AND status='sakit') AS sakit,
          (SELECT COUNT(*) FROM presensi WHERE id_siswa=s.id_siswa AND id_periode=? AND status='izin')  AS izin,
          (SELECT COUNT(*) FROM presensi WHERE id_siswa=s.id_siswa AND id_periode=? AND status='alpa')  AS alpa,
          (SELECT COUNT(*) FROM presensi WHERE id_siswa=s.id_siswa AND id_periode=?) AS total_hari,
          (SELECT nilai_sikap FROM sikap WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS nilai_sikap,
          (SELECT predikat FROM sikap WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS predikat_sikap,
          (SELECT nilai_ekskul FROM ekstrakurikuler WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS nilai_ekskul,
          (SELECT nama_ekskul FROM ekstrakurikuler WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS nama_ekskul,
          (SELECT predikat FROM ekstrakurikuler WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS predikat_ekskul
      FROM siswa s
      WHERE s.id_kelas = ?
      ORDER BY s.nama
  ");
  $q->bind_param("iiiiiiiiiii",
    $ip, $ip, $ip, $ip, $ip,
    $ip, $ip,
    $ip, $ip, $ip,
    $ik
  );
  $q->execute();
  $data = $q->get_result()->fetch_all(MYSQLI_ASSOC);
  $q->close();
  ?>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th width="50">#</th>
              <th>NIS</th>
              <th>Nama</th>
              <th class="text-center">Presensi (H/S/I/A)</th>
              <th class="text-center">% Hadir</th>
              <th class="text-center">Sikap</th>
              <th>Ekskul</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($data)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">Belum ada siswa.</td></tr>
            <?php else: ?>
              <?php foreach ($data as $i => $d): ?>
              <?php $pct = $d['total_hari'] > 0 ? round(($d['hadir'] / $d['total_hari']) * 100, 1) : 0; ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><code><?= htmlspecialchars($d['nis']) ?></code></td>
                <td class="fw-semibold"><?= htmlspecialchars($d['nama']) ?></td>
                <td class="text-center small">
                  <span class="badge bg-success"><?= $d['hadir'] ?></span>
                  <span class="badge bg-warning text-dark"><?= $d['sakit'] ?></span>
                  <span class="badge bg-info text-dark"><?= $d['izin'] ?></span>
                  <span class="badge bg-danger"><?= $d['alpa'] ?></span>
                </td>
                <td class="text-center"><b><?= $pct ?>%</b></td>
                <td class="text-center">
                  <?php if ($d['nilai_sikap'] !== null): ?>
                    <b><?= number_format($d['nilai_sikap'], 0) ?></b>
                    <span class="badge bg-secondary"><?= htmlspecialchars($d['predikat_sikap']) ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($d['nama_ekskul']): ?>
                    <?= htmlspecialchars($d['nama_ekskul']) ?>
                    <span class="badge bg-secondary"><?= $d['nilai_ekskul'] ?> / <?= htmlspecialchars($d['predikat_ekskul']) ?></span>
                  <?php else: ?>
                    <span class="text-muted small">Belum ada</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>