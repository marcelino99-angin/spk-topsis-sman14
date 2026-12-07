<?php
/**
 * =========================================================
 * TOPSIS ENGINE — SPK Siswa Berprestasi SMAN 14 Medan
 * Mendukung mode: semester & tahunan (2 semester digabung)
 * =========================================================
 */

/**
 * Deteksi mode: kalau tahun_ajaran punya ≥ 2 periode → tahunan
 */
function cek_mode_tahun_ajaran($conn, $tahun_ajaran) {
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM periode WHERE tahun_ajaran = ?");
    $stmt->bind_param("s", $tahun_ajaran);
    $stmt->execute();
    $jml = $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();
    return $jml >= 2 ? 'tahunan' : 'semester';
}

/**
 * Ambil semua periode berdasarkan tahun ajaran (max 2)
 */
function get_periode_by_tahun($conn, $tahun_ajaran) {
    $stmt = $conn->prepare("SELECT * FROM periode WHERE tahun_ajaran = ? ORDER BY semester DESC");
    $stmt->bind_param("s", $tahun_ajaran);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $r;
}

/**
 * Ambil matriks 5 kriteria untuk SATU periode (Opsi B: Fixed Denominator)
 */
function _get_matriks_satu_periode($conn, $id_periode, $filter_kelas = null, $filter_siswa = null) {
    $sql = "SELECT s.id_siswa, s.nis, s.nama, k.nama_kelas, k.tingkat
            FROM siswa s
            JOIN kelas k ON s.id_kelas = k.id_kelas
            WHERE 1=1";
    $params = []; $types = "";
    if ($filter_kelas && $filter_kelas !== 'semua') {
        $sql .= " AND k.nama_kelas = ?";
        $params[] = $filter_kelas; $types .= "s";
    }
    if ($filter_siswa) {
        $sql .= " AND s.id_siswa = ?";
        $params[] = $filter_siswa; $types .= "i";
    }
    $sql .= " ORDER BY s.id_siswa";

    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $siswa_list = [];
    $siswa_ids  = [];
    while ($row = $result->fetch_assoc()) {
        $siswa_list[] = $row;
        $siswa_ids[]  = $row['id_siswa'];
    }
    $stmt->close();

    if (empty($siswa_ids)) {
        return ['siswa' => [], 'matriks' => [], 'presensi_detail' => [], 'nilai_mentah' => []];
    }

    $ids_str = implode(',', array_map('intval', $siswa_ids));

    // === Nilai Akademik (C1=PR, C3=UH, C4=PTS, C5=PAS) — OPSI B ===
    $jenis_map = ['PR' => 'C1', 'UH' => 'C3', 'PTS' => 'C4', 'PAS' => 'C5'];
    $nilai_akademik = [];  // [sid][C1] = rata-rata
    $nilai_mentah   = [];  // [sid][C1] = [list of nilai mentah]

    foreach ($jenis_map as $jenis => $kode) {
        $stmt_n = $conn->prepare("SELECT id_siswa, SUM(nilai) total, COUNT(*) jml, GROUP_CONCAT(nilai) list_nilai
                                  FROM nilai_akademik
                                  WHERE id_periode = ? AND jenis_nilai = ? AND id_siswa IN ($ids_str)
                                  GROUP BY id_siswa");
        $stmt_n->bind_param("is", $id_periode, $jenis);
        $stmt_n->execute();
        $res = $stmt_n->get_result();

        $temp = [];
        $max_input = 1;
        while ($r = $res->fetch_assoc()) {
            $temp[$r['id_siswa']] = $r;
            if ($r['jml'] > $max_input) $max_input = $r['jml'];
        }
        $stmt_n->close();

        foreach ($siswa_ids as $sid) {
            $total = isset($temp[$sid]) ? (float)$temp[$sid]['total'] : 0;
            $nilai_akademik[$sid][$kode] = round($total / $max_input, 2);
            $list = isset($temp[$sid]) ? explode(',', $temp[$sid]['list_nilai']) : [];
            $nilai_mentah[$sid][$kode] = ['list' => $list, 'denominator' => $max_input];
        }
    }

    // === Presensi → % kehadiran (C2) ===
    $stmt_p = $conn->prepare("SELECT id_siswa,
        SUM(CASE WHEN status='hadir' THEN 1 ELSE 0 END) hadir,
        SUM(CASE WHEN status='sakit' THEN 1 ELSE 0 END) sakit,
        SUM(CASE WHEN status='izin'  THEN 1 ELSE 0 END) izin,
        SUM(CASE WHEN status='alpa'  THEN 1 ELSE 0 END) alpa,
        COUNT(*) total
        FROM presensi WHERE id_periode = ? AND id_siswa IN ($ids_str)
        GROUP BY id_siswa");
    $stmt_p->bind_param("i", $id_periode);
    $stmt_p->execute();
    $res_p = $stmt_p->get_result();

    $presensi_detail = [];
    $c2_data = [];
    while ($r = $res_p->fetch_assoc()) {
        $pct = $r['total'] > 0 ? round(($r['hadir'] / $r['total']) * 100, 2) : 0;
        $c2_data[$r['id_siswa']] = $pct;
        $presensi_detail[$r['id_siswa']] = $r;
    }
    $stmt_p->close();

    // === Bangun matriks X ===
    $matriks = [];
    foreach ($siswa_ids as $sid) {
        $matriks[$sid] = [
            'C1' => $nilai_akademik[$sid]['C1'] ?? 0,
            'C2' => $c2_data[$sid] ?? 0,
            'C3' => $nilai_akademik[$sid]['C3'] ?? 0,
            'C4' => $nilai_akademik[$sid]['C4'] ?? 0,
            'C5' => $nilai_akademik[$sid]['C5'] ?? 0,
        ];
    }

    return [
        'siswa'           => $siswa_list,
        'matriks'         => $matriks,
        'presensi_detail' => $presensi_detail,
        'nilai_mentah'    => $nilai_mentah,
    ];
}

/**
 * Gabungkan matriks dari beberapa periode (rata-rata per kriteria)
 */
function _gabung_matriks($arrays) {
    if (count($arrays) === 0) return ['siswa' => [], 'matriks' => [], 'presensi_detail' => [], 'nilai_mentah' => []];
    if (count($arrays) === 1) return $arrays[0];

    $base = $arrays[0];
    $combined = [];
    foreach ($base['matriks'] as $sid => $vals) {
        $combined[$sid] = ['C1'=>0,'C2'=>0,'C3'=>0,'C4'=>0,'C5'=>0, '_n' => 0];
    }

    foreach ($arrays as $arr) {
        foreach ($arr['matriks'] as $sid => $vals) {
            if (!isset($combined[$sid])) {
                $combined[$sid] = ['C1'=>0,'C2'=>0,'C3'=>0,'C4'=>0,'C5'=>0, '_n' => 0];
            }
            foreach (['C1','C2','C3','C4','C5'] as $c) {
                $combined[$sid][$c] += $vals[$c];
            }
            $combined[$sid]['_n']++;
        }
    }

    foreach ($combined as $sid => &$v) {
        $n = max(1, $v['_n']);
        foreach (['C1','C2','C3','C4','C5'] as $c) {
            $v[$c] = round($v[$c] / $n, 2);
        }
        unset($v['_n']);
    }
    unset($v);

    return [
        'siswa'           => $base['siswa'],
        'matriks'         => $combined,
        'presensi_detail' => $base['presensi_detail'],
        'nilai_mentah'    => $base['nilai_mentah'],
    ];
}

/**
 * Ambil data lengkap: matriks + sikap + ekskul (untuk tie-breaker)
 */
function get_matriks_keputusan($conn, $periode_ids, $filter_kelas = null, $filter_siswa = null) {
    $arrs = [];
    foreach ($periode_ids as $pid) {
        $arrs[] = _get_matriks_satu_periode($conn, $pid, $filter_kelas, $filter_siswa);
    }
    $combined = _gabung_matriks($arrs);

    if (empty($combined['matriks'])) return $combined;

    $siswa_ids = array_keys($combined['matriks']);
    $ids_str = implode(',', array_map('intval', $siswa_ids));

    // Sikap (rata-rata kalau tahunan)
    $sikap = [];
    foreach ($periode_ids as $pid) {
        $stmt = $conn->prepare("SELECT id_siswa, nilai_sikap FROM sikap WHERE id_periode = ? AND id_siswa IN ($ids_str)");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $r = $stmt->get_result();
        while ($row = $r->fetch_assoc()) {
            if (!isset($sikap[$row['id_siswa']])) $sikap[$row['id_siswa']] = ['sum'=>0,'n'=>0];
            $sikap[$row['id_siswa']]['sum'] += (float)$row['nilai_sikap'];
            $sikap[$row['id_siswa']]['n']++;
        }
        $stmt->close();
    }
    foreach ($sikap as $sid => &$v) { $v = round($v['sum'] / max(1,$v['n']), 2); }
    unset($v);

    // Ekskul (rata-rata)
    $ekskul = [];
    foreach ($periode_ids as $pid) {
        $stmt = $conn->prepare("SELECT id_siswa, nilai_ekskul FROM ekstrakurikuler WHERE id_periode = ? AND id_siswa IN ($ids_str)");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $r = $stmt->get_result();
        while ($row = $r->fetch_assoc()) {
            if (!isset($ekskul[$row['id_siswa']])) $ekskul[$row['id_siswa']] = ['sum'=>0,'n'=>0];
            $ekskul[$row['id_siswa']]['sum'] += (float)$row['nilai_ekskul'];
            $ekskul[$row['id_siswa']]['n']++;
        }
        $stmt->close();
    }
    foreach ($ekskul as $sid => &$v) { $v = round($v['sum'] / max(1,$v['n']), 2); }
    unset($v);

    $combined['sikap']  = $sikap;
    $combined['ekskul'] = $ekskul;
    return $combined;
}

/**
 * Hitung TOPSIS lengkap dengan tie-breaker
 */
function hitung_topsis($data, $kriteria) {
    $matriks = $data['matriks'];
    $sikap   = $data['sikap']  ?? [];
    $ekskul  = $data['ekskul'] ?? [];
    $siswa   = $data['siswa'];

    if (empty($matriks)) return ['hasil' => [], 'detail' => []];

    $kode_list = []; $bobot = []; $jenis = [];
    foreach ($kriteria as $k) {
        $kode_list[] = $k['kode'];
        $bobot[$k['kode']] = (float)$k['bobot'] / 100;
        $jenis[$k['kode']] = $k['jenis'];
    }

    $siswa_ids = array_keys($matriks);

    // 1. Normalisasi R
    $pembagi = [];
    foreach ($kode_list as $kode) {
        $sum = 0;
        foreach ($siswa_ids as $sid) $sum += pow($matriks[$sid][$kode], 2);
        $pembagi[$kode] = sqrt($sum);
    }
    $R = [];
    foreach ($siswa_ids as $sid) {
        foreach ($kode_list as $kode) {
            $R[$sid][$kode] = $pembagi[$kode] > 0 ? $matriks[$sid][$kode] / $pembagi[$kode] : 0;
        }
    }

    // 2. Matriks berbobot Y
    $Y = [];
    foreach ($siswa_ids as $sid) {
        foreach ($kode_list as $kode) {
            $Y[$sid][$kode] = $R[$sid][$kode] * $bobot[$kode];
        }
    }

    // 3. Solusi ideal A+ / A-
    $A_plus = []; $A_minus = [];
    foreach ($kode_list as $kode) {
        $vals = [];
        foreach ($siswa_ids as $sid) $vals[] = $Y[$sid][$kode];
        if ($jenis[$kode] === 'benefit') {
            $A_plus[$kode] = max($vals);
            $A_minus[$kode] = min($vals);
        } else {
            $A_plus[$kode] = min($vals);
            $A_minus[$kode] = max($vals);
        }
    }

    // 4. Jarak D+ / D-
    $D_plus = []; $D_minus = [];
    foreach ($siswa_ids as $sid) {
        $sp = 0; $sm = 0;
        foreach ($kode_list as $kode) {
            $sp += pow($Y[$sid][$kode] - $A_plus[$kode], 2);
            $sm += pow($Y[$sid][$kode] - $A_minus[$kode], 2);
        }
        $D_plus[$sid]  = sqrt($sp);
        $D_minus[$sid] = sqrt($sm);
    }

    // 5. Nilai preferensi Vi
    $Vi = [];
    foreach ($siswa_ids as $sid) {
        $den = $D_plus[$sid] + $D_minus[$sid];
        $Vi[$sid] = $den > 0 ? $D_minus[$sid] / $den : 0;
    }

    // 6. Ranking + TIE-BREAKER (Vi → sikap → ekskul → NIS)
    $nis_map = [];
    foreach ($siswa as $s) $nis_map[$s['id_siswa']] = $s['nis'];

    $rank_data = [];
    foreach ($siswa_ids as $sid) {
        $rank_data[] = [
            'id_siswa' => $sid,
            'vi'       => round($Vi[$sid], 4),
            'sikap'    => $sikap[$sid] ?? 0,
            'ekskul'   => $ekskul[$sid] ?? 0,
            'nis'      => $nis_map[$sid] ?? '',
            'status_tie' => 'tidak',
        ];
    }

    usort($rank_data, function($a, $b) {
        if ($a['vi'] != $b['vi']) return $b['vi'] <=> $a['vi'];
        if ($a['sikap'] != $b['sikap']) return $b['sikap'] <=> $a['sikap'];
        if ($a['ekskul'] != $b['ekskul']) return $b['ekskul'] <=> $a['ekskul'];
        return strcmp($a['nis'], $b['nis']);
    });

    // Tandai status tie
    for ($i = 0; $i < count($rank_data); $i++) {
        if ($i > 0 && $rank_data[$i]['vi'] == $rank_data[$i-1]['vi']) {
            $rank_data[$i]['status_tie']   = 'ya';
            $rank_data[$i-1]['status_tie'] = 'ya';
        }
    }

    // Hasil akhir
    $hasil = [];
    $rank = 1;
    $nama_map = [];
    foreach ($siswa as $s) $nama_map[$s['id_siswa']] = $s['nama'];

    foreach ($rank_data as $rd) {
        $hasil[] = [
            'id_siswa'   => $rd['id_siswa'],
            'nis'        => $rd['nis'],
            'nama'       => $nama_map[$rd['id_siswa']] ?? '',
            'vi'         => $rd['vi'],
            'ranking'    => $rank++,
            'status_tie' => $rd['status_tie'],
            'sikap'      => $rd['sikap'],
            'ekskul'     => $rd['ekskul'],
        ];
    }

    return [
        'hasil'  => $hasil,
        'detail' => [
            'matriks' => $matriks, 'R' => $R, 'Y' => $Y,
            'A_plus' => $A_plus, 'A_minus' => $A_minus,
            'D_plus' => $D_plus, 'D_minus' => $D_minus, 'Vi' => $Vi,
        ]
    ];
}

/**
 * Simpan hasil TOPSIS ke DB
 */
function simpan_hasil_topsis($conn, $mode, $id_periode_1, $id_periode_2, $hasil) {
    // Hapus hasil lama untuk periode ini
    if ($mode === 'tahunan') {
        $stmt = $conn->prepare("DELETE FROM hasil_topsis WHERE id_periode = ? OR id_periode_2 = ?");
        $stmt->bind_param("ii", $id_periode_1, $id_periode_1);
    } else {
        $stmt = $conn->prepare("DELETE FROM hasil_topsis WHERE id_periode = ?");
        $stmt->bind_param("i", $id_periode_1);
    }
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO hasil_topsis
        (id_siswa, id_periode, id_periode_2, mode, nilai_vi, ranking, status_tie, status_validasi)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");

    foreach ($hasil as $h) {
        $stmt->bind_param("iiisdis",
            $h['id_siswa'],
            $id_periode_1,
            $id_periode_2,
            $mode,
            $h['vi'],
            $h['ranking'],
            $h['status_tie']
        );
        $stmt->execute();
    }
    $stmt->close();
}
?>