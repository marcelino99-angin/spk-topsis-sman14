<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);
if (!$user || ($user['is_admin'] !== 'ya' && $user['is_kepsek'] !== 'ya')) {
    die('Akses ditolak.');
}

require_once __DIR__ . '/../includes/topsis.php';

$fpdf_path = __DIR__ . '/../assets/fpdf186/fpdf.php';
if (!file_exists($fpdf_path)) die('FPDF belum diinstall.');
require_once $fpdf_path;

$id_periode = (int)($_GET['id_periode'] ?? 0);
$kelas = $_GET['kelas'] ?? 'semua';
if (!$id_periode) die('Pilih periode.');

$periode = $conn->query("SELECT * FROM periode WHERE id_periode=$id_periode")->fetch_assoc();
if (!$periode) die('Periode tidak ditemukan.');

// ===== AUTO-COMPUTE =====
$kriteria = $conn->query("SELECT * FROM kriteria ORDER BY kode")->fetch_all(MYSQLI_ASSOC);
$fk = ($kelas === 'semua') ? null : $kelas;

$data = get_matriks_keputusan($conn, [$id_periode], $fk, null);
if (empty($data['matriks'])) die('Tidak ada data nilai.');

$res = hitung_topsis($data, $kriteria);
$hasil = $res['hasil'];
$matriks = $data['matriks'];
$sikap_data = $data['sikap'] ?? [];
$ekskul_data = $data['ekskul'] ?? [];

// Map siswa (nama_kelas sudah ada di sini)
$map_siswa = [];
foreach ($data['siswa'] as $s) {
    $map_siswa[$s['id_siswa']] = [
        'nis'        => $s['nis'],
        'nama'       => $s['nama'],
        'nama_kelas' => $s['nama_kelas'] ?? '-',
    ];
}

// Ambil DATA MENTAH (raw PR1-PR10, UH1-UH3, PTS, PAS)
$id_kelas_filter = '';
if ($fk) {
    $idk = $conn->query("SELECT id_kelas FROM kelas WHERE nama_kelas='" . $conn->real_escape_string($fk) . "'")->fetch_assoc();
    if ($idk) $id_kelas_filter = " AND s.id_kelas = " . (int)$idk['id_kelas'];
}

$sql_raw = "SELECT s.id_siswa, n.jenis_nilai, n.nilai
            FROM siswa s
            JOIN nilai_akademik n ON s.id_siswa = n.id_siswa
            WHERE n.id_periode = ? $id_kelas_filter
            ORDER BY s.id_siswa, n.jenis_nilai, n.id_nilai";
$stmt = $conn->prepare($sql_raw);
$stmt->bind_param("i", $id_periode);
$stmt->execute();
$r = $stmt->get_result();

$raw = []; // [id_siswa][PR] = [90, 95, 99, ...]
while ($row = $r->fetch_assoc()) {
    $raw[$row['id_siswa']][$row['jenis_nilai']][] = (float)$row['nilai'];
}
$stmt->close();

// Ambil data presensi mentah (H/S/I/A per siswa)
$sql_pres = "SELECT s.id_siswa,
    SUM(CASE WHEN p.status='hadir' THEN 1 ELSE 0 END) AS hadir,
    SUM(CASE WHEN p.status='sakit' THEN 1 ELSE 0 END) AS sakit,
    SUM(CASE WHEN p.status='izin'  THEN 1 ELSE 0 END) AS izin,
    SUM(CASE WHEN p.status='alpa'  THEN 1 ELSE 0 END) AS alpa,
    COUNT(p.id_presensi) AS total
    FROM siswa s
    LEFT JOIN presensi p ON s.id_siswa = p.id_siswa AND p.id_periode = ?
    WHERE 1=1 $id_kelas_filter
    GROUP BY s.id_siswa";
$stmt2 = $conn->prepare($sql_pres);
$stmt2->bind_param("i", $id_periode);
$stmt2->execute();
$r2 = $stmt2->get_result();
$presensi = [];
while ($row = $r2->fetch_assoc()) {
    $presensi[$row['id_siswa']] = $row;
}
$stmt2->close();

// =====================================================
// BUILD PDF
// =====================================================
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 15);

// === KOP ===
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,7,'LAPORAN HASIL PERANKINGAN SISWA BERPRESTASI',0,1,'C');
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,6,'SMA NEGERI 14 MEDAN',0,1,'C');
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,5,'Metode TOPSIS (Technique for Order Preference by Similarity to Ideal Solution)',0,1,'C');
$pdf->Ln(1);

