<?php
require_once __DIR__ . '/../config/session.php';
cek_role('is_admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

// ===== HAPUS =====
if ($aksi === 'hapus') {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM periode WHERE id_periode = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: periode.php?msg=hapus');
    exit;
}

// ===== AKTIFKAN =====
if ($aksi === 'aktif') {
    $id = (int)$_GET['id'];
    // Nonaktifkan semua dulu
    $conn->query("UPDATE periode SET status='nonaktif' WHERE status='aktif'");
    // Aktifkan yang dipilih
    $conn->query("UPDATE periode SET status='aktif' WHERE id_periode=$id");
    header('Location: periode.php?msg=aktif');
    exit;
}

// ===== NONAKTIFKAN =====
if ($aksi === 'nonaktif') {
    $id = (int)$_GET['id'];
    $conn->query("UPDATE periode SET status='nonaktif' WHERE id_periode=$id");
    header('Location: periode.php?msg=nonaktif');
    exit;
}

// ===== UNLOCK =====
if ($aksi === 'unlock') {
    $id = (int)$_GET['id'];
    // Hapus hasil TOPSIS lama
    $conn->query("DELETE FROM hasil_topsis WHERE id_periode=$id");
    // Nonaktifkan semua dulu, lalu set periode ini jadi aktif
    $conn->query("UPDATE periode SET status='nonaktif' WHERE status='aktif'");
    $conn->query("UPDATE periode SET status='aktif' WHERE id_periode=$id");
    header('Location: periode.php?msg=unlock');
    exit;
}

// ===== SIMPAN =====
if ($aksi === 'tambah' || $aksi === 'edit') {
    $tahun_ajaran = trim($_POST['tahun_ajaran'] ?? '');
    $semester     = $_POST['semester'] ?? 'Ganjil';
    $status       = $_POST['status'] ?? 'nonaktif';

    if ($tahun_ajaran === '') {
        header('Location: periode_form.php?err=' . urlencode('Tahun ajaran wajib diisi.'));
        exit;
    }

    // Kalau diset aktif, nonaktifkan dulu yang lain
    if ($status === 'aktif') {
        $conn->query("UPDATE periode SET status='nonaktif' WHERE status='aktif'");
    }

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO periode (tahun_ajaran, semester, status) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $tahun_ajaran, $semester, $status);
        $stmt->execute();
        $stmt->close();
    } else {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("UPDATE periode SET tahun_ajaran=?, semester=?, status=? WHERE id_periode=?");
        $stmt->bind_param("sssi", $tahun_ajaran, $semester, $status, $id);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: periode.php?msg=' . $aksi);
    exit;
}

header('Location: periode.php');
exit;
?>