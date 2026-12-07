<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);
header('Content-Type: application/json');

if (!$user || $user['is_mapel'] !== 'ya') {
    echo json_encode(['error' => 'Akses ditolak. Anda bukan guru mapel.']);
    exit;
}

$id_mapel    = (int)($_GET['id_mapel'] ?? 0);
$id_kelas    = (int)($_GET['id_kelas'] ?? 0);
$jenis_nilai = $_GET['jenis_nilai'] ?? '';
$id_periode  = (int)($_GET['id_periode'] ?? 0);

// Validasi: guru mengampu mapel-kelas-periode ini?
$cek = $conn->prepare("
    SELECT m.id_mapel FROM mata_pelajaran m
    JOIN mapel_kelas mk ON mk.id_mapel = m.id_mapel
    WHERE m.id_mapel = ? AND m.id_guru = ? AND mk.id_kelas = ? AND mk.id_periode = ?
");
$cek->bind_param("iiii", $id_mapel, $user['id_guru'], $id_kelas, $id_periode);
$cek->execute();
$valid = $cek->get_result()->num_rows > 0;
$cek->close();

if (!$valid) {
    echo json_encode(['error' => 'Anda tidak di-assign mengajar mapel ini di kelas tersebut pada periode ini.']);
    exit;
}

$label_jenis = ['PR'=>'PR / Tugas','UH'=>'Ulangan Harian','PTS'=>'PTS','PAS'=>'PAS/PAT'][$jenis_nilai] ?? $jenis_nilai;

$nama_mapel = $conn->query("SELECT nama_mapel FROM mata_pelajaran WHERE id_mapel=$id_mapel")->fetch_assoc()['nama_mapel'] ?? '-';
$nama_kelas = $conn->query("SELECT nama_kelas FROM kelas WHERE id_kelas=$id_kelas")->fetch_assoc()['nama_kelas'] ?? '-';

$stmt = $conn->prepare("
    SELECT s.id_siswa, s.nis, s.nama,
           (SELECT nilai FROM nilai_akademik
            WHERE id_siswa=s.id_siswa AND id_mapel=? AND jenis_nilai=? AND id_periode=?
            LIMIT 1) AS nilai_existing
    FROM siswa s
    WHERE s.id_kelas = ?
    ORDER BY s.nama
");
$stmt->bind_param("isii", $id_mapel, $jenis_nilai, $id_periode, $id_kelas);
$stmt->execute();
$result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode([
  'siswa'       => $result,
  'nama_mapel'  => $nama_mapel,
  'nama_kelas'  => $nama_kelas,
  'label_jenis' => $label_jenis,
]);
?>