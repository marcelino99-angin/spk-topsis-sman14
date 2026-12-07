<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);

// Cek real: apakah user ini benar-benar wali kelas?
$stmt = $conn->prepare("SELECT COUNT(*) c FROM kelas WHERE id_guru = ?");
$stmt->bind_param("i", $user['id_guru']);
$stmt->execute();
$is_real_wali = $stmt->get_result()->fetch_assoc()['c'] > 0;
$stmt->close();

if (!$is_real_wali) die('Akses ditolak. Anda bukan wali kelas.');

$aksi        = $_POST['aksi'] ?? '';
$id_periode  = (int)($_POST['id_periode'] ?? 0);
$nilai_arr   = $_POST['nilai'] ?? [];
$predikat_arr = $_POST['predikat'] ?? [];

if ($aksi !== 'simpan_bulk' || !$id_periode) {
    header('Location: sikap.php?err=' . urlencode('Data tidak lengkap.'));
    exit;
}

$cek_aktif = $conn->query("SELECT id_periode FROM periode WHERE id_periode=$id_periode AND status='aktif'")->num_rows;
if (!$cek_aktif) {
    header('Location: sikap.php?err=' . urlencode('Periode tidak aktif.'));
    exit;
}

foreach ($nilai_arr as $id_siswa => $nilai) {
    $id_siswa = (int)$id_siswa;
    $nilai    = trim($nilai);
    $predikat = $predikat_arr[$id_siswa] ?? '';

    if ($nilai === '') {
        $stmt = $conn->prepare("DELETE FROM sikap WHERE id_siswa=? AND id_periode=?");
        $stmt->bind_param("ii", $id_siswa, $id_periode);
        $stmt->execute();
        $stmt->close();
        continue;
    }

    $nilai = (float)$nilai;
    if ($nilai < 0) $nilai = 0;
    if ($nilai > 100) $nilai = 100;

    if ($predikat === '') {
        if ($nilai >= 90) $predikat = 'SB';
        elseif ($nilai >= 80) $predikat = 'B';
        elseif ($nilai >= 70) $predikat = 'C';
        else $predikat = 'K';
    }

    $stmt = $conn->prepare("SELECT id_sikap FROM sikap WHERE id_siswa=? AND id_periode=?");
    $stmt->bind_param("ii", $id_siswa, $id_periode);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $stmt = $conn->prepare("UPDATE sikap SET nilai_sikap=?, predikat=? WHERE id_sikap=?");
        $stmt->bind_param("dsi", $nilai, $predikat, $existing['id_sikap']);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO sikap (id_siswa, id_periode, nilai_sikap, predikat) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iids", $id_siswa, $id_periode, $nilai, $predikat);
        $stmt->execute();
        $stmt->close();
    }
}

header('Location: sikap.php?msg=sukses');
exit;
?>