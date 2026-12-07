<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);
header('Content-Type: application/json');

if (!$user) {
    echo json_encode(['error' => 'Akses ditolak.']);
    exit;
}

$tanggal    = $_GET['tanggal'] ?? date('Y-m-d');
$id_kelas   = (int)($_GET['id_kelas'] ?? 0);
$id_periode = (int)($_GET['id_periode'] ?? 0);

$stmt = $conn->prepare("
    SELECT s.id_siswa, s.nis, s.nama,
           (SELECT status FROM presensi
            WHERE id_siswa=s.id_siswa AND id_periode=? AND tanggal=?
            LIMIT 1) AS status
    FROM siswa s
    WHERE s.id_kelas = ?
    ORDER BY s.nama
");
$stmt->bind_param("isi", $id_periode, $tanggal, $id_kelas);
$stmt->execute();
$result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['siswa' => $result]);
?>