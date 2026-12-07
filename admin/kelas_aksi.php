<?php
require_once __DIR__ . '/../config/session.php';
cek_role('is_admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

if ($aksi === 'hapus') {
    $id = (int)$_GET['id'];
    $cek = $conn->query("SELECT COUNT(*) c FROM siswa WHERE id_kelas=$id")->fetch_assoc()['c'];
    if ($cek > 0) {
        header('Location: kelas.php?err=' . urlencode('Kelas masih memiliki siswa, tidak bisa dihapus.'));
        exit;
    }
    $stmt = $conn->prepare("DELETE FROM kelas WHERE id_kelas = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: kelas.php?msg=hapus');
    exit;
}

if ($aksi === 'tambah' || $aksi === 'edit') {
    $nama_kelas = trim($_POST['nama_kelas'] ?? '');
    $tingkat    = $_POST['tingkat'] ?? 'X';
    $id_guru    = $_POST['id_guru'] !== '' ? (int)$_POST['id_guru'] : null;

    if ($nama_kelas === '') {
        header('Location: kelas_form.php?err=' . urlencode('Nama kelas wajib diisi.'));
        exit;
    }

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO kelas (nama_kelas, tingkat, id_guru) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $nama_kelas, $tingkat, $id_guru);
        $stmt->execute();
        $stmt->close();
    } else {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("UPDATE kelas SET nama_kelas=?, tingkat=?, id_guru=? WHERE id_kelas=?");
        $stmt->bind_param("ssii", $nama_kelas, $tingkat, $id_guru, $id);
        $stmt->execute();
        $stmt->close();
    }

    // AUTO-SET is_wali_kelas='ya' pada guru yang dipilih
    if ($id_guru) {
        $conn->query("UPDATE guru SET is_wali_kelas='ya' WHERE id_guru=$id_guru");
    }

    header('Location: kelas.php?msg=' . ($aksi === 'tambah' ? 'tambah' : 'edit'));
    exit;
}

header('Location: kelas.php');
exit;
?>