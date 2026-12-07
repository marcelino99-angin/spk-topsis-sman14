<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);

$stmt = $conn->prepare("SELECT COUNT(*) c FROM kelas WHERE id_guru = ?");
$stmt->bind_param("i", $user['id_guru']);
$stmt->execute();
$is_real_wali = $stmt->get_result()->fetch_assoc()['c'] > 0;
$stmt->close();

if (!$is_real_wali) die('Akses ditolak. Anda bukan wali kelas.');

$aksi       = $_POST['aksi'] ?? '';
$id_kelas   = (int)($_POST['id_kelas'] ?? 0);
$id_periode = (int)($_POST['id_periode'] ?? 0);
$tanggal    = $_POST['tanggal'] ?? '';
$status_arr = $_POST['status'] ?? [];

if ($aksi !== 'simpan_bulk' || !$tanggal || !$id_periode) {
    header('Location: presensi.php?err=' . urlencode('Data tidak lengkap.'));
    exit;
}

$cek_aktif = $conn->query("SELECT id_periode FROM periode WHERE id_periode=$id_periode AND status='aktif'")->num_rows;
if (!$cek_aktif) {
    header('Location: presensi.php?err=' . urlencode('Periode tidak aktif.'));
    exit;
}

$valid = ['hadir','sakit','izin','alpa'];
foreach ($status_arr as $id_siswa => $status) {
    $id_siswa = (int)$id_siswa;
    if (!in_array($status, $valid)) continue;

    $stmt = $conn->prepare("SELECT id_presensi FROM presensi WHERE id_siswa=? AND id_periode=? AND tanggal=?");
    $stmt->bind_param("iis", $id_siswa, $id_periode, $tanggal);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $stmt = $conn->prepare("UPDATE presensi SET status=? WHERE id_presensi=?");
        $stmt->bind_param("si", $status, $existing['id_presensi']);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO presensi (id_siswa, id_periode, tanggal, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $id_siswa, $id_periode, $tanggal, $status);
        $stmt->execute();
        $stmt->close();
    }
}

header('Location: presensi.php?msg=sukses');
exit;
?>