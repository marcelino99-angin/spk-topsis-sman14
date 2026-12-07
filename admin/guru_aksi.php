<?php
require_once __DIR__ . '/../config/session.php';
cek_role('is_admin');

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

// ===== HAPUS =====
if ($aksi === 'hapus') {
    $id = (int)$_GET['id'];
    $cek_wali  = $conn->query("SELECT COUNT(*) c FROM kelas WHERE id_guru=$id")->fetch_assoc()['c'];
    $cek_mapel = $conn->query("SELECT COUNT(*) c FROM mata_pelajaran WHERE id_guru=$id")->fetch_assoc()['c'];
    if ($cek_wali > 0 || $cek_mapel > 0) {
        header('Location: guru.php?err=' . urlencode('Guru tidak bisa dihapus karena masih menjadi wali kelas atau pengampu mapel.'));
        exit;
    }
    $stmt = $conn->prepare("DELETE FROM guru WHERE id_guru = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header('Location: guru.php?msg=hapus');
    exit;
}

// ===== SIMPAN =====
if ($aksi === 'tambah' || $aksi === 'edit') {
    $id       = (int)($_POST['id'] ?? 0);
    $nama     = trim($_POST['nama'] ?? '');
    $nip      = trim($_POST['nip'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $is_mapel      = isset($_POST['is_mapel'])      ? 'ya' : 'tidak';
    $is_wali_kelas = isset($_POST['is_wali_kelas']) ? 'ya' : 'tidak';
    $is_ekskul     = isset($_POST['is_ekskul'])     ? 'ya' : 'tidak';
    $is_admin      = isset($_POST['is_admin'])      ? 'ya' : 'tidak';
    $is_kepsek     = isset($_POST['is_kepsek'])     ? 'ya' : 'tidak';

    if ($nama === '' || $username === '') {
        header('Location: guru_form.php?err=' . urlencode('Nama dan username wajib diisi.'));
        exit;
    }

    // === VALIDASI: hanya 1 kepsek ===
    if ($is_kepsek === 'ya') {
        $sql = $aksi === 'edit'
            ? "SELECT COUNT(*) c FROM guru WHERE is_kepsek='ya' AND id_guru != $id"
            : "SELECT COUNT(*) c FROM guru WHERE is_kepsek='ya'";
        $c = $conn->query($sql)->fetch_assoc()['c'];
        if ($c > 0) {
            $back = $aksi === 'edit' ? "guru_form.php?id=$id" : "guru_form.php";
            header('Location: ' . $back . '?err=' . urlencode('Sistem hanya boleh punya 1 Kepala Sekolah. Nonaktifkan kepsek yang lama dulu.'));
            exit;
        }
    }

    // === VALIDASI: hanya 1 admin ===
    if ($is_admin === 'ya') {
        $sql = $aksi === 'edit'
            ? "SELECT COUNT(*) c FROM guru WHERE is_admin='ya' AND id_guru != $id"
            : "SELECT COUNT(*) c FROM guru WHERE is_admin='ya'";
        $c = $conn->query($sql)->fetch_assoc()['c'];
        if ($c > 0) {
            $back = $aksi === 'edit' ? "guru_form.php?id=$id" : "guru_form.php";
            header('Location: ' . $back . '?err=' . urlencode('Sistem hanya boleh punya 1 Admin/Kesiswaan. Nonaktifkan admin lama dulu.'));
            exit;
        }
    }

    // === VALIDASI: 1 guru hanya 1 kelas wali (di cek saat assign kelas) ===
    // (validasi ini di kelas_aksi.php, tapi kita cek juga di sini jaga-jaga)
    if ($is_wali_kelas === 'ya' && $aksi === 'edit') {
        // Berapa kelas yang diwalikan guru ini?
        $c = $conn->query("SELECT COUNT(*) c FROM kelas WHERE id_guru=$id")->fetch_assoc()['c'];
        if ($c > 1) {
            header('Location: guru_form.php?id=' . $id . '&err=' . urlencode('Guru ini menjadi wali di ' . $c . ' kelas. Hapus dulu dari kelas lain.'));
            exit;
        }
    }

    // Cek username duplikat
    if ($aksi === 'tambah') {
        if ($password === '') {
            header('Location: guru_form.php?err=' . urlencode('Password wajib diisi untuk guru baru.'));
            exit;
        }
        $password = password_hash($password, PASSWORD_DEFAULT);
        $cek = $conn->prepare("SELECT id_guru FROM guru WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            header('Location: guru_form.php?err=' . urlencode('Username sudah dipakai.'));
            exit;
        }
        $cek->close();

        $stmt = $conn->prepare("INSERT INTO guru
            (nama, nip, is_mapel, is_wali_kelas, is_ekskul, is_admin, is_kepsek, username, password)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssss",
            $nama, $nip, $is_mapel, $is_wali_kelas, $is_ekskul, $is_admin, $is_kepsek,
            $username, $password);
        $stmt->execute();
        $stmt->close();
        header('Location: guru.php?msg=tambah');
        exit;
    }

    if ($aksi === 'edit') {
        $cek = $conn->prepare("SELECT id_guru FROM guru WHERE username = ? AND id_guru != ?");
        $cek->bind_param("si", $username, $id);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            header('Location: guru_form.php?id=' . $id . '&err=' . urlencode('Username sudah dipakai.'));
            exit;
        }
        $cek->close();

        if ($password !== '') {
            $password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE guru SET
                nama=?, nip=?, is_mapel=?, is_wali_kelas=?, is_ekskul=?, is_admin=?, is_kepsek=?,
                username=?, password=? WHERE id_guru=?");
            $stmt->bind_param("sssssssssi",
                $nama, $nip, $is_mapel, $is_wali_kelas, $is_ekskul, $is_admin, $is_kepsek,
                $username, $password, $id);
        } else {
            $stmt = $conn->prepare("UPDATE guru SET
                nama=?, nip=?, is_mapel=?, is_wali_kelas=?, is_ekskul=?, is_admin=?, is_kepsek=?,
                username=? WHERE id_guru=?");
            $stmt->bind_param("ssssssssi",
                $nama, $nip, $is_mapel, $is_wali_kelas, $is_ekskul, $is_admin, $is_kepsek,
                $username, $id);
        }
        $stmt->execute();
        $stmt->close();
        header('Location: guru.php?msg=edit');
        exit;
    }
}

header('Location: guru.php');
exit;
?>