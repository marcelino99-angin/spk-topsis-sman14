<?php
require_once __DIR__ . '/../config/session.php';
cek_role('is_admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

if ($aksi === 'hapus') {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM mata_pelajaran WHERE id_mapel = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: mapel.php?msg=hapus');
    exit;
}

if ($aksi === 'tambah' || $aksi === 'edit') {
    $nama_mapel = trim($_POST['nama_mapel'] ?? '');
    $id_guru    = (int)$_POST['id_guru'];

    if ($nama_mapel === '' || !$id_guru) {
        header('Location: mapel_form.php?err=' . urlencode('Semua field wajib diisi.'));
        exit;
    }

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO mata_pelajaran (nama_mapel, id_guru) VALUES (?, ?)");
        $stmt->bind_param("si", $nama_mapel, $id_guru);
        $stmt->execute();
        $stmt->close();
    } else {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("UPDATE mata_pelajaran SET nama_mapel=?, id_guru=? WHERE id_mapel=?");
        $stmt->bind_param("sii", $nama_mapel, $id_guru, $id);
        $stmt->execute();
        $stmt->close();
    }

    // AUTO-SET is_mapel='ya'
    $conn->query("UPDATE guru SET is_mapel='ya' WHERE id_guru=$id_guru");

    header('Location: mapel.php?msg=' . $aksi);
    exit;
}

header('Location: mapel.php');
exit;
?>