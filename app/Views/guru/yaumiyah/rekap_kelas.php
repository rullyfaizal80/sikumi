<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiKuMi - <?= esc($title) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .table-custom th, .table-custom td { vertical-align: middle; text-align: center; }
        .table-custom th { font-size: 13px; background-color: #f4f6f9; color: #333; font-weight: 700; }
        .table-custom td.text-left { text-align: left; }
        .col-rata-header { background-color: #e3f2fd !important; color: #0d47a1 !important; }
        .col-rata-cell { background-color: #f1f8ff; font-weight: 700; color: #0d47a1; }
        .col-rank-header { background-color: #fff8e1 !important; color: #b45309 !important; }
        .col-rank-cell { background-color: #fffdf5; font-weight: 700; }

        /* Filter Bar dengan jeda antar elemen */
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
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
                    <i class="fas fa-chart-bar mr-2" style="color: #9b59b6;"></i> <?= esc($title) ?>
                </h3>
                <p class="text-muted small mb-0 mt-1">
                    Laporan persentase capaian ibadah dan amalan yaumiyah siswa
                    (Hari Efektif: <strong><?= esc($hariEfektif) ?> Hari</strong>).
                </p>
            </div>
            <div>
                <a href="<?= base_url('guru/yaumiyah') ?>" class="btn btn-outline-secondary btn-sm font-weight-bold">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Pilih Kelas
                </a>
            </div>
        </div>

        <!-- Filter Bulanan / Semesteran & Tahun (Auto-Submit) -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body py-3">
                <form id="filterRekapForm" action="<?= base_url('guru/yaumiyah/rekap/'.$rombel['id']) ?>" method="GET" class="filter-bar">
                    <label class="font-weight-bold mb-0" style="white-space: nowrap;">
                        <i class="fas fa-calendar-alt mr-1 text-primary"></i> Periode Rekap:
                    </label>

                    <!-- Dropdown Tipe Filter -->
                    <select name="tipe_filter" id="tipe_filter" class="form-control form-control-sm" style="width: 145px;" onchange="handleFilterChange()">
                        <option value="bulan" <?= ($tipe_filter ?? 'bulan') == 'bulan' ? 'selected' : '' ?>>Bulanan</option>
                        <option value="semester" <?= ($tipe_filter ?? '') == 'semester' ? 'selected' : '' ?>>Semesteran</option>
                    </select>

                    <!-- Dropdown Bulan (Muncul jika Bulanan) -->
                    <select name="bulan" id="box_bulan" class="form-control form-control-sm" style="width: 155px; <?= ($tipe_filter ?? 'bulan') == 'semester' ? 'display:none;' : '' ?>" onchange="submitFilterForm()">
                        <?php 
                            $namaBulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
                            foreach ($namaBulan as $angka => $nama): 
                        ?>
                            <option value="<?= $angka ?>" <?= ($bulan == $angka) ? 'selected' : '' ?>><?= $nama ?></option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Dropdown Semester (Muncul jika Semesteran) -->
                    <select name="semester" id="box_semester" class="form-control form-control-sm" style="width: 215px; <?= ($tipe_filter ?? 'bulan') == 'semester' ? '' : 'display:none;' ?>" onchange="submitFilterForm()">
                        <option value="ganjil" <?= ($semester ?? 'ganjil') == 'ganjil' ? 'selected' : '' ?>>Semester Ganjil (Jul - Des)</option>
                        <option value="genap" <?= ($semester ?? '') == 'genap' ? 'selected' : '' ?>>Semester Genap (Jan - Jun)</option>
                    </select>

                    <!-- Dropdown Tahun -->
                    <select name="tahun" class="form-control form-control-sm" style="width: 105px;" onchange="submitFilterForm()">
                        <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= ($tahun == $y) ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>

                    <!-- Indikator Loading Otomatis -->
                    <span id="loadingIndicator" class="text-primary small font-weight-bold" style="display: none;">
                        <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data...
                    </span>
                </form>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Kelas -->
        <div class="card shadow-sm border-0">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover table-custom mb-0">
                    <thead>
                        <tr>
                            <th width="3%">No</th>
                            <th width="16%" class="text-left">Nama Siswa</th>
                            <th>Dzuhur</th>
                            <th>Ashar</th>
                            <th>Ba'diyah<br>Dzuhur</th>
                            <th>Duha</th>
                            <th>Tahajud</th>
                            <th>Tilawah</th>
                            <th>Infaq</th>
                            <th>Shaum</th>
                            <th>Literasi</th>
                            <th class="col-rata-header">Rata-rata</th>
                            <th class="col-rank-header" width="8%">Ranking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($rekapData)): ?>
                            <?php
                                $no = 1;
                                $sumDz = 0; $sumAs = 0; $sumBd = 0; $sumDh = 0; $sumTh = 0;
                                $sumTl = 0; $sumIf = 0; $sumSh = 0; $sumLt = 0; $sumRata = 0;
                                $jmlSiswa = count($rekapData);

                                foreach ($rekapData as $rd):
                                    $sumDz   += $rd['p_dzuhur'];
                                    $sumAs   += $rd['p_ashar'];
                                    $sumBd   += $rd['p_bakdiah'];
                                    $sumDh   += $rd['p_duha'];
                                    $sumTh   += $rd['p_tahajud'];
                                    $sumTl   += $rd['p_tilawah'];
                                    $sumIf   += $rd['p_infaq'];
                                    $sumSh   += $rd['p_shaum'];
                                    $sumLt   += $rd['p_literasi'];
                                    $sumRata += $rd['rata_rata'];

                                    $rank = (int)$rd['ranking'];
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
                                <td class="text-left font-weight-bold"><?= esc($rd['username']) ?></td>
                                <td><?= number_format($rd['p_dzuhur'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_ashar'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_bakdiah'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_duha'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_tahajud'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_tilawah'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_infaq'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_shaum'], 1, ',', '.') ?>%</td>
                                <td><?= number_format($rd['p_literasi'], 1, ',', '.') ?>%</td>
                                <td class="col-rata-cell"><?= number_format($rd['rata_rata'], 1, ',', '.') ?>%</td>
                                <td class="col-rank-cell">
                                    <span class="rank-badge <?= $rankClass ?>">
                                        <?= $rankIcon ?>#<?= $rank ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <!-- Baris Rata-rata Kelas -->
                            <tr style="background-color: #eef2f7; font-weight: 700;">
                                <td colspan="2" class="text-right pr-3">Rata-rata Kelas</td>
                                <td><?= number_format($sumDz / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumAs / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumBd / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumDh / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumTh / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumTl / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumIf / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumSh / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td><?= number_format($sumLt / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td class="col-rata-cell"><?= number_format($sumRata / $jmlSiswa, 1, ',', '.') ?>%</td>
                                <td>-</td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="13" class="py-4 text-center text-muted">Belum ada data siswa terdaftar di kelas ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        function submitFilterForm() {
            document.getElementById('loadingIndicator').style.display = 'inline-block';
            document.getElementById('filterRekapForm').submit();
        }

        function handleFilterChange() {
            const tipe = document.getElementById('tipe_filter').value;
            document.getElementById('box_bulan').style.display = (tipe === 'semester') ? 'none' : 'block';
            document.getElementById('box_semester').style.display = (tipe === 'semester') ? 'block' : 'none';
            submitFilterForm();
        }
    </script>
</body>
</html>