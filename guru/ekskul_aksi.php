<?php
require_once __DIR__ . '/../config/session.php';
cek_login();
$user = get_user_login($conn);

if ($user['is_ekskul'] !== 'ya') die('Akses ditolak. Anda bukan pembina ekskul.');

$aksi         = $_POST['aksi'] ?? '';
$id_periode   = (int)($_POST['id_periode'] ?? 0);
$nama_ekskul  = $_POST['nama_ekskul'] ?? '';
$id_guru      = (int)($_POST['id_guru'] ?? 0);
$nilai_arr    = $_POST['nilai'] ?? [];
$predikat_arr = $_POST['predikat'] ?? [];

if ($aksi !== 'simpan_bulk' || !$id_periode || $nama_ekskul === '') {
    header('Location: ekskul.php?err=' . urlencode('Data tidak lengkap.'));
    exit;
}

$cek_aktif = $conn->query("SELECT id_periode FROM periode WHERE id_periode=$id_periode AND status='aktif'")->num_rows;
if (!$cek_aktif) {
    header('Location: ekskul.php?err=' . urlencode('Periode tidak aktif.'));
    exit;
}

foreach ($nilai_arr as $id_siswa => $nilai) {
    $id_siswa = (int)$id_siswa;
    $nilai    = trim($nilai);
    $predikat = $predikat_arr[$id_siswa] ?? '';

    if ($nilai === '') {
        $stmt = $conn->prepare("DELETE FROM ekstrakurikuler WHERE id_siswa=? AND id_periode=? AND nama_ekskul=?");
        $stmt->bind_param("iis", $id_siswa, $id_periode, $nama_ekskul);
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

    $stmt = $conn->prepare("SELECT id_ekskul FROM ekstrakurikuler WHERE id_siswa=? AND id_periode=? AND nama_ekskul=?");
    $stmt->bind_param("iis", $id_siswa, $id_periode, $nama_ekskul);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $stmt = $conn->prepare("UPDATE ekstrakurikuler SET nilai_ekskul=?, predikat=?, id_guru=? WHERE id_ekskul=?");
        $stmt->bind_param("dsii", $nilai, $predikat, $id_guru, $existing['id_ekskul']);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO ekstrakurikuler (id_siswa, id_periode, id_guru, nama_ekskul, nilai_ekskul, predikat) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiisds", $id_siswa, $id_periode, $id_guru, $nama_ekskul, $nilai, $predikat);
        $stmt->execute();
        $stmt->close();
    }
}

header('Location: ekskul.php?msg=sukses');
exit;
?>