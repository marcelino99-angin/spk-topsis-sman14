<?php
require_once __DIR__ . '/../config/session.php';
cek_role('is_admin');

$id_periode = (int)($_POST['id_periode'] ?? 0);
$assign     = $_POST['assign'] ?? []; // format: [id_mapel][id_kelas] = 1

if (!$id_periode) {
    header('Location: mapel_kelas.php?err=' . urlencode('Periode tidak valid.'));
    exit;
}

// Bersihkan assignment lama untuk periode ini
$stmt = $conn->prepare("DELETE FROM mapel_kelas WHERE id_periode = ?");
$stmt->bind_param("i", $id_periode);
$stmt->execute();
$stmt->close();

// Insert baru
if (!empty($assign)) {
    $stmt = $conn->prepare("INSERT INTO mapel_kelas (id_mapel, id_kelas, id_periode) VALUES (?, ?, ?)");
    foreach ($assign as $id_mapel => $kelas_arr) {
        foreach ($kelas_arr as $id_kelas => $val) {
            if ($val != 1) continue;
            $id_mapel = (int)$id_mapel;
            $id_kelas = (int)$id_kelas;
            $stmt->bind_param("iii", $id_mapel, $id_kelas, $id_periode);
            $stmt->execute();
        }
    }
    $stmt->close();
}

header('Location: mapel_kelas.php?id_periode=' . $id_periode . '&msg=sukses');
exit;
?>