<?php
$page_title = 'Input Presensi';
require_once __DIR__ . '/../includes/header.php';
cek_login();

if ($user['is_wali_kelas'] !== 'ya') {
    die('Akses ditolak.');
}

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();

// Kelas yang diwalikan
$stmt = $conn->prepare("SELECT * FROM kelas WHERE id_guru = ? LIMIT 1");
$stmt->bind_param("i", $user['id_guru']);
$stmt->execute();
$kelas_wali = $stmt->get_result()->fetch_assoc();
$stmt->close();

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Input Presensi Harian</h4>
<p class="text-muted small mb-4">
  Input kehadiran siswa untuk satu tanggal sekaligus.
  <?php if ($kelas_wali): ?>
    Kelas Anda: <b><?= htmlspecialchars($kelas_wali['nama_kelas']) ?></b>
  <?php endif; ?>
</p>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada periode aktif.</div>
<?php elseif (!$kelas_wali): ?>
  <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Anda belum di-assign sebagai wali kelas. Hubungi admin.</div>
<?php else: ?>

  <div class="card mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Tanggal</label>
          <input type="date" id="inTanggal" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="col-md-2">
          <button id="btnTampil" class="btn btn-primary w-100">
            <i class="bi bi-search me-1"></i> Tampilkan
          </button>
        </div>
      </div>
    </div>
  </div>

  <form id="formPresensi" method="post" action="presensi_aksi.php" style="display:none;">
    <input type="hidden" name="aksi" value="simpan_bulk">
    <input type="hidden" name="id_kelas" value="<?= $kelas_wali['id_kelas'] ?>">
    <input type="hidden" name="id_periode" value="<?= $periode_aktif['id_periode'] ?>">
    <input type="hidden" name="tanggal" id="inTanggalHidden">

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold" id="infoTanggal"></span>
        <span class="badge bg-primary" id="jmlSiswa">0 siswa</span>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th width="50">#</th>
              <th>NIS</th>
              <th>Nama</th>
              <th class="text-center" width="320">Status Kehadiran</th>
            </tr>
          </thead>
          <tbody id="tbodySiswa"></tbody>
        </table>
      </div>
      <div class="card-footer bg-white text-end">
        <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i> Simpan Presensi</button>
      </div>
    </div>
  </form>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const btnTampil = document.getElementById('btnTampil');
const inTanggal = document.getElementById('inTanggal');

btnTampil.addEventListener('click', async () => {
  const tanggal = inTanggal.value;
  if (!tanggal) return alert('Pilih tanggal.');

  btnTampil.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

  try {
    const res = await fetch(`get_siswa_presensi.php?tanggal=${tanggal}&id_kelas=<?= $kelas_wali['id_kelas'] ?? 0 ?>&id_periode=<?= $periode_aktif['id_periode'] ?? 0 ?>`);
    const data = await res.json();

    document.getElementById('inTanggalHidden').value = tanggal;
    const tbody = document.getElementById('tbodySiswa');
    tbody.innerHTML = '';

    const statuses = ['hadir', 'sakit', 'izin', 'alpa'];
    const colors = {hadir:'success', sakit:'warning', izin:'info', alpa:'danger'};
    const labels = {hadir:'Hadir', sakit:'Sakit', izin:'Izin', alpa:'Alpa'};

    data.siswa.forEach((s, i) => {
      const current = s.status || 'hadir';
      let radios = '';
      statuses.forEach(st => {
        radios += `
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio"
                   name="status[${s.id_siswa}]" id="st_${s.id_siswa}_${st}"
                   value="${st}" ${current === st ? 'checked' : ''}>
            <label class="form-check-label small" for="st_${s.id_siswa}_${st}">
              <span class="badge bg-${colors[st]}">${labels[st]}</span>
            </label>
          </div>`;
      });
      tbody.innerHTML += `
        <tr>
          <td>${i+1}</td>
          <td><code>${s.nis}</code></td>
          <td class="fw-semibold">${s.nama}</td>
          <td class="text-center">${radios}</td>
        </tr>`;
    });

    document.getElementById('jmlSiswa').textContent = data.siswa.length + ' siswa';
    document.getElementById('infoTanggal').textContent =
      'Presensi — ' + new Date(tanggal).toLocaleDateString('id-ID', {day:'numeric',month:'long',year:'numeric'});
    document.getElementById('formPresensi').style.display = 'block';
  } catch (e) {
    alert('Gagal: ' + e.message);
  }
  btnTampil.innerHTML = '<i class="bi bi-search me-1"></i> Tampilkan';
});
</script>