<?php
require_once __DIR__ . '/../config/session.php';
set_time_limit(0);

$log = [];
$done = false;

if (isset($_POST['seed'])) {

    // ===== 1. RESET =====
    $conn->query("SET FOREIGN_KEY_CHECKS=0");
    $tables = ['hasil_topsis','nilai_akademik','presensi','sikap','ekstrakurikuler','mapel_kelas','mata_pelajaran','siswa','kelas','guru','kriteria','periode'];
    foreach ($tables as $t) {
        $conn->query("TRUNCATE TABLE $t");
    }
    $conn->query("SET FOREIGN_KEY_CHECKS=1");
    $log[] = "✓ Reset semua tabel";

    // ===== 2. GURU =====
    $conn->query("INSERT INTO guru (nama, nip, is_mapel, is_wali_kelas, is_ekskul, is_admin, is_kepsek, username, password) VALUES
        ('Drs. H. Ahmad, M.Pd', '197001011990031001', 'tidak','tidak','tidak','tidak','ya', 'kepsek', 'kepsek123'),
        ('Melky Gunawan Harefa, S.Pd', '198502142010011013', 'ya','tidak','tidak','ya','tidak', 'melky', 'admin123'),
        ('Maulidha Hasanah Habeahan, S.Pd', '198511152009032007', 'ya','ya','ya','tidak','tidak', 'maulidha', 'guru123'),
        ('Victorinus Winner Sijabat, S.Pd', '197905132005021002', 'ya','ya','tidak','tidak','tidak', 'victorinus', 'guru123'),
        ('Dra. Raihana', '196709072006042002', 'ya','ya','tidak','tidak','tidak', 'raihana', 'guru123')");
    $log[] = "✓ Insert 5 guru";

    // ===== 3. PERIODE =====
    $conn->query("INSERT INTO periode (tahun_ajaran, semester, status) VALUES
        ('2025/2026', 'Ganjil', 'aktif'),
        ('2025/2026', 'Genap', 'nonaktif')");
    $log[] = "✓ Insert 2 periode";

    // ===== 4. KRITERIA =====
    $conn->query("INSERT INTO kriteria (kode, nama_kriteria, bobot, jenis) VALUES
        ('C1', 'PR/Tugas', 12.50, 'benefit'),
        ('C2', 'Presensi', 12.50, 'benefit'),
        ('C3', 'UH', 12.50, 'benefit'),
        ('C4', 'PTS', 12.50, 'benefit'),
        ('C5', 'PAS', 50.00, 'benefit')");
    $log[] = "✓ Insert 5 kriteria";

    // ===== 5. KELAS (wali kelas) =====
    $conn->query("INSERT INTO kelas (nama_kelas, tingkat, id_guru) VALUES
        ('XII-A', 'XII', 3),
        ('XII-B', 'XII', 4),
        ('XII-C', 'XII', 5)");
    $log[] = "✓ Insert 3 kelas";

    // ===== 6. MAPEL + ASSIGN KELAS =====
    $conn->query("INSERT INTO mata_pelajaran (nama_mapel, id_guru) VALUES ('Biologi', 3)");
    $conn->query("INSERT INTO mapel_kelas (id_mapel, id_kelas, id_periode) VALUES (1,1,1),(1,2,1),(1,3,1)");
    $log[] = "✓ Insert mapel Biologi + assign ke XII-A, XII-B, XII-C";

    // ===== 7. DATA SISWA + NILAI (dari Excel Sheet3) =====
    $siswa_data = [
        // [nis, nama, jk, id_kelas, [PR1..PR10], [UH1,UH2,UH3], PTS, PAS, Hadir, Sikap, Ekskul]
        [2025001,'Siswa 1','L',1,[90,95,99,100,88,87,88,95,95,75],[95,86,91],96,93,71,84,81],
        [2025002,'Siswa 2','L',1,[79,78,91,79,null,82,70,79,80,80],[83,76,74],79,73,88,85,77],
        [2025003,'Siswa 3','L',1,[65,68,68,72,75,null,71,63,67,70],[72,67,65],73,69,99,87,88],
        [2025004,'Siswa 4','L',1,[91,92,89,null,86,90,86,93,null,null],[81,91,88],81,80,84,89,72],
        [2025005,'Siswa 5','L',1,[81,92,98,78,95,86,88,89,89,93],[88,80,87],85,77,82,91,89],
        [2025006,'Siswa 6','L',1,[88,76,90,77,88,81,73,88,88,85],[85,85,72],84,82,85,86,80],
        [2025007,'Siswa 7','L',1,[70,74,null,null,66,87,null,83,80,84],[80,69,85],75,73,100,82,75],
        [2025008,'Siswa 8','L',1,[90,null,86,92,87,null,92,78,91,null],[84,94,85],92,85,100,92,95],
        [2025009,'Siswa 9','L',1,[90,null,96,83,77,90,94,83,84,null],[91,90,87],82,84,93,95,86],
        [2025010,'Siswa 10','L',1,[85,69,65,78,67,75,75,66,76,63],[74,74,74],67,82,90,85,85],
        [2025011,'Siswa 11','L',2,[92,91,84,92,86,77,82,87,87,null],[92,87,83],86,90,88,83,81],
        [2025012,'Siswa 12','L',2,[91,84,93,90,87,null,82,86,80,80],[93,85,85],83,77,85,75,91],
        [2025013,'Siswa 13','L',2,[81,88,84,85,82,80,89,75,92,93],[77,82,79],82,88,84,88,76],
        [2025014,'Siswa 14','L',2,[71,79,77,71,76,76,75,76,null,81],[71,76,74],71,74,90,87,77],
        [2025015,'Siswa 15','L',2,[80,88,null,86,null,82,77,null,null,null],[81,83,89],90,86,83,79,82],
        [2025016,'Siswa 16','P',2,[70,63,88,90,77,75,79,83,80,null],[91,86,75],80,75,100,92,81],
        [2025017,'Siswa 17','P',2,[76,77,72,79,null,null,83,79,90,80],[86,77,83],73,75,99,94,92],
        [2025018,'Siswa 18','P',2,[67,65,60,62,68,62,70,72,69,64],[62,74,70],68,72,89,83,86],
        [2025019,'Siswa 19','P',2,[71,87,75,81,71,84,76,null,82,78],[81,83,71],73,81,94,77,78],
        [2025020,'Siswa 20','P',2,[null,87,68,65,79,78,70,null,77,79],[88,81,71],79,72,91,79,90],
        [2025021,'Siswa 21','P',3,[null,73,76,66,null,null,66,77,73,60],[73,72,75],70,66,88,89,67],
        [2025022,'Siswa 22','P',3,[82,77,76,75,64,85,null,82,82,87],[82,89,85],80,86,87,89,81],
        [2025023,'Siswa 23','P',3,[76,78,88,69,72,73,72,68,74,74],[83,65,82],72,72,90,77,80],
        [2025024,'Siswa 24','P',3,[83,89,null,86,null,97,87,94,83,87],[80,83,86],88,82,84,85,82],
        [2025025,'Siswa 25','P',3,[68,87,67,66,73,79,null,82,67,73],[69,70,64],69,78,85,86,78],
        [2025026,'Siswa 26','P',3,[79,87,78,88,74,85,82,81,82,86],[88,91,78],81,87,82,87,77],
        [2025027,'Siswa 27','P',3,[null,73,66,71,null,72,67,62,80,86],[72,73,68],64,89,96,78,76],
        [2025028,'Siswa 28','P',3,[85,74,74,70,67,null,70,71,84,61],[75,74,74],79,75,81,85,80],
        [2025029,'Siswa 29','P',3,[72,74,76,77,69,79,74,77,78,null],[84,76,76],76,69,100,83,76],
        [2025030,'Siswa 30','P',3,[73,72,71,73,73,60,75,79,null,null],[80,81,82],74,78,81,89,83],
    ];

    $stmt_siswa    = $conn->prepare("INSERT INTO siswa (nis, nama, jenis_kelamin, id_kelas) VALUES (?, ?, ?, ?)");
    $stmt_nilai    = $conn->prepare("INSERT INTO nilai_akademik (id_siswa, id_mapel, id_guru, id_periode, jenis_nilai, nilai) VALUES (?, 1, 3, 1, ?, ?)");
    $stmt_sikap    = $conn->prepare("INSERT INTO sikap (id_siswa, id_periode, nilai_sikap, predikat) VALUES (?, 1, ?, ?)");
    $stmt_ekskul   = $conn->prepare("INSERT INTO ekstrakurikuler (id_siswa, id_periode, id_guru, nama_ekskul, nilai_ekskul, predikat) VALUES (?, 1, 3, 'Pramuka', ?, ?)");
    $stmt_presensi = $conn->prepare("INSERT INTO presensi (id_siswa, id_periode, tanggal, status) VALUES (?, 1, ?, ?)");

    $total_siswa = 0;
    $total_nilai = 0;
    $total_presensi = 0;

    foreach ($siswa_data as $d) {
        list($nis, $nama, $jk, $id_kelas, $pr, $uh, $pts, $pas, $hadir, $sikap, $ekskul) = $d;

        // Insert siswa
        $stmt_siswa->bind_param("sssi", $nis, $nama, $jk, $id_kelas);
        $stmt_siswa->execute();
        $sid = $stmt_siswa->insert_id;
        $total_siswa++;

        // Insert nilai PR
        $jenis = 'PR';
        foreach ($pr as $n) {
            if ($n === null) continue;
            $stmt_nilai->bind_param("isd", $sid, $jenis, $n);
            $stmt_nilai->execute();
            $total_nilai++;
        }
        // Insert nilai UH
        $jenis = 'UH';
        foreach ($uh as $n) {
            $stmt_nilai->bind_param("isd", $sid, $jenis, $n);
            $stmt_nilai->execute();
            $total_nilai++;
        }
        // PTS
        $jenis = 'PTS';
        $stmt_nilai->bind_param("isd", $sid, $jenis, $pts);
        $stmt_nilai->execute();
        $total_nilai++;
        // PAS
        $jenis = 'PAS';
        $stmt_nilai->bind_param("isd", $sid, $jenis, $pas);
        $stmt_nilai->execute();
        $total_nilai++;

        // Sikap
        $pred_sikap = $sikap >= 90 ? 'SB' : ($sikap >= 80 ? 'B' : ($sikap >= 70 ? 'C' : 'K'));
        $stmt_sikap->bind_param("ids", $sid, $sikap, $pred_sikap);
        $stmt_sikap->execute();

        // Ekskul
        $pred_ekskul = $ekskul >= 90 ? 'SB' : ($ekskul >= 80 ? 'B' : ($ekskul >= 70 ? 'C' : 'K'));
        $stmt_ekskul->bind_param("ids", $sid, $ekskul, $pred_ekskul);
        $stmt_ekskul->execute();

        // Presensi: 100 hari, hadir=$hadir, sisanya izin
        for ($i = 0; $i < 100; $i++) {
            $status = ($i < $hadir) ? 'hadir' : 'izin';
            $tgl = date('Y-m-d', strtotime("2025-07-01 +$i day"));
            $stmt_presensi->bind_param("iss", $sid, $tgl, $status);
            $stmt_presensi->execute();
            $total_presensi++;
        }
    }

    $stmt_siswa->close();
    $stmt_nilai->close();
    $stmt_sikap->close();
    $stmt_ekskul->close();
    $stmt_presensi->close();

    $log[] = "✓ Insert $total_siswa siswa";
    $log[] = "✓ Insert $total_nilai baris nilai akademik";
    $log[] = "✓ Insert 30 sikap + 30 ekskul";
    $log[] = "✓ Insert $total_presensi baris presensi";

    $done = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Seed Simulasi</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
<div class="container" style="max-width:800px;">
  <div class="card shadow">
    <div class="card-header bg-warning text-dark">
      <h5 class="mb-0"><i class="bi bi-magic me-1"></i> Seed Data Simulasi SPK TOPSIS</h5>
    </div>
    <div class="card-body">

      <?php if ($done): ?>
        <div class="alert alert-success">
          <h6>✅ Selesai! Semua data berhasil dimasukkan:</h6>
          <ul class="mb-0">
            <?php foreach ($log as $l): ?><li><?= htmlspecialchars($l) ?></li><?php endforeach; ?>
          </ul>
        </div>
        <div class="alert alert-danger">
          <b>⚠️ PENTING:</b> Segera <b>HAPUS file</b> <code>admin/seed_simulasi.php</code> dari folder
          supaya tidak bisa diakses orang lain.
        </div>
        <h6>Akun Login:</h6>
        <table class="table table-sm table-bordered">
          <tr><th>Role</th><th>Username</th><th>Password</th></tr>
          <tr><td>Kepsek</td><td><code>kepsek</code></td><td><code>kepsek123</code></td></tr>
          <tr><td>Admin</td><td><code>melky</code></td><td><code>admin123</code></td></tr>
          <tr><td>Guru/Wali XII-A</td><td><code>maulidha</code></td><td><code>guru123</code></td></tr>
          <tr><td>Guru/Wali XII-B</td><td><code>victorinus</code></td><td><code>guru123</code></td></tr>
          <tr><td>Guru/Wali XII-C</td><td><code>raihana</code></td><td><code>guru123</code></td></tr>
        </table>
        <a href="<?= BASE_URL ?>login.php" class="btn btn-primary">→ Ke Halaman Login</a>

      <?php else: ?>
        <div class="alert alert-warning">
          <b>Perhatian:</b> Tombol di bawah akan <b>MENGHAPUS SELURUH DATA</b>
          di database dan menggantinya dengan data simulasi skripsi (30 siswa + 5 guru).
        </div>
        <form method="post">
          <button type="submit" name="seed" class="btn btn-danger w-100 py-3"
                  onclick="return confirm('Yakin reset & isi ulang SEMUA data?')">
            <i class="bi bi-database-fill-gear me-1"></i> RESET &amp; SEED SEKARANG
          </button>
        </form>
      <?php endif; ?>

    </div>
  </div>
</div>
</body>
</html>