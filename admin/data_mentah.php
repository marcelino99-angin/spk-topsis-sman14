<?php
$page_title = 'Data Mentah';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/topsis.php';
cek_role('is_admin');

$tahun_ajaran = $_GET['tahun'] ?? '';
$tingkat      = $_GET['tingkat'] ?? 'semua';
$kelas_pilih  = $_GET['kelas'] ?? 'semua';
$siswa_pilih  = (int)($_GET['siswa'] ?? 0);

$periode_ids = [];
$mode = '';
if ($tahun_ajaran) {
    $mode = cek_mode_tahun_ajaran($conn, $tahun_ajaran);
    $pl = get_periode_by_tahun($conn, $tahun_ajaran);
    foreach ($pl as $p) $periode_ids[] = (int)$p['id_periode'];
}

$data = null;
if (!empty($periode_ids)) {
    $data = get_matriks_keputusan(
        $conn,
        $periode_ids,
        $kelas_pilih === 'semua' ? null : $kelas_pilih,
        $siswa_pilih > 0 ? $siswa_pilih : null
    );
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Data Mentah</h4>
    <p class="text-muted small mb-0">
      Tahun Ajaran <b><?= htmlspecialchars($tahun_ajaran) ?></b> — Mode <b><?= strtoupper($mode) ?></b>
      — Filter: <?= htmlspecialchars($kelas_pilih) ?>
    </p>
  </div>
  <a href="topsis.php?tahun=<?= urlencode($tahun_ajaran) ?>&tingkat=<?= urlencode($tingkat) ?>&kelas=<?= urlencode($kelas_pilih) ?>"
     class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<?php if (!$data || empty($data['matriks'])): ?>
  <div class="alert alert-info">Tidak ada data.</div>
<?php else: ?>
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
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
            $ids = array_keys($data['matriks']);
            foreach ($ids as $sid):
              $row = $data['matriks'][$sid];
              $s = null;
              foreach ($data['siswa'] as $sw) if ($sw['id_siswa'] == $sid) { $s = $sw; break; }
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
              <td class="text-center"><?= number_format($data['sikap'][$sid] ?? 0, 0) ?></td>
              <td class="text-center"><?= number_format($data['ekskul'][$sid] ?? 0, 0) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="card mt-3">
    <div class="card-header"><i class="bi bi-info-circle text-primary me-1"></i> Keterangan Perhitungan</div>
    <div class="card-body small">
      <ul class="mb-0">
        <li><b>C1 (PR), C3 (UH), C4 (PTS), C5 (PAS)</b>: Opsi B (Fixed Denominator) — SUM(nilai) ÷ MAX(jumlah input) di kelas yang sama.</li>
        <li><b>C2 (Presensi)</b>: (jumlah hadir ÷ total hari yang diinput) × 100.</li>
        <li><b>Mode tahunan</b>: nilai tiap kriteria = rata-rata dari 2 semester (Ganjil + Genap).</li>
        <li><b>Tie-breaker</b>: Vi → sikap → ekskul → NIS.</li>
      </ul>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>