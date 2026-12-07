<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);

if ($user['is_mapel'] !== 'ya') die('Akses ditolak.');

$aksi        = $_POST['aksi'] ?? '';
$id_mapel    = (int)($_POST['id_mapel'] ?? 0);
$id_kelas    = (int)($_POST['id_kelas'] ?? 0);
$jenis_nilai = $_POST['jenis_nilai'] ?? '';
$id_periode  = (int)($_POST['id_periode'] ?? 0);
$nilai_arr   = $_POST['nilai'] ?? []; // [id_siswa => [nilai1, nilai2, ...]]
$id_guru     = $user['id_guru'];

if ($aksi !== 'simpan_bulk' || !$id_mapel || !$jenis_nilai || !$id_periode) {
    header('Location: nilai.php?err=' . urlencode('Data tidak lengkap.'));
    exit;
}

// Validasi assign
$cek = $conn->prepare("
    SELECT m.id_mapel FROM mata_pelajaran m
    JOIN mapel_kelas mk ON mk.id_mapel = m.id_mapel
    WHERE m.id_mapel=? AND m.id_guru=? AND mk.id_kelas=? AND mk.id_periode=?
");
$cek->bind_param("iiii", $id_mapel, $id_guru, $id_kelas, $id_periode);
$cek->execute();
if ($cek->get_result()->num_rows === 0) {
    $cek->close();
    header('Location: nilai.php?err=' . urlencode('Anda tidak di-assign mengajar mapel ini.'));
    exit;
}
$cek->close();

$cek_aktif = $conn->query("SELECT id_periode FROM periode WHERE id_periode=$id_periode AND status='aktif'")->num_rows;
if (!$cek_aktif) {
    header('Location: nilai.php?err=' . urlencode('Periode tidak aktif.'));
    exit;
}

// Simpan
foreach ($nilai_arr as $id_siswa => $nilais) {
    $id_siswa = (int)$id_siswa;

    // Hapus nilai lama untuk siswa ini
    $stmt = $conn->prepare("DELETE FROM nilai_akademik WHERE id_siswa=? AND id_mapel=? AND jenis_nilai=? AND id_periode=?");
    $stmt->bind_param("iisi", $id_siswa, $id_mapel, $jenis_nilai, $id_periode);
    $stmt->execute();
    $stmt->close();

    // Insert nilai baru (skip yang kosong)
    if (is_array($nilais)) {
        foreach ($nilais as $n) {
            $n = trim($n);
            if ($n === '') continue;
            $n = (float)$n;
            if ($n < 0) $n = 0;
            if ($n > 100) $n = 100;

            $stmt = $conn->prepare("INSERT INTO nilai_akademik (id_siswa, id_mapel, id_guru, id_periode, jenis_nilai, nilai) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiisd", $id_siswa, $id_mapel, $id_guru, $id_periode, $jenis_nilai, $n);
            $stmt->execute();
            $stmt->close();
        }
    }
}

header('Location: nilai.php?msg=sukses');
exit;
?>