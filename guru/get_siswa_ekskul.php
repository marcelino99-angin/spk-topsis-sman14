<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);
header('Content-Type: application/json');

if (!$user || $user['is_ekskul'] !== 'ya') {
    echo json_encode(['error' => 'Akses ditolak. Anda bukan pembina ekskul.']);
    exit;
}

$id_kelas    = (int)($_GET['id_kelas'] ?? 0);
$nama_ekskul = $_GET['nama_ekskul'] ?? '';
$id_periode  = (int)($_GET['id_periode'] ?? 0);

$nama_kelas = $conn->query("SELECT nama_kelas FROM kelas WHERE id_kelas=$id_kelas")->fetch_assoc()['nama_kelas'] ?? '-';

$stmt = $conn->prepare("
    SELECT s.id_siswa, s.nis, s.nama,
           (SELECT nilai_ekskul FROM ekstrakurikuler
            WHERE id_siswa=s.id_siswa AND id_periode=? AND nama_ekskul=? LIMIT 1) AS nilai_existing,
           (SELECT predikat FROM ekstrakurikuler
            WHERE id_siswa=s.id_siswa AND id_periode=? AND nama_ekskul=? LIMIT 1) AS predikat_existing
    FROM siswa s
    WHERE s.id_kelas = ?
    ORDER BY s.nama
");
$stmt->bind_param("isisi", $id_periode, $nama_ekskul, $id_periode, $nama_ekskul, $id_kelas);
$stmt->execute();
$result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['siswa' => $result, 'nama_kelas' => $nama_kelas]);
?>