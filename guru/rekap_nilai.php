<?php
$page_title = 'Rekap Nilai';
require_once __DIR__ . '/../includes/header.php';
cek_login();
if ($user['is_mapel'] !== 'ya') die('Akses ditolak.');

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();
$id_periode = $periode_aktif['id_periode'] ?? 0;

// Mapel + kelas yang di-assign
$stmt = $conn->prepare("
    SELECT DISTINCT m.id_mapel, m.nama_mapel, k.id_kelas, k.nama_kelas
    FROM mata_pelajaran m
    JOIN mapel_kelas mk ON mk.id_mapel = m.id_mapel AND mk.id_periode = ?
    JOIN kelas k ON mk.id_kelas = k.id_kelas
    WHERE m.id_guru = ?
    ORDER BY m.nama_mapel, k.nama_kelas
");
$stmt->bind_param("ii", $id_periode, $user['id_guru']);
$stmt->execute();
$r = $stmt->get_result();

$mapel_data = [];
while ($row = $r->fetch_assoc()) {
    $idm = $row['id_mapel'];
    if (!isset($mapel_data[$idm])) $mapel_data[$idm] = ['nama_mapel' => $row['nama_mapel'], 'kelas' => []];
    $mapel_data[$idm]['kelas'][$row['id_kelas']] = $row['nama_kelas'];
}
$stmt->close();

$id_mapel = (int)($_GET['id_mapel'] ?? 0);
$id_kelas = (int)($_GET['id_kelas'] ?? 0);

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Rekap Nilai</h4>
<p class="text-muted small mb-4">Lihat nilai yang sudah diinput per mapel dan kelas.</p>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning">Belum ada periode aktif.</div>
<?php elseif (empty($mapel_data)): ?>
  <div class="alert alert-info">Anda belum di-assign mengajar mapel/kelas apapun.</div>
<?php else: ?>

  <div class="card mb-3">
    <div class="card-body">
      <form method="get" class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label small fw-semibold">Mata Pelajaran</label>
          <select name="id_mapel" id="selMapel" class="form-select" required>
            <option value="">— Pilih —</option>
            <?php foreach ($mapel_data as $idm => $m): ?>
              <option value="<?= $idm ?>" <?= $id_mapel==$idm?'selected':'' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold">Kelas</label>
          <select name="id_kelas" id="selKelas" class="form-select" required>
            <option value="">— Pilih —</option>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Tampilkan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  const MAPEL_KELAS = <?= json_encode(array_map(function($m){ return $m['kelas']; }, $mapel_data)) ?>;
  const selMapel = document.getElementById('selMapel');
  const selKelas = document.getElementById('selKelas');
  const idKelasTerpilih = <?= $id_kelas ?>;

  function isiKelas() {
    const idm = selMapel.value;
    selKelas.innerHTML = '<option value="">— Pilih —</option>';
    if (idm && MAPEL_KELAS[idm]) {
      Object.keys(MAPEL_KELAS[idm]).forEach(function(idk) {
        const opt = document.createElement('option');
        opt.value = idk;
        opt.textContent = MAPEL_KELAS[idm][idk];
        if (idk == idKelasTerpilih) opt.selected = true;
        selKelas.appendChild(opt);
      });
    }
  }
  selMapel.addEventListener('change', isiKelas);
  if (selMapel.value) isiKelas();
  </script>

  <?php if ($id_mapel && $id_kelas): ?>
    <?php
    $nama_mapel = $conn->query("SELECT nama_mapel FROM mata_pelajaran WHERE id_mapel=$id_mapel")->fetch_assoc()['nama_mapel'] ?? '-';
    $nama_kelas = $conn->query("SELECT nama_kelas FROM kelas WHERE id_kelas=$id_kelas")->fetch_assoc()['nama_kelas'] ?? '-';

    $stmt = $conn->prepare("
        SELECT s.id_siswa, s.nis, s.nama,
            MAX(CASE WHEN n.jenis_nilai='PR'  THEN n.nilai END) AS PR,
            MAX(CASE WHEN n.jenis_nilai='UH'  THEN n.nilai END) AS UH,
            MAX(CASE WHEN n.jenis_nilai='PTS' THEN n.nilai END) AS PTS,
            MAX(CASE WHEN n.jenis_nilai='PAS' THEN n.nilai END) AS PAS
        FROM siswa s
        LEFT JOIN nilai_akademik n ON s.id_siswa = n.id_siswa AND n.id_mapel = ? AND n.id_periode = ?
        WHERE s.id_kelas = ?
        GROUP BY s.id_siswa
        ORDER BY s.nama
    ");
    $stmt->bind_param("iii", $id_mapel, $id_periode, $id_kelas);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    ?>
    <div class="card">
      <div class="card-header">
        <span class="fw-semibold"><?= htmlspecialchars($nama_mapel) ?> — <?= htmlspecialchars($nama_kelas) ?></span>
        <small class="text-muted ms-2"><?= htmlspecialchars($periode_aktif['tahun_ajaran'] . ' — ' . $periode_aktif['semester']) ?></small>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th width="50">#</th><th>NIS</th><th>Nama</th><th class="text-center">PR</th><th class="text-center">UH</th><th class="text-center">PTS</th><th class="text-center">PAS</th></tr></thead>
            <tbody>
              <?php if (empty($data)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada siswa.</td></tr>
              <?php else: foreach ($data as $i => $d): ?>
                <tr>
                  <td><?= $i+1 ?></td>
                  <td><code><?= htmlspecialchars($d['nis']) ?></code></td>
                  <td class="fw-semibold"><?= htmlspecialchars($d['nama']) ?></td>
                  <td class="text-center"><?= $d['PR'] !== null ? number_format($d['PR'],2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-center"><?= $d['UH'] !== null ? number_format($d['UH'],2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-center"><?= $d['PTS'] !== null ? number_format($d['PTS'],2) : '<span class="text-muted">—</span>' ?></td>
                  <td class="text-center"><?= $d['PAS'] !== null ? number_format($d['PAS'],2) : '<span class="text-muted">—</span>' ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>