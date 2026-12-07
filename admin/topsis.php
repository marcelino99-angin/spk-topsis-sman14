<?php
$page_title = 'TOPSIS & Laporan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/topsis.php';
cek_role('is_admin');

$periode_list = $conn->query("SELECT * FROM periode ORDER BY tahun_ajaran DESC, semester")->fetch_all(MYSQLI_ASSOC);
$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();

$id_periode  = (int)($_GET['id_periode'] ?? ($periode_aktif['id_periode'] ?? 0));
$tingkat     = $_GET['tingkat'] ?? 'semua';
$kelas_pilih = $_GET['kelas'] ?? 'semua';
$siswa_pilih = (int)($_GET['siswa'] ?? 0);
$tab         = $_GET['tab'] ?? 'ranking';

$periode_terpilih = null;
foreach ($periode_list as $p) if ($p['id_periode'] == $id_periode) { $periode_terpilih = $p; break; }

// Kelas
$sql_kelas = "SELECT id_kelas, nama_kelas, tingkat FROM kelas WHERE 1=1";
if ($tingkat !== 'semua') $sql_kelas .= " AND tingkat='" . $conn->real_escape_string($tingkat) . "'";
$sql_kelas .= " ORDER BY tingkat, nama_kelas";
$kelas_list = $conn->query($sql_kelas)->fetch_all(MYSQLI_ASSOC);

// Siswa
$siswa_list = [];
if ($kelas_pilih !== 'semua') {
    $fk = $conn->real_escape_string($kelas_pilih);
    $siswa_list = $conn->query("SELECT s.id_siswa, s.nis, s.nama FROM siswa s JOIN kelas k ON s.id_kelas=k.id_kelas WHERE k.nama_kelas='$fk' ORDER BY s.nama")->fetch_all(MYSQLI_ASSOC);
}

// Ambil kriteria
$kriteria = $conn->query("SELECT * FROM kriteria ORDER BY kode")->fetch_all(MYSQLI_ASSOC);

// ===== LOGIKA: Auto-compute SELALU jalan + tombol untuk force save =====
$hasil = null;
$data_mentah = null;
$error = '';
$notif = '';
$forced = isset($_GET['hitung']); // tombol ditekan

