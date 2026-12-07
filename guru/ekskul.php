<?php
$page_title = 'Input Nilai Ekstrakurikuler';
require_once __DIR__ . '/../includes/header.php';
cek_login();

if ($user['is_ekskul'] !== 'ya') die('Akses ditolak.');

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();

// Daftar ekskul dari foto papan nama SMAN 14 Medan
$daftar_ekskul = [
  'KIR (Kelompok Ilmiah Remaja)',
  'Rohani Kristen',
  'Rohani Islam',
  'Gerakan Pramuka',
  'OSIS',
  'Silat',
  'Volly',
  'Teater',
  'Paduan Suara',
  'Sanggar Tari',
  'Dance',
  'Basketball',
  'Futsal Club',
  'Pasgardkibra',
];

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Input Nilai Ekstrakurikuler</h4>
<p class="text-muted small mb-4">Nilai ekskul + predikat per siswa (tie-breaker setelah sikap).</p>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada periode aktif.</div>
<?php else: ?>

  <div class="card mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Kelas</label>
          <select id="selKelas" class="form-select">
            <option value="">— Pilih Kelas —</option>
            <?php
            $kelas_list = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
            while ($k = $kelas_list->fetch_assoc()):
            ?>
              <option value="<?= $k['id_kelas'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold">Nama Ekstrakurikuler</label>
          <select id="selEkskul" class="form-select">
            <option value="">— Pilih Ekskul —</option>
            <?php foreach ($daftar_ekskul as $e): ?>
              <option value="<?= htmlspecialchars($e) ?>"><?= htmlspecialchars($e) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <button id="btnTampil" class="btn btn-primary w-100" disabled>
            <i class="bi bi-search me-1"></i> Tampilkan
          </button>
        </div>
      </div>
    </div>
  </div>

  <form id="formEkskul" method="post" action="ekskul_aksi.php" style="display:none;">
    <input type="hidden" name="aksi" value="simpan_bulk">
    <input type="hidden" name="id_kelas" id="inKelas">
    <input type="hidden" name="nama_ekskul" id="inEkskul">
    <input type="hidden" name="id_periode" value="<?= $periode_aktif['id_periode'] ?>">
    <input type="hidden" name="id_guru" value="<?= $user['id_guru'] ?>">

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold" id="infoTampil"></span>
        <span class="badge bg-primary" id="jmlSiswa">0 siswa</span>
      </div>
      <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th width="50">#</th>
              <th>NIS</th>
              <th>Nama Siswa</th>
              <th width="150">Nilai Ekskul</th>
              <th width="150">Predikat</th>
            </tr>
          </thead>
          <tbody id="tbodySiswa"></tbody>
        </table>
      </div>
      <div class="card-footer bg-white text-end">
        <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i> Simpan Ekskul</button>
      </div>
    </div>
  </form>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
const selKelas = document.getElementById('selKelas');
const selEkskul = document.getElementById('selEkskul');
const btnTampil = document.getElementById('btnTampil');

function cekSiap() { btnTampil.disabled = !(selKelas.value && selEkskul.value); }
[selKelas, selEkskul].forEach(s => s.addEventListener('change', cekSiap));

btnTampil.addEventListener('click', async () => {
  const id_kelas = selKelas.value;
  const ekskul = selEkskul.value;
  const id_periode = <?= $periode_aktif['id_periode'] ?? 0 ?>;

  btnTampil.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
  try {
    const res = await fetch(`get_siswa_ekskul.php?id_kelas=${id_kelas}&nama_ekskul=${encodeURIComponent(ekskul)}&id_periode=${id_periode}`);
    const data = await res.json();

    document.getElementById('inKelas').value = id_kelas;
    document.getElementById('inEkskul').value = ekskul;

    const tbody = document.getElementById('tbodySiswa');
    tbody.innerHTML = '';

    data.siswa.forEach((s, i) => {
      const n = s.nilai_existing ?? '';
      const p = s.predikat_existing ?? '';
      tbody.innerHTML += `
        <tr>
          <td>${i+1}</td>
          <td><code>${s.nis}</code></td>
          <td class="fw-semibold">${s.nama}</td>
          <td><input type="number" name="nilai[${s.id_siswa}]" class="form-control form-control-sm"
                     min="0" max="100" step="0.01" value="${n}" placeholder="0-100"></td>
          <td>
            <select name="predikat[${s.id_siswa}]" class="form-select form-select-sm">
              <option value="">-</option>
              <option value="SB" ${p==='SB'?'selected':''}>SB (Sangat Baik)</option>
              <option value="B"  ${p==='B'?'selected':''}>B (Baik)</option>
              <option value="C"  ${p==='C'?'selected':''}>C (Cukup)</option>
              <option value="K"  ${p==='K'?'selected':''}>K (Kurang)</option>
            </select>
          </td>
        </tr>`;
    });

    document.getElementById('jmlSiswa').textContent = data.siswa.length + ' siswa';
    document.getElementById('infoTampil').textContent = ekskul + ' — ' + data.nama_kelas;
    document.getElementById('formEkskul').style.display = 'block';
  } catch (e) {
    alert('Gagal: ' + e.message);
  }
  btnTampil.innerHTML = '<i class="bi bi-search me-1"></i> Tampilkan';
});
</script>