$pdf->SetLineWidth(0.5);
$pdf->Line(10,$pdf->GetY(),287,$pdf->GetY());
$pdf->Ln(3);

$pdf->SetFont('Arial','',10);
$pdf->Cell(40,6,'Periode',0,0); $pdf->Cell(5,6,':',0,0);
$pdf->Cell(80,6,$periode['tahun_ajaran'].' — '.$periode['semester'],0,0);
$pdf->Cell(40,6,'Tanggal Cetak',0,0); $pdf->Cell(5,6,':',0,0);
$pdf->Cell(0,6,date('d F Y H:i'),0,1);
$pdf->Cell(40,6,'Kelas',0,0); $pdf->Cell(5,6,':',0,0);
$pdf->Cell(80,6,($kelas==='semua'?'Semua Kelas':$kelas),0,0);
$pdf->Cell(40,6,'Jumlah Siswa',0,0); $pdf->Cell(5,6,':',0,0);
$pdf->Cell(0,6,count($hasil).' siswa',0,1);
$pdf->Ln(3);

// === SECTION A: RANKING + C1-C5 ===
$pdf->SetFont('Arial','B',10);
$pdf->Cell(0,6,'A. HASIL PERANKINGAN & NILAI KRITERIA',0,1);
$pdf->Ln(1);

$w = [12, 20, 50, 18, 15, 15, 15, 15, 15, 15, 15, 18, 12];
$header1 = ['Rank','NIS','Nama Siswa','Kelas','C1 (PR)','C2 (Pres)','C3 (UH)','C4 (PTS)','C5 (PAS)','Sikap','Ekskul','Nilai Vi','Tie'];

$pdf->SetFont('Arial','B',8);
$pdf->SetFillColor(210,225,245);
foreach ($header1 as $i => $h) {
    $pdf->Cell($w[$i], 8, $h, 1, 0, 'C', true);
}
$pdf->Ln();

$pdf->SetFont('Arial','',8);
$rank_ke = 1;
foreach ($hasil as $h) {
    $sid = $h['id_siswa'];
    $s = $map_siswa[$sid] ?? ['nis'=>'-','nama'=>'-','nama_kelas'=>'-'];

    if ($rank_ke == 1) $pdf->SetFillColor(255, 245, 200);
    else $pdf->SetFillColor(255, 255, 255);

    $pdf->Cell($w[0], 6, $rank_ke++, 1, 0, 'C', true);
    $pdf->Cell($w[1], 6, $s['nis'], 1, 0, 'C', true);
    $pdf->Cell($w[2], 6, substr($s['nama'], 0, 28), 1, 0, 'L', true);
    $pdf->Cell($w[3], 6, $s['nama_kelas'], 1, 0, 'C', true);
    $pdf->Cell($w[4], 6, number_format($matriks[$sid]['C1'], 2), 1, 0, 'C', true);
    $pdf->Cell($w[5], 6, number_format($matriks[$sid]['C2'], 2).'%', 1, 0, 'C', true);
    $pdf->Cell($w[6], 6, number_format($matriks[$sid]['C3'], 2), 1, 0, 'C', true);
    $pdf->Cell($w[7], 6, number_format($matriks[$sid]['C4'], 2), 1, 0, 'C', true);
    $pdf->Cell($w[8], 6, number_format($matriks[$sid]['C5'], 2), 1, 0, 'C', true);
    $pdf->Cell($w[9], 6, number_format($sikap_data[$sid] ?? 0, 0), 1, 0, 'C', true);
    $pdf->Cell($w[10], 6, number_format($ekskul_data[$sid] ?? 0, 0), 1, 0, 'C', true);
    $pdf->Cell($w[11], 6, number_format($h['vi'], 4), 1, 0, 'R', true);
    $pdf->Cell($w[12], 6, $h['status_tie']==='ya'?'Ya':'-', 1, 1, 'C', true);
}

// === SECTION B: DATA MENTAH (halaman baru) ===
$pdf->AddPage();
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,7,'B. DATA MENTAH NILAI SISWA',0,1,'C');
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,6,'SMA NEGERI 14 MEDAN',0,1,'C');
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,5,'Periode: '.$periode['tahun_ajaran'].' — '.$periode['semester'],0,1,'C');
$pdf->Ln(2);