if ($id_periode) {
    $fk_kelas = $kelas_pilih === 'semua' ? null : $kelas_pilih;
    $fs_siswa = $siswa_pilih > 0 ? $siswa_pilih : null;

    $data = get_matriks_keputusan($conn, [$id_periode], $fk_kelas, $fs_siswa);
    $data_mentah = $data;

    if (empty($data['matriks'])) {
        $error = 'Tidak ada data nilai untuk filter ini. Pastikan guru sudah input nilai.';
    } else {
        $res = hitung_topsis($data, $kriteria);
        $hasil = $res['hasil'];

        // Simpan ke hasil_topsis kalau tombol ditekan ATAU belum ada hasil di DB
        if ($forced) {
            simpan_hasil_topsis($conn, 'semester', $id_periode, null, $hasil);
            $notif = 'Hasil TOPSIS berhasil dihitung ulang dan disimpan.';
        } else {
            // Cek apakah sudah ada hasil di DB untuk periode ini
            $cek = $conn->query("SELECT COUNT(*) c FROM hasil_topsis WHERE id_periode = $id_periode")->fetch_assoc()['c'];
            if ($cek == 0) {
                simpan_hasil_topsis($conn, 'semester', $id_periode, null, $hasil);
            }
        }
    }
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">TOPSIS & Laporan</h4>
<p class="text-muted small mb-4">
  Hasil ditampilkan otomatis dari data terbaru. Klik <b>Hitung Ulang TOPSIS</b> untuk memaksa perhitungan & simpan ke database.
</p>

<?php if ($notif): ?>
  <div class="alert alert-success alert-auto-hide">
    <i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($notif) ?>
  </div>
<?php endif; ?>

<!-- Filter -->
<div class="card mb-4">
  <div class="card-body">
    <form method="get" class="row g-3 align-items-end">
      <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Periode</label>
        <select name="id_periode" class="form-select" required>
          <?php foreach ($periode_list as $p): ?>
            <option value="<?= $p['id_periode'] ?>" <?= $id_periode == $p['id_periode'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['tahun_ajaran'] . ' — ' . $p['semester']) ?>
              <?= $p['status'] === 'aktif' ? ' [AKTIF]' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Tingkat</label>
        <select name="tingkat" class="form-select">
          <option value="semua" <?= $tingkat==='semua'?'selected':'' ?>>Semua</option>
          <option value="X"     <?= $tingkat==='X'?'selected':'' ?>>X</option>
          <option value="XI"    <?= $tingkat==='XI'?'selected':'' ?>>XI</option>
          <option value="XII"   <?= $tingkat==='XII'?'selected':'' ?>>XII</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Kelas</label>
        <select name="kelas" class="form-select">
          <option value="semua" <?= $kelas_pilih==='semua'?'selected':'' ?>>— Semua —</option>
          <?php foreach ($kelas_list as $k): ?>
            <option value="<?= htmlspecialchars($k['nama_kelas']) ?>" <?= $kelas_pilih===$k['nama_kelas']?'selected':'' ?>>
              <?= htmlspecialchars($k['nama_kelas']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Siswa (opsional)</label>
        <select name="siswa" class="form-select" <?= empty($siswa_list)?'disabled':'' ?>>
          <option value="0">— Semua Siswa —</option>
          <?php foreach ($siswa_list as $s): ?>
            <option value="<?= $s['id_siswa'] ?>" <?= $siswa_pilih==$s['id_siswa']?'selected':'' ?>>
              <?= htmlspecialchars($s['nis']) ?> — <?= htmlspecialchars($s['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
          <button type="submit" class="btn btn-outline-secondary">
            <i class="bi bi-funnel me-1"></i> Terapkan Filter
          </button>
        </div>
        <div>
          <button type="submit" name="hitung" value="1" class="btn btn-success btn-lg">
            <i class="bi bi-calculator-fill me-1"></i> Hitung Ulang TOPSIS
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Tabs -->
<ul class="nav nav-tabs mb-3">
  <li class="nav-item">
    <a class="nav-link <?= $tab==='ranking'?'active':'' ?>" href="?id_periode=<?= $id_periode ?>&tingkat=<?= urlencode($tingkat) ?>&kelas=<?= urlencode($kelas_pilih) ?>&siswa=<?= $siswa_pilih ?>&tab=ranking">
      <i class="bi bi-trophy me-1"></i> Hasil Ranking
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $tab==='mentah'?'active':'' ?>" href="?id_periode=<?= $id_periode ?>&tingkat=<?= urlencode($tingkat) ?>&kelas=<?= urlencode($kelas_pilih) ?>&siswa=<?= $siswa_pilih ?>&tab=mentah">
      <i class="bi bi-table me-1"></i> Data Mentah
    </a>
  </li>
</ul>

<!-- TAB RANKING -->
<?php if ($tab === 'ranking'): ?>
  <?php if ($hasil): ?>
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
          <i class="bi bi-trophy-fill text-warning me-1"></i>
          Hasil Perankingan — <?= htmlspecialchars($periode_terpilih['tahun_ajaran'] . ' ' . $periode_terpilih['semester']) ?>
          <small class="text-muted ms-2">(<?= count($hasil) ?> siswa)</small>
        </span>
        <div>
          <a href="laporan_pdf.php?id_periode=<?= $id_periode ?>&kelas=<?= urlencode($kelas_pilih) ?>" class="btn btn-sm btn-outline-danger" target="_blank">
            <i class="bi bi-file-pdf me-1"></i> PDF
          </a>
          <a href="laporan_excel.php?id_periode=<?= $id_periode ?>&kelas=<?= urlencode($kelas_pilih) ?>" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-excel me-1"></i> Excel
          </a>
        </div>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th width="70" class="text-center">Rank</th>
              <th>NIS</th>
              <th>Nama Siswa</th>
              <th class="text-end">Nilai Vi</th>
              <th class="text-center">Sikap</th>
              <th class="text-center">Ekskul</th>
              <th class="text-center">Tie?</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($hasil as $h): ?>
            <tr class="<?= $h['ranking']==1?'table-warning':'' ?>">
              <td class="text-center">
                <?php if ($h['ranking'] == 1): ?>
                  <span class="badge bg-warning text-dark"><i class="bi bi-trophy-fill"></i> 1</span>
                <?php else: ?>
                  <span class="badge bg-secondary"><?= $h['ranking'] ?></span>
                <?php endif; ?>
              </td>
              <td><code><?= htmlspecialchars($h['nis']) ?></code></td>
              <td class="fw-semibold"><?= htmlspecialchars($h['nama']) ?></td>
              <td class="text-end"><b><?= number_format($h['vi'], 4) ?></b></td>
              <td class="text-center"><?= number_format($h['sikap'], 0) ?></td>
              <td class="text-center"><?= number_format($h['ekskul'], 0) ?></td>
              <td class="text-center">
                <?php if ($h['status_tie'] === 'ya'): ?>
                  <span class="badge bg-danger">Ya</span>
                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php else: ?>
    <div class="card"><div class="card-body text-center py-5 text-muted">
      <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
      Belum ada data. Pilih periode dan pastikan guru sudah input nilai.
    </div></div>
  <?php endif; ?>
<?php endif; ?>

<!-- TAB DATA MENTAH -->
<?php if ($tab === 'mentah'): ?>
  <?php if (!$data_mentah || empty($data_mentah['matriks'])): ?>
    <div class="card"><div class="card-body text-center py-5 text-muted">
      Belum ada data mentah untuk periode ini.
    </div></div>
  <?php else: ?>
    <div class="card">
      <div class="card-header">
        <i class="bi bi-table text-primary me-1"></i>
        Data Mentah — <?= htmlspecialchars($periode_terpilih['tahun_ajaran'] . ' ' . $periode_terpilih['semester']) ?>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0 small">
          <thead>
            <tr>
              <th width="50">#</th>
              <th>NIS</th>
              <th>Nama</th>
              <th class="text-center">C1 (PR)</th>
              <th class="text-center">C2 (Presensi)</th>
              <th class="text-center">C3 (UH)</th>
              <th class="text-center">C4 (PTS)</th>
              <th class="text-center">C5 (PAS)</th>
              <th class="text-center">Sikap</th>
              <th class="text-center">Ekskul</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            foreach (array_keys($data_mentah['matriks']) as $sid):
              $row = $data_mentah['matriks'][$sid];
              $s = null;
              foreach ($data_mentah['siswa'] as $sw) if ($sw['id_siswa'] == $sid) { $s = $sw; break; }
              if (!$s) continue;
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><code><?= htmlspecialchars($s['nis']) ?></code></td>
              <td class="fw-semibold"><?= htmlspecialchars($s['nama']) ?></td>
              <td class="text-center"><?= number_format($row['C1'], 2) ?></td>
              <td class="text-center"><?= number_format($row['C2'], 2) ?>%</td>
              <td class="text-center"><?= number_format($row['C3'], 2) ?></td>
              <td class="text-center"><?= number_format($row['C4'], 2) ?></td>
              <td class="text-center"><?= number_format($row['C5'], 2) ?></td>
              <td class="text-center"><?= number_format($data_mentah['sikap'][$sid] ?? 0, 0) ?></td>
              <td class="text-center"><?= number_format($data_mentah['ekskul'][$sid] ?? 0, 0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>