<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);
if (!$user || ($user['is_admin'] !== 'ya' && $user['is_kepsek'] !== 'ya')) {
    die('Akses ditolak.');
}

require_once __DIR__ . '/../includes/topsis.php';

$id_periode = (int)($_GET['id_periode'] ?? 0);
$kelas = $_GET['kelas'] ?? 'semua';
if (!$id_periode) die('Pilih periode.');

$periode = $conn->query("SELECT * FROM periode WHERE id_periode=$id_periode")->fetch_assoc();
if (!$periode) die('Periode tidak ditemukan.');

// AUTO-COMPUTE
$kriteria = $conn->query("SELECT * FROM kriteria ORDER BY kode")->fetch_all(MYSQLI_ASSOC);
$fk = ($kelas === 'semua') ? null : $kelas;

$data = get_matriks_keputusan($conn, [$id_periode], $fk, null);
if (empty($data['matriks'])) die('Tidak ada data nilai.');

$res = hitung_topsis($data, $kriteria);
$hasil = $res['hasil'];
$matriks = $data['matriks'];
$sikap_data = $data['sikap'] ?? [];
$ekskul_data = $data['ekskul'] ?? [];

// Map siswa
$map_siswa = [];
foreach ($data['siswa'] as $s) {
    $map_siswa[$s['id_siswa']] = [
        'nis' => $s['nis'],
        'nama' => $s['nama'],
        'nama_kelas' => $s['nama_kelas'] ?? '-',
    ];
}

// Ambil data mentah
$id_kelas_filter = '';
if ($fk) {
    $idk = $conn->query("SELECT id_kelas FROM kelas WHERE nama_kelas='" . $conn->real_escape_string($fk) . "'")->fetch_assoc();
    if ($idk) $id_kelas_filter = " AND s.id_kelas = " . (int)$idk['id_kelas'];
}

$sql_raw = "SELECT s.id_siswa, n.jenis_nilai, n.nilai
            FROM siswa s JOIN nilai_akademik n ON s.id_siswa = n.id_siswa
            WHERE n.id_periode = ? $id_kelas_filter
            ORDER BY s.id_siswa, n.jenis_nilai, n.id_nilai";
$stmt = $conn->prepare($sql_raw);
$stmt->bind_param("i", $id_periode);
$stmt->execute();
$r = $stmt->get_result();
$raw = [];
while ($row = $r->fetch_assoc()) $raw[$row['id_siswa']][$row['jenis_nilai']][] = (float)$row['nilai'];
$stmt->close();

// Presensi per siswa
$sql_pres = "SELECT s.id_siswa,
    SUM(CASE WHEN p.status='hadir' THEN 1 ELSE 0 END) AS hadir,
    SUM(CASE WHEN p.status='sakit' THEN 1 ELSE 0 END) AS sakit,
    SUM(CASE WHEN p.status='izin'  THEN 1 ELSE 0 END) AS izin,
    SUM(CASE WHEN p.status='alpa'  THEN 1 ELSE 0 END) AS alpa,
    COUNT(p.id_presensi) AS total
    FROM siswa s LEFT JOIN presensi p ON s.id_siswa = p.id_siswa AND p.id_periode = ?
    WHERE 1=1 $id_kelas_filter GROUP BY s.id_siswa";
$stmt2 = $conn->prepare($sql_pres);
$stmt2->bind_param("i", $id_periode);
$stmt2->execute();
$r2 = $stmt2->get_result();
$presensi = [];
while ($row = $r2->fetch_assoc()) $presensi[$row['id_siswa']] = $row;
$stmt2->close();

$filename = 'Laporan_TOPSIS_'.str_replace('/','-',$periode['tahun_ajaran']).'_'.$periode['semester'].'_'.date('Ymd').'.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');

$output = fopen('php://output','w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// ==== BAGIAN A: RANKING ====
fputcsv($output, ['LAPORAN HASIL PERANKINGAN SISWA BERPRESTASI']);
fputcsv($output, ['SMA NEGERI 14 MEDAN — METODE TOPSIS']);
fputcsv($output, ['Periode', $periode['tahun_ajaran'].' — '.$periode['semester']]);
fputcsv($output, ['Kelas', $kelas === 'semua' ? 'Semua Kelas' : $kelas]);
fputcsv($output, ['Jumlah Siswa', count($hasil)]);
fputcsv($output, ['Tanggal Cetak', date('d/m/Y H:i')]);
fputcsv($output, []);
fputcsv($output, ['BAGIAN A — HASIL RANKING']);
fputcsv($output, ['Ranking','NIS','Nama Siswa','Kelas','C1 (PR)','C2 (Pres %)','C3 (UH)','C4 (PTS)','C5 (PAS)','Sikap','Ekskul','Nilai Vi','Status Tie']);

$rank = 1;
foreach ($hasil as $h) {
    $sid = $h['id_siswa'];
    $s = $map_siswa[$sid] ?? ['nis'=>'-','nama'=>'-','nama_kelas'=>'-'];
    fputcsv($output, [
        $rank++, $s['nis'], $s['nama'], $s['nama_kelas'],
        number_format($matriks[$sid]['C1'], 2),
        number_format($matriks[$sid]['C2'], 2),
        number_format($matriks[$sid]['C3'], 2),
        number_format($matriks[$sid]['C4'], 2),
        number_format($matriks[$sid]['C5'], 2),
        number_format($sikap_data[$sid] ?? 0, 0),
        number_format($ekskul_data[$sid] ?? 0, 0),
        number_format($h['vi'], 4),
        $h['status_tie']==='ya'?'Ya':'-',
    ]);
}

// ==== BAGIAN B: DATA MENTAH ====
fputcsv($output, []);
fputcsv($output, []);
fputcsv($output, ['BAGIAN B — DATA MENTAH NILAI SISWA']);

// Header dinamis 10 PR + 3 UH
$header_mentah = ['NIS','Nama','Kelas'];
for ($i = 1; $i <= 10; $i++) $header_mentah[] = "PR$i";
for ($i = 1; $i <= 3; $i++) $header_mentah[] = "UH$i";
$header_mentah = array_merge($header_mentah, ['PTS','PAS','Hadir','Sakit','Izin','Alpa','Total Hari','Sikap','Ekskul']);
fputcsv($output, $header_mentah);

foreach ($hasil as $h) {
    $sid = $h['id_siswa'];
    $s = $map_siswa[$sid] ?? ['nis'=>'-','nama'=>'-','nama_kelas'=>'-'];
    $pr = $raw[$sid]['PR'] ?? [];
    $uh = $raw[$sid]['UH'] ?? [];
    $pts = $raw[$sid]['PTS'][0] ?? '';
    $pas = $raw[$sid]['PAS'][0] ?? '';
    $p = $presensi[$sid] ?? ['hadir'=>0,'sakit'=>0,'izin'=>0,'alpa'=>0,'total'=>0];

    $row_out = [$s['nis'], $s['nama'], $s['nama_kelas']];
    for ($i = 0; $i < 10; $i++) $row_out[] = $pr[$i] ?? '';
    for ($i = 0; $i < 3; $i++)  $row_out[] = $uh[$i] ?? '';
    $row_out[] = $pts;
    $row_out[] = $pas;
    $row_out[] = $p['hadir'];
    $row_out[] = $p['sakit'];
    $row_out[] = $p['izin'];
    $row_out[] = $p['alpa'];
    $row_out[] = $p['total'];
    $row_out[] = $sikap_data[$sid] ?? 0;
    $row_out[] = $ekskul_data[$sid] ?? 0;
    fputcsv($output, $row_out);
}

fclose($output);
exit;
?>