<?php
$page_title = 'Input Nilai Sikap';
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

<h4 class="fw-bold mb-1">Input Nilai Sikap</h4>
<p class="text-muted small mb-4">Predikat dihitung otomatis dari nilai (SB ≥90, B ≥80, C ≥70, K &lt;70).</p>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada periode aktif.</div>
<?php else: ?>

  <form method="post" action="sikap_aksi.php">
    <input type="hidden" name="aksi" value="simpan_bulk">
    <input type="hidden" name="id_kelas" value="<?= $kelas_wali['id_kelas'] ?>">
    <input type="hidden" name="id_periode" value="<?= $periode_aktif['id_periode'] ?>">

    <div class="card">
      <div class="card-header">
        <span class="fw-semibold">Kelas <?= htmlspecialchars($kelas_wali['nama_kelas']) ?></span>
        <small class="text-muted ms-2"><?= htmlspecialchars($periode_aktif['tahun_ajaran'] . ' — ' . $periode_aktif['semester']) ?></small>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th width="50">#</th>
              <th>NIS</th>
              <th>Nama Siswa</th>
              <th width="150">Nilai Sikap</th>
              <th width="170">Predikat (otomatis)</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $stmt = $conn->prepare("
                SELECT s.id_siswa, s.nis, s.nama,
                       (SELECT nilai_sikap FROM sikap WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS nilai_sikap,
                       (SELECT predikat FROM sikap WHERE id_siswa=s.id_siswa AND id_periode=? LIMIT 1) AS predikat
                FROM siswa s WHERE s.id_kelas = ? ORDER BY s.nama
            ");
            $stmt->bind_param("iii", $periode_aktif['id_periode'], $periode_aktif['id_periode'], $kelas_wali['id_kelas']);
            $stmt->execute();
            $result = $stmt->get_result();
            $no = 1;
            while ($s = $result->fetch_assoc()):
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><code><?= htmlspecialchars($s['nis']) ?></code></td>
              <td class="fw-semibold"><?= htmlspecialchars($s['nama']) ?></td>
              <td>
                <input type="number" name="nilai[<?= $s['id_siswa'] ?>]"
                       class="form-control form-control-sm input-sikap"
                       data-target="pred_<?= $s['id_siswa'] ?>"
                       min="0" max="100" step="1"
                       value="<?= htmlspecialchars($s['nilai_sikap'] ?? '') ?>" placeholder="0-100">
              </td>
              <td>
                <input type="text" name="predikat[<?= $s['id_siswa'] ?>]"
                       id="pred_<?= $s['id_siswa'] ?>"
                       class="form-control form-control-sm bg-light"
                       readonly
                       value="<?= htmlspecialchars($s['predikat'] ?? '') ?>"
                       placeholder="otomatis">
              </td>
            </tr>
            <?php endwhile; $stmt->close(); ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer bg-white text-end">
        <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i> Simpan Sikap</button>
      </div>
    </div>
  </form>

  <script>
  function hitungPredikat(n) {
      if (n === '' || isNaN(n)) return '';
      n = parseFloat(n);
      if (n >= 90) return 'SB';
      if (n >= 80) return 'B';
      if (n >= 70) return 'C';
      return 'K';
  }
  document.querySelectorAll('.input-sikap').forEach(function(inp) {
      inp.addEventListener('input', function() {
          const targetId = this.getAttribute('data-target');
          document.getElementById(targetId).value = hitungPredikat(this.value);
      });
      if (this.value !== '') {
          const targetId = this.getAttribute('data-target');
          document.getElementById(targetId).value = hitungPredikat(this.value);
      }
  });
  </script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>