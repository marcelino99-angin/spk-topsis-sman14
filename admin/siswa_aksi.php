<?php
require_once __DIR__ . '/../config/session.php';
cek_role('is_admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

if ($aksi === 'hapus') {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM siswa WHERE id_siswa = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: siswa.php?msg=hapus');
    exit;
}

if ($aksi === 'tambah' || $aksi === 'edit') {
    $nis           = trim($_POST['nis'] ?? '');
    $nama          = trim($_POST['nama'] ?? '');
    $jenis_kelamin = $_POST['jenis_kelamin'] ?? 'L';
    $id_kelas      = (int)$_POST['id_kelas'];

    if ($nis === '' || $nama === '' || !$id_kelas) {
        header('Location: siswa_form.php?err=' . urlencode('Semua field wajib diisi.'));
        exit;
    }

    if ($aksi === 'tambah') {
        $cek = $conn->prepare("SELECT id_siswa FROM siswa WHERE nis = ?");
        $cek->bind_param("s", $nis);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            header('Location: siswa_form.php?err=' . urlencode('NIS sudah terdaftar.'));
            exit;
        }
        $cek->close();

        $stmt = $conn->prepare("INSERT INTO siswa (nis, nama, jenis_kelamin, id_kelas) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $nis, $nama, $jenis_kelamin, $id_kelas);
        $stmt->execute();
        $stmt->close();
    } else {
        $id = (int)$_POST['id'];
        $cek = $conn->prepare("SELECT id_siswa FROM siswa WHERE nis = ? AND id_siswa != ?");
        $cek->bind_param("si", $nis, $id);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            header('Location: siswa_form.php?id=' . $id . '&err=' . urlencode('NIS sudah dipakai siswa lain.'));
            exit;
        }
        $cek->close();

        $stmt = $conn->prepare("UPDATE siswa SET nis=?, nama=?, jenis_kelamin=?, id_kelas=? WHERE id_siswa=?");
        $stmt->bind_param("sssii", $nis, $nama, $jenis_kelamin, $id_kelas, $id);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: siswa.php?msg=' . $aksi);
    exit;
}

header('Location: siswa.php');
exit;
?>