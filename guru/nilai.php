<?php
$page_title = 'Input Nilai Akademik';
require_once __DIR__ . '/../includes/header.php';
cek_login();
$user = get_user_login($conn);

if ($user['is_mapel'] !== 'ya') die('Akses ditolak.');

$periode_aktif = $conn->query("SELECT * FROM periode WHERE status='aktif' LIMIT 1")->fetch_assoc();
$id_periode = $periode_aktif['id_periode'] ?? 0;

// Mapel yang diampu
$stmt = $conn->prepare("
    SELECT m.id_mapel, m.nama_mapel, k.id_kelas, k.nama_kelas
    FROM mata_pelajaran m
    LEFT JOIN mapel_kelas mk ON mk.id_mapel = m.id_mapel AND mk.id_periode = ?
    LEFT JOIN kelas k ON mk.id_kelas = k.id_kelas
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
    if ($row['id_kelas']) $mapel_data[$idm]['kelas'][$row['id_kelas']] = $row['nama_kelas'];
}
$stmt->close();

$ada_assign = false;
foreach ($mapel_data as $m) if (!empty($m['kelas'])) { $ada_assign = true; break; }

$label_akhir = ($periode_aktif && $periode_aktif['semester'] === 'Genap')
    ? 'PAT (Penilaian Akhir Tahun)'
    : 'PAS (Penilaian Akhir Semester)';

require_once __DIR__ . '/../includes/sidebar.php';
?>

<h4 class="fw-bold mb-1">Input Nilai Akademik</h4>
<p class="text-muted small mb-4">Pilih mapel, kelas, dan jenis nilai. Kolom PR/UH bisa ditambah atau dihapus sesuai jumlah tugas.</p>

<?php if (!$periode_aktif): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada periode aktif.</div>
<?php elseif (empty($mapel_data)): ?>
  <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Anda belum di-assign sebagai pengampu mapel.</div>
