<?php
$page_title = 'Assign Mapel ke Kelas';
require_once __DIR__ . '/../includes/header.php';
cek_role('is_admin');

// Ambil periode (default: aktif)
$periode_list = $conn->query("SELECT * FROM periode ORDER BY tahun_ajaran DESC, semester")->fetch_all(MYSQLI_ASSOC);
$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();
$id_periode = (int)($_GET['id_periode'] ?? ($periode_aktif['id_periode'] ?? 0));

// Ambil mapel + guru pengampu
$mapel_list = $conn->query("
    SELECT m.id_mapel, m.nama_mapel, g.nama AS nama_guru
    FROM mata_pelajaran m
    JOIN guru g ON m.id_guru = g.id_guru
    ORDER BY m.nama_mapel
")->fetch_all(MYSQLI_ASSOC);

// Ambil kelas
$kelas_list = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas")->fetch_all(MYSQLI_ASSOC);

// Ambil assignment existing untuk periode ini
$assignments = [];
if ($id_periode) {
    $stmt = $conn->prepare("SELECT id_mapel, id_kelas FROM mapel_kelas WHERE id_periode = ?");
    $stmt->bind_param("i", $id_periode);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) {
        $assignments[$row['id_mapel']][$row['id_kelas']] = true;
    }
    $stmt->close();
}

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Assign Mapel ke Kelas</h4>
<p class="text-muted small mb-4">
  Centang kotak untuk menandai <b>mapel X diajarkan di kelas Y</b> pada periode terpilih.
  Guru hanya bisa input nilai di kelas yang dicentang.
</p>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert alert-success alert-auto-hide"><i class="bi bi-check-circle me-1"></i>
    <?= $_GET['msg'] === 'sukses' ? 'Assignment berhasil disimpan.' : '' ?>
  </div>
<?php endif; ?>

<?php if (empty($periode_list)): ?>
  <div class="alert alert-warning">Belum ada periode. Tambah periode dulu di menu Periode.</div>
<?php elseif (empty($mapel_list)): ?>
  <div class="alert alert-info">Belum ada mata pelajaran. Tambah dulu di menu Mata Pelajaran.</div>
<?php elseif (empty($kelas_list)): ?>
  <div class="alert alert-info">Belum ada kelas. Tambah dulu di menu Data Kelas.</div>
<?php else: ?>

  <div class="card mb-3">
    <div class="card-body py-3">
      <form method="get" class="row g-2 align-items-center">
        <div class="col-auto"><label class="small fw-semibold">Periode:</label></div>
        <div class="col-md-4">
          <select name="id_periode" class="form-select form-select-sm" onchange="this.form.submit()">
            <?php foreach ($periode_list as $p): ?>
              <option value="<?= $p['id_periode'] ?>" <?= $id_periode == $p['id_periode'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['tahun_ajaran'] . ' — ' . $p['semester']) ?>
                (<?= $p['status'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </form>
    </div>
  </div>

  <form method="post" action="mapel_kelas_aksi.php">
    <input type="hidden" name="id_periode" value="<?= $id_periode ?>">

    <div class="card">
      <div class="card-header">
        <span class="fw-semibold">
          <i class="bi bi-grid-3x3-gap text-primary me-1"></i>
          Grid Assignment Mapel × Kelas
        </span>
        <span class="badge bg-primary ms-2"><?= count($mapel_list) ?> mapel × <?= count($kelas_list) ?> kelas</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="min-width:220px;" class="text-center">Mata Pelajaran</th>
                <?php foreach ($kelas_list as $k): ?>
                  <th class="text-center" style="min-width:100px;"><?= htmlspecialchars($k['nama_kelas']) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($mapel_list as $m): ?>
              <tr>
                <td>
                  <div class="fw-semibold"><?= htmlspecialchars($m['nama_mapel']) ?></div>
                  <small class="text-muted"><i class="bi bi-person-badge"></i> <?= htmlspecialchars($m['nama_guru']) ?></small>
                </td>
                <?php foreach ($kelas_list as $k):
                  $checked = isset($assignments[$m['id_mapel']][$k['id_kelas']]);
                ?>
                <td class="text-center">
                  <input class="form-check-input" type="checkbox"
                         name="assign[<?= $m['id_mapel'] ?>][<?= $k['id_kelas'] ?>]"
                         value="1" <?= $checked ? 'checked' : '' ?>>
                </td>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="card-footer bg-white text-end">
        <button type="submit" class="btn btn-primary" 
                onclick="return confirm('Simpan perubahan assignment?')">
          <i class="bi bi-save me-1"></i> Simpan Assignment
        </button>
      </div>
    </div>
  </form>

  <div class="card mt-3">
    <div class="card-header"><i class="bi bi-info-circle text-primary me-1"></i> Cara Baca</div>
    <div class="card-body small">
      <ul class="mb-0">
        <li>Contoh: baris <b>Biologi</b>, kolom <b>XII-A</b> dicentang → Siti Rahmah mengajar Biologi di XII-A.</li>
        <li>Kalau kolom XII-B juga dicentang → Siti Rahmah mengajar Biologi di XII-A <b>dan</b> XII-B.</li>
        <li>Guru <b>hanya bisa input nilai</b> di kelas yang dicentang untuk periode ini.</li>
        <li>Assignment <b>per periode</b>. Kalau semester ganti, guru harus di-assign ulang.</li>
      </ul>
    </div>
  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>