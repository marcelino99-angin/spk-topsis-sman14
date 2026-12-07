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
    $id         = (int)($_POST['id'] ?? 0);
    $nama_kelas = trim($_POST['nama_kelas'] ?? '');
    $tingkat    = $_POST['tingkat'] ?? 'X';
    $id_guru    = $_POST['id_guru'] !== '' ? (int)$_POST['id_guru'] : null;

    if ($nama_kelas === '') {
        $back = $aksi === 'edit' ? "kelas_form.php?id=$id" : "kelas_form.php";
        header('Location: ' . $back . '?err=' . urlencode('Nama kelas wajib diisi.'));
        exit;
    }

    // Validasi: 1 guru hanya boleh wali 1 kelas
    if ($id_guru) {
        $sql = $aksi === 'edit'
            ? "SELECT COUNT(*) c FROM kelas WHERE id_guru=$id_guru AND id_kelas != $id"
            : "SELECT COUNT(*) c FROM kelas WHERE id_guru=$id_guru";
        $sudah_wali = $conn->query($sql)->fetch_assoc()['c'];

        if ($sudah_wali > 0) {
            $back = $aksi === 'edit' ? "kelas_form.php?id=$id" : "kelas_form.php";
            $nama_guru = $conn->query("SELECT nama FROM guru WHERE id_guru=$id_guru")->fetch_assoc()['nama'];
            header('Location: ' . $back . '?err=' . urlencode('Guru ' . $nama_guru . ' sudah menjadi wali kelas lain.'));
            exit;
        }
    }

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO kelas (nama_kelas, tingkat, id_guru) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $nama_kelas, $tingkat, $id_guru);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("UPDATE kelas SET nama_kelas=?, tingkat=?, id_guru=? WHERE id_kelas=?");
        $stmt->bind_param("ssii", $nama_kelas, $tingkat, $id_guru, $id);
        $stmt->execute();
        $stmt->close();
    }

    // Auto-set is_wali_kelas='ya' pada guru yang dipilih
    if ($id_guru) {
        $conn->query("UPDATE guru SET is_wali_kelas='ya' WHERE id_guru=$id_guru");
    }

    header('Location: kelas.php?msg=' . $aksi);
    exit;
}

header('Location: kelas.php');
exit;
?>