$pdf->SetLineWidth(0.5);
$pdf->Line(10,$pdf->GetY(),287,$pdf->GetY());
$pdf->Ln(3);

$pdf->SetFont('Arial','B',9);
$pdf->Cell(0,6,'Rincian Nilai PR, UH, PTS, PAS per Siswa',0,1);
$pdf->Ln(1);

// Kolom: NIS(20), Nama(45), PR list(70), UH(35), PTS(15), PAS(15), Hadir(28), Sikap(15), Ekskul(15)
$w2 = [18, 40, 75, 32, 15, 15, 30, 15, 15];
$h2 = ['NIS', 'Nama Siswa', 'Nilai PR (10 tugas)', 'Nilai UH (3x)', 'PTS', 'PAS', 'Hadir (H/S/I/A)', 'Sikap', 'Ekskul'];

$pdf->SetFont('Arial','B',8);
$pdf->SetFillColor(210,225,245);
foreach ($h2 as $i => $h) {
    $pdf->Cell($w2[$i], 8, $h, 1, 0, 'C', true);
}
$pdf->Ln();

$pdf->SetFont('Arial','',7);
foreach ($hasil as $h) {
    $sid = $h['id_siswa'];
    $s = $map_siswa[$sid] ?? ['nis'=>'-','nama'=>'-'];
    $pr_list = $raw[$sid]['PR'] ?? [];
    $uh_list = $raw[$sid]['UH'] ?? [];
    $pts_val = isset($raw[$sid]['PTS'][0]) ? $raw[$sid]['PTS'][0] : '-';
    $pas_val = isset($raw[$sid]['PAS'][0]) ? $raw[$sid]['PAS'][0] : '-';

    $pr_str = implode(', ', array_map(fn($v) => number_format($v, 0), $pr_list));
    if (strlen($pr_str) > 50) $pr_str = substr($pr_str, 0, 47) . '...';

    $uh_str = implode(', ', array_map(fn($v) => number_format($v, 0), $uh_list));

    $p = $presensi[$sid] ?? ['hadir'=>0,'sakit'=>0,'izin'=>0,'alpa'=>0,'total'=>0];
    $hdr_str = $p['hadir'].'/'.$p['sakit'].'/'.$p['izin'].'/'.$p['alpa'];

    $pdf->Cell($w2[0], 6, $s['nis'], 1, 0, 'C');
    $pdf->Cell($w2[1], 6, substr($s['nama'], 0, 22), 1, 0, 'L');
    $pdf->Cell($w2[2], 6, $pr_str, 1, 0, 'L');
    $pdf->Cell($w2[3], 6, $uh_str, 1, 0, 'L');
    $pdf->Cell($w2[4], 6, $pts_val === '-' ? '-' : number_format($pts_val, 0), 1, 0, 'C');
    $pdf->Cell($w2[5], 6, $pas_val === '-' ? '-' : number_format($pas_val, 0), 1, 0, 'C');
    $pdf->Cell($w2[6], 6, $hdr_str.' ('.$p['total'].' hari)', 1, 0, 'C');
    $pdf->Cell($w2[7], 6, number_format($sikap_data[$sid] ?? 0, 0), 1, 0, 'C');
    $pdf->Cell($w2[8], 6, number_format($ekskul_data[$sid] ?? 0, 0), 1, 1, 'C');
}

// === FOOTER / TTD ===
$pdf->Ln(8);
$pdf->SetFont('Arial','',10);
$pdf->Cell(200,6,'',0,0);
$pdf->Cell(0,6,'Medan, '.date('d F Y'),0,1);
$pdf->Cell(200,6,'',0,0);
$pdf->Cell(0,6,'Kepala Sekolah',0,1);
$pdf->Ln(15);
$pdf->SetFont('Arial','B',10);
$pdf->Cell(200,6,'',0,0);
$pdf->Cell(0,6,'Drs. H. Ahmad, M.Pd',0,1);
$pdf->SetFont('Arial','',9);
$pdf->Cell(200,6,'',0,0);
$pdf->Cell(0,6,'NIP: 197001011990031001',0,1);

$pdf->Output('I', 'Laporan_TOPSIS_'.str_replace('/','-',$periode['tahun_ajaran']).'_'.$periode['semester'].'.pdf');
exit;
?>