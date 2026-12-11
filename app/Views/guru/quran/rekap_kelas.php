<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiKuMi - <?= esc($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .table-quran th, .table-quran td {
            vertical-align: middle;
            text-align: center;
            font-size: 13px;
        }
        .table-quran td.text-left {
            text-align: left;
        }
        .th-tahsin { background-color: #e8f5e9 !important; color: #1b5e20 !important; }
        .th-tahfidz { background-color: #e3f2fd !important; color: #0d47a1 !important; }
        .th-kitabah { background-color: #f3e5f5 !important; color: #4a148c !important; }
        .th-rata { background-color: #e0f2fe !important; color: #0369a1 !important; }
        .th-rank { background-color: #fff8e1 !important; color: #b45309 !important; }

        .col-rata-cell {
            background-color: #f0f9ff;
            font-weight: 700;
            color: #0369a1;
            font-size: 14px !important;
        }
        .col-rank-cell {
            background-color: #fffdf5;
            font-weight: 700;
        }

        /* Filter Bar dengan jeda */
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        /* Badge Kelompok Qur'an */
        .group-pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        /* Badge Ranking Kontras Tinggi */
        .rank-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            min-width: 48px;
        }
        .rank-1 {
            background-color: #fef08a;
            color: #854d0e;
            border: 1px solid #facc15;
        }
        .rank-2 {
            background-color: #e2e8f0;
            color: #1e293b;
            border: 1px solid #94a3b8;
        }
        .rank-3 {
            background-color: #fed7aa;
            color: #9a3412;
            border: 1px solid #fb923c;
        }
        .rank-other {
            background-color: #f8fafc;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body class="p-4 bg-light">
    <div class="container-fluid">
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-0" style="color: #2c3e50; font-weight: 700;">
                    <i class="fas fa-chalkboard-teacher mr-2 text-success"></i> <?= esc($title) ?>
                </h3>
                <p class="text-muted small mb-0 mt-1">
                    Rekapitulasi nilai Tahsin, Tahfidz, Kitabah, Rata-rata, dan Peringkat siswa berdasarkan kelas (gabungan lintas kelompok).
                </p>
            </div>
            <div>
                <a href="<?= base_url('guru/quran') ?>" class="btn btn-outline-secondary btn-sm font-weight-bold">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Menu Al-Qur'an
                </a>
            </div>
        </div>

        <!-- Filter Kelas, Semester & Tahun (Auto-Submit) -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body py-3">
                <form id="filterQuranKelasForm" action="<?= base_url('guru/quran/rekap-kelas') ?>" method="GET" class="filter-bar">
                    <label class="font-weight-bold mb-0" style="white-space: nowrap;">
                        <i class="fas fa-filter mr-1 text-success"></i> Filter Rekap:
                    </label>

                    <!-- Dropdown Kelas -->
                    <select name="rombel_id" class="form-control form-control-sm" style="width: 170px;" onchange="submitQuranKelasFilter()">
                        <?php if (!empty($daftarRombel)): ?>
                            <?php foreach ($daftarRombel as $rb): ?>
                                <option value="<?= $rb['id'] ?>" <?= ((int)$selectedRombelId === (int)$rb['id']) ? 'selected' : '' ?>>
                                    Kelas <?= esc($rb['rombel_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">-- Belum Ada Kelas --</option>
                        <?php endif; ?>
                    </select>

                    <!-- Dropdown Semester -->
                    <select name="semester" class="form-control form-control-sm" style="width: 225px;" onchange="submitQuranKelasFilter()">
                        <option value="ganjil" <?= ($semester ?? 'ganjil') == 'ganjil' ? 'selected' : '' ?>>Semester Ganjil (Jul - Des)</option>
                        <option value="genap" <?= ($semester ?? '') == 'genap' ? 'selected' : '' ?>>Semester Genap (Jan - Jun)</option>
                    </select>

                    <!-- Dropdown Tahun -->
                    <select name="tahun" class="form-control form-control-sm" style="width: 110px;" onchange="submitQuranKelasFilter()">
                        <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= ($tahun == $y) ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>

                    <!-- Indikator Loading Otomatis -->
                    <span id="loadingIndicator" class="text-success small font-weight-bold" style="display: none;">
                        <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data...
                    </span>
                </form>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Per Kelas -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover table-quran mb-0">
                    <thead>
                        <tr>
                            <th width="4%">No</th>
                            <th width="24%" class="text-left">Nama Siswa</th>
                            <th width="16%">Kelompok</th>
                            <th width="11%" class="th-tahsin">Tahsin</th>
                            <th width="11%" class="th-tahfidz">Tahfidz</th>
                            <th width="11%" class="th-kitabah">Kitabah</th>
                            <th width="11%" class="th-rata">Rata-rata</th>
                            <th width="12%" class="th-rank">Ranking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($daftarSiswa)): ?>
                            <?php 
                                $no = 1;
                                $sumTahsin = 0; $cntTahsin = 0;
                                $sumTahfidz = 0; $cntTahfidz = 0;
                                $sumKitabah = 0; $cntKitabah = 0;
                                $sumRataAll = 0; $cntRataAll = 0;

                                foreach ($daftarSiswa as $siswa): 
                                    $sId = $siswa['student_id'];
                                    $r   = $rekapFinal[$sId] ?? [];

                                    if (($r['tahsin_num'] ?? null) !== null) { $sumTahsin += $r['tahsin_num']; $cntTahsin++; }
                                    if (($r['tahfidz_num'] ?? null) !== null) { $sumTahfidz += $r['tahfidz_num']; $cntTahfidz++; }
                                    if (($r['kitabah_num'] ?? null) !== null) { $sumKitabah += $r['kitabah_num']; $cntKitabah++; }
                                    if (($r['rata_num'] ?? null) !== null) { $sumRataAll += $r['rata_num']; $cntRataAll++; }

                                    $rank = $r['ranking'] ?? '-';
                                    if ($rank === 1) {
                                        $rankClass = 'rank-1';
                                        $rankIcon  = '<i class="fas fa-crown mr-1"></i>';
                                    } elseif ($rank === 2) {
                                        $rankClass = 'rank-2';
                                        $rankIcon  = '<i class="fas fa-medal mr-1"></i>';
                                    } elseif ($rank === 3) {
                                        $rankClass = 'rank-3';
                                        $rankIcon  = '<i class="fas fa-award mr-1"></i>';
                                    } else {
                                        $rankClass = 'rank-other';
                                        $rankIcon  = '';
                                    }
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="text-left font-weight-bold"><?= esc($siswa['username']) ?></td>
                                <td>
                                    <?php if (!empty($siswa['nama_kelompok'])): ?>
                                        <span class="group-pill"><?= esc($siswa['nama_kelompok']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-weight-bold"><?= esc($r['tahsin_nilai'] ?? '-') ?></td>
                                <td class="font-weight-bold"><?= esc($r['tahfidz_nilai'] ?? '-') ?></td>
                                <td class="font-weight-bold"><?= esc($r['kitabah_nilai'] ?? '-') ?></td>
                                <td class="col-rata-cell"><?= esc($r['rata_rata'] ?? '-') ?></td>
                                <td class="col-rank-cell">
                                    <?php if ($rank !== '-'): ?>
                                        <span class="rank-badge <?= $rankClass ?>">
                                            <?= $rankIcon ?>#<?= $rank ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <!-- Baris Rata-rata Kelas -->
                            <tr style="background-color: #eef2f7; font-weight: 700;">
                                <td colspan="3" class="text-right pr-3">Rata-rata Kelas</td>
                                <td><?= $cntTahsin > 0 ? number_format($sumTahsin / $cntTahsin, 1, ',', '') : '-' ?></td>
                                <td><?= $cntTahfidz > 0 ? number_format($sumTahfidz / $cntTahfidz, 1, ',', '') : '-' ?></td>
                                <td><?= $cntKitabah > 0 ? number_format($sumKitabah / $cntKitabah, 1, ',', '') : '-' ?></td>
                                <td class="col-rata-cell"><?= $cntRataAll > 0 ? number_format($sumRataAll / $cntRataAll, 1, ',', '') : '-' ?></td>
                                <td>-</td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="py-4 text-center text-muted">Belum ada data siswa terdaftar pada kelas ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        function submitQuranKelasFilter() {
            document.getElementById('loadingIndicator').style.display = 'inline-block';
            document.getElementById('filterQuranKelasForm').submit();
        }
    </script>
</body>
</html>