<?php elseif (!$ada_assign): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i><b>Anda belum di-assign mengajar kelas manapun.</b></div>
<?php else: ?>

  <div class="card mb-4">
    <div class="card-body">
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Mata Pelajaran</label>
          <select id="selMapel" class="form-select">
            <option value="">— Pilih Mapel —</option>
            <?php foreach ($mapel_data as $idm => $m): ?>
              <option value="<?= $idm ?>" <?= empty($m['kelas']) ? 'disabled' : '' ?>><?= htmlspecialchars($m['nama_mapel']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Kelas</label>
          <select id="selKelas" class="form-select" disabled>
            <option value="">— Pilih Mapel dulu —</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold">Jenis Nilai</label>
          <select id="selJenis" class="form-select" disabled>
            <option value="">— Pilih Jenis —</option>
            <option value="PR">PR / Tugas</option>
            <option value="UH">UH (Ulangan Harian)</option>
            <option value="PTS">PTS</option>
            <option value="PAS"><?= $label_akhir ?></option>
          </select>
        </div>
        <div class="col-md-2">
          <button id="btnTampil" class="btn btn-primary w-100" disabled>
            <i class="bi bi-search me-1"></i> Tampilkan
          </button>
        </div>
      </div>
      <small class="text-muted d-block mt-2">
        <i class="bi bi-calendar3 me-1"></i>
        Periode: <b><?= htmlspecialchars($periode_aktif['tahun_ajaran'] . ' — ' . $periode_aktif['semester']) ?></b>
      </small>
    </div>
  </div>

  <form id="formNilai" method="post" action="nilai_aksi.php" style="display:none;">
    <input type="hidden" name="aksi" value="simpan_bulk">
    <input type="hidden" name="id_mapel" id="inMapel">
    <input type="hidden" name="id_kelas" id="inKelas">
    <input type="hidden" name="jenis_nilai" id="inJenis">
    <input type="hidden" name="id_periode" value="<?= $id_periode ?>">

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span id="infoTampil" class="fw-semibold"></span>
        <div>
          <button type="button" id="btnTambahKolom" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle me-1"></i> Tambah Kolom
          </button>
          <span class="badge bg-primary ms-2" id="jmlSiswa">0 siswa</span>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-bordered align-middle mb-0" id="tabelNilai">
            <thead class="table-light" id="theadNilai"></thead>
            <tbody id="tbodySiswa"></tbody>
          </table>
        </div>
      </div>
      <div class="card-footer bg-white d-flex justify-content-between">
        <small class="text-muted"><i class="bi bi-info-circle"></i> Kosongkan sel jika siswa tidak mengumpulkan tugas tersebut.</small>
        <button type="submit" class="btn btn-success">
          <i class="bi bi-save me-1"></i> Simpan Semua Nilai
        </button>
      </div>
    </div>
  </form>

  <script>
  const MAPEL_KELAS = <?= json_encode(array_map(fn($m)=>$m['kelas'], $mapel_data)) ?>;
  let currentJenis = '';

  const selMapel = document.getElementById('selMapel');
  const selKelas = document.getElementById('selKelas');
  const selJenis = document.getElementById('selJenis');
  const btnTampil = document.getElementById('btnTampil');
  const btnTambahKolom = document.getElementById('btnTambahKolom');

  function cekSiap() { btnTampil.disabled = !(selMapel.value && selKelas.value && selJenis.value); }

  selMapel.addEventListener('change', function() {
    const idm = this.value;
    selKelas.innerHTML = '<option value="">— Pilih Kelas —</option>';
    selKelas.disabled = !idm;
    selJenis.value = '';
    selJenis.disabled = !idm;
    btnTampil.disabled = true;
    if (idm && MAPEL_KELAS[idm]) {
      Object.keys(MAPEL_KELAS[idm]).forEach(function(idk) {
        const opt = document.createElement('option');
        opt.value = idk;
        opt.textContent = MAPEL_KELAS[idm][idk];
        selKelas.appendChild(opt);
      });
    }
  });

  selKelas.addEventListener('change', function() { selJenis.disabled = !this.value; cekSiap(); });
  selJenis.addEventListener('change', cekSiap);

  btnTampil.addEventListener('click', async () => {
    const id_mapel = selMapel.value;
    const id_kelas = selKelas.value;
    const jenis    = selJenis.value;
    const id_periode = <?= $id_periode ?>;

    currentJenis = jenis;
    btnTampil.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    try {
      const res = await fetch(`get_nilai_existing.php?id_mapel=${id_mapel}&id_kelas=${id_kelas}&jenis_nilai=${jenis}&id_periode=${id_periode}`);
      const data = await res.json();

      if (data.error) { alert(data.error); btnTampil.innerHTML = '<i class="bi bi-search me-1"></i> Tampilkan'; return; }

      document.getElementById('inMapel').value = id_mapel;
      document.getElementById('inKelas').value = id_kelas;
      document.getElementById('inJenis').value = jenis;

      renderTabel(data.siswa, jenis);

      document.getElementById('jmlSiswa').textContent = data.siswa.length + ' siswa';
      document.getElementById('infoTampil').textContent = data.nama_mapel + ' — ' + data.nama_kelas + ' — ' + data.label_jenis;
      document.getElementById('formNilai').style.display = 'block';

      // Show/hide tombol tambah kolom (hanya PR & UH)
      btnTambahKolom.style.display = (jenis === 'PR' || jenis === 'UH') ? 'inline-block' : 'none';
    } catch (e) {
      alert('Gagal memuat: ' + e.message);
    }
    btnTampil.innerHTML = '<i class="bi bi-search me-1"></i> Tampilkan';
  });

  function renderTabel(siswa, jenis) {
    // Hitung max kolom
    let maxKolom = 1;
    siswa.forEach(s => { if (s.nilais && s.nilais.length > maxKolom) maxKolom = s.nilais.length; });

    // Untuk PTS/PAS, paksa 1 kolom
    if (jenis === 'PTS' || jenis === 'PAS') maxKolom = 1;

    // Header
    const prefix = jenis === 'PR' ? 'PR' : (jenis === 'UH' ? 'UH' : jenis);
    const thead = document.getElementById('theadNilai');
    let headHtml = '<tr><th width="50">#</th><th width="100">NIS</th><th>Nama Siswa</th>';
    for (let i = 1; i <= maxKolom; i++) {
      headHtml += `<th class="text-center" style="min-width:100px;">
        ${prefix}${i}
        ${maxKolom > 1 ? `<button type="button" class="btn btn-sm btn-link text-danger p-0 ms-1 hapus-kolom" data-kolom="${i-1}" title="Hapus kolom">&times;</button>` : ''}
      </th>`;
    }
    headHtml += '</tr>';
    thead.innerHTML = headHtml;

    // Body
    const tbody = document.getElementById('tbodySiswa');
    tbody.innerHTML = '';
    siswa.forEach((s, idx) => {
      let row = `<tr>
        <td>${idx+1}</td>
        <td><code>${s.nis}</code></td>
        <td class="fw-semibold">${s.nama}</td>`;
      for (let i = 0; i < maxKolom; i++) {
        const val = (s.nilais && s.nilais[i] !== undefined) ? s.nilais[i] : '';
        row += `<td><input type="number" name="nilai[${s.id_siswa}][]" class="form-control form-control-sm"
                 min="0" max="100" step="0.01" value="${val}" placeholder="—"></td>`;
      }
      row += '</tr>';
      tbody.innerHTML += row;
    });

    // Bind tombol hapus kolom
    document.querySelectorAll('.hapus-kolom').forEach(btn => {
      btn.addEventListener('click', function() {
        if (!confirm('Hapus kolom ini? Nilai di kolom ini akan hilang saat disimpan.')) return;
        const idxKolom = parseInt(this.getAttribute('data-kolom'));
        hapusKolom(idxKolom);
      });
    });
  }

  function hapusKolom(idx) {
    // Hapus header
    const headRows = document.getElementById('theadNilai').querySelectorAll('tr');
    headRows.forEach(tr => {
      const ths = tr.querySelectorAll('th');
      // Kolom = 3 + idx (3 kolom awal: #, NIS, Nama)
      if (ths[3 + idx]) ths[3 + idx].remove();
    });
    // Hapus cell body
    const bodyRows = document.getElementById('tbodySiswa').querySelectorAll('tr');
    bodyRows.forEach(tr => {
      const tds = tr.querySelectorAll('td');
      if (tds[3 + idx]) tds[3 + idx].remove();
    });
    // Rename header supaya berurutan
    renumberHeader();
  }

  function renumberHeader() {
    const ths = document.getElementById('theadNilai').querySelectorAll('tr th');
    const prefix = currentJenis === 'PR' ? 'PR' : (currentJenis === 'UH' ? 'UH' : currentJenis);
    let num = 1;
    for (let i = 3; i < ths.length; i++) {
      const btnHtml = ths[i].querySelector('.hapus-kolom') ? ths[i].querySelector('.hapus-kolom').outerHTML : '';
      ths[i].innerHTML = `${prefix}${num} ${btnHtml}`;
      // Update data-kolom
      const btn = ths[i].querySelector('.hapus-kolom');
      if (btn) btn.setAttribute('data-kolom', num - 1);
      num++;
    }
    // Rebind
    document.querySelectorAll('.hapus-kolom').forEach(btn => {
      const newBtn = btn.cloneNode(true);
      btn.replaceWith(newBtn);
      newBtn.addEventListener('click', function() {
        if (!confirm('Hapus kolom ini?')) return;
        hapusKolom(parseInt(this.getAttribute('data-kolom')));
      });
    });
  }

  btnTambahKolom.addEventListener('click', function() {
    const ths = document.getElementById('theadNilai').querySelectorAll('tr th');
    const kolomBaru = ths.length - 3 + 1; // kolom ke-n
    const prefix = currentJenis === 'PR' ? 'PR' : 'UH';

    // Tambah th
    const newTh = document.createElement('th');
    newTh.className = 'text-center';
    newTh.style.minWidth = '100px';
    newTh.innerHTML = `${prefix}${kolomBaru} <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-1 hapus-kolom" data-kolom="${kolomBaru-1}">&times;</button>`;
    document.getElementById('theadNilai').querySelector('tr').appendChild(newTh);

    // Tambah td di setiap baris
    document.querySelectorAll('#tbodySiswa tr').forEach(tr => {
      const td = document.createElement('td');
      const idSiswa = tr.querySelector('input').name.match(/\[(\d+)\]/)[1];
      td.innerHTML = `<input type="number" name="nilai[${idSiswa}][]" class="form-control form-control-sm" min="0" max="100" step="0.01" placeholder="—">`;
      tr.appendChild(td);
    });

    // Rebind hapus
    document.querySelectorAll('.hapus-kolom').forEach(btn => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', function() {
        if (!confirm('Hapus kolom ini?')) return;
        hapusKolom(parseInt(this.getAttribute('data-kolom')));
      });
    });
  });
  </script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>