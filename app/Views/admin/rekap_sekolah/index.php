<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- Viewport dikunci agar tampil utuh (seperti PDF) dan bisa di-zoom di HP -->
    <meta name="viewport" content="width=960, user-scalable=yes">
    <title>SiKuMi - Rekapitulasi Sekolah</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    
    <style>
        /* Pindahkan overflow-x ke html agar sticky di body berjalan mulus */
        html { overflow-x: auto; }
        body { background-color: #f4f7f6; font-family: 'Open Sans', sans-serif; color: #333; min-width: 960px; }
        
        /* Area Header Kontrol */
        .control-panel { width: 900px; margin: 20px auto 0 auto; }

        /* Membuat Filter Laporan & Input Hari Efektif tetap freeze di atas saat di-scroll */
        .sticky-controls {
            position: sticky;
            top: 0;
            z-index: 1020;
            width: 900px;
            margin: 0 auto 15px auto;
            background-color: #f4f7f6;
            padding-top: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        .card-custom { border: none; border-radius: 8px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05); }
        .card-header-custom { background-color: #f8f9fa; border-bottom: 2px solid #e9ecef; border-radius: 8px 8px 0 0; padding: 10px 15px; }
        
        /* Layout Kertas Rapor */
        .rapor-wrapper { background-color: #e3f2fd; padding: 30px; border-radius: 10px; width: 960px; margin: 0 auto 50px auto; }
        .rapor-container { max-width: 900px; margin: 0 auto; background: #ffffff; padding: 45px 50px; box-shadow: 0 10px 25px rgba(25, 118, 210, 0.15); border-top: 8px solid #1976d2; border-radius: 8px; }
        
        .header-sekolah { text-align: center; border-bottom: 2px solid #1976d2; padding-bottom: 20px; margin-bottom: 30px; }
        .header-sekolah h4, .header-sekolah h5 { font-family: 'Merriweather', serif; color: #15202b; margin: 0; letter-spacing: 1px; }
        .section-title { font-family: 'Merriweather', serif; font-size: 15px; background-color: #0d47a1; color: #ffffff; padding: 10px 15px; margin: 30px 0 15px 0; font-weight: bold; border-radius: 4px; box-shadow: 0 3px 6px rgba(0,0,0,0.1); }
        
        /* Desain Tabel Rapor */
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px; }
        table.data-table th, table.data-table td { border: 1px solid #222222; padding: 8px; vertical-align: middle; text-align: center; }
        table.data-table th { background-color: #eaf3fa; color: #15202b; font-weight: 700; border-bottom: 3px solid #1976d2; }
        
        /* Tema khusus tabel kepatuhan/spiritual agar beda warna headingnya */
        table.table-kepatuhan th { background-color: #f1daeb; border-bottom: 3px solid #d4abc9; }
        
        .col-kelas { font-weight: 600; text-align: center !important; background-color: #f8f9fa; }
        .col-kelas-kepatuhan { font-weight: 600; text-align: center !important; background-color: #fdf5f9; }
        .col-rata { background-color: #eaf3fa; font-weight: bold; text-align: left !important; }
        .col-rata-kepatuhan { background-color: #f1daeb; font-weight: bold; text-align: left !important; }
        
        .bg-tosca { background-color: #eaf3fa !important; color: #0d47a1; font-weight: bold; }
        .bg-pink { background-color: #fdf5f9 !important; color: #900c3f; font-weight: bold; }
        
        /* Box Legenda Keterangan */
        .legenda-box { background-color: #f4f9fd; border-left: 4px solid #1976d2; padding: 15px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; border-top: 1px solid #ddd; border-right: 1px solid #ddd; border-bottom: 1px solid #ddd; }
        .legenda-box ul { padding-left: 20px; margin-bottom: 0; }
        .legenda-box li { margin-bottom: 4px; }

        @media print {
            body { background: none; padding: 0; min-width: auto; }
            .control-panel, .rapor-wrapper { background: none; padding: 0; margin: 0; width: 100%; }
            .control-panel, .sticky-controls { display: none !important; } /* Sembunyikan form filter saat print */
            .rapor-container { box-shadow: none; border-top: 8px solid #1976d2 !important; padding: 0; max-width: 100%; }
            .section-title { background-color: #0d47a1 !important; color: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            table.data-table th, table.data-table td { border: 1px solid #000000 !important; } 
            table.data-table th { background-color: #eaf3fa !important; border-bottom: 3px solid #1976d2 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            table.table-kepatuhan th { background-color: #f1daeb !important; border-bottom: 3px solid #d4abc9 !important; }
            .bg-tosca, .bg-pink { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            table.table-sumatif { font-size: 9.5px !important; }
            table.table-sumatif th, table.table-sumatif td { padding: 3px 2px !important; }
            .col-all-mapel { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .student-cards-row { display: flex !important; flex-wrap: nowrap !important; gap: 12px; }
            .student-cards-row > div { flex: 1 !important; width: 33.33% !important; }
            .student-stat-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }

       /* Ukuran compact & lebar kolom seragam untuk tabel Sumatif dan ASAS */
table.table-sumatif {
    font-size: 10.5px;
    table-layout: fixed;
    width: 100%;
}
table.table-sumatif th, table.table-sumatif td {
    padding: 4px 2px;
    line-height: 1.2;
    overflow: hidden;
    text-overflow: ellipsis;
}
table.table-sumatif th {
    font-size: 10px;
}
.col-kelas-sumatif { width: 52px; }
.col-indikator { width: 62px; }
.col-all-mapel {
    width: 54px;
    background-color: #fff8e1 !important;
    font-weight: bold;
    border-left: 2px solid #1976d2 !important;
}
    </style>
</head>
<body>

    <!-- ========================================================================= -->
    <!-- HEADER KONTROL & NOTIFIKASI - AKAN HILANG SAAT DICETAK                    -->
    <!-- ========================================================================= -->
    <div class="control-panel">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-0 fw-bold" style="color: #2c3e50;">
                    <i class="fas fa-chart-line me-2" style="color: #FF9F00;"></i> 
                    <?= $tipe_filter == 'semester' ? 'Laporan Dashboard Semesteran' : 'Laporan Dashboard Bulanan' ?>
                </h4>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('admin/rekap-sekolah/presentasi?' . http_build_query(['tipe_filter' => $tipe_filter, 'bulan' => $bulan, 'semester' => $semester, 'tahun' => $tahun])) ?>" class="btn btn-warning btn-sm fw-bold text-dark">
    <i class="fas fa-tv me-1"></i> Mode Presentasi
</a>
                <button onclick="window.print()" class="btn btn-outline-primary btn-sm fw-bold">
                    <i class="fas fa-print me-1"></i> Cetak PDF
                </button>
                <a href="<?= base_url('/') ?>" class="btn btn-secondary btn-sm fw-bold">
                    <i class="fas fa-arrow-left me-1"></i> Dashboard
                </a>
            </div>
        </div>

        <?php if(session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fas fa-check-circle me-1"></i> <?= session()->getFlashdata('success') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- AREA STICKY (FILTER & SET HARI) - TETAP FREEZE DI ATAS SAAT SCROLL        -->
    <!-- ========================================================================= -->
    <div class="sticky-controls">
        <div class="row g-3">
            <!-- Filter Laporan -->
            <div class="col-md-8">
                <div class="card card-custom h-100">
                    <div class="card-header card-header-custom">
                        <h6 class="mb-0 fw-bold" style="font-size: 13px;"><i class="fas fa-filter me-1"></i> Filter Laporan</h6>
                    </div>
                    <div class="card-body p-3">
                        <form id="form_filter_laporan" action="<?= base_url('admin/rekap-sekolah') ?>" method="GET" class="row align-items-end g-2">
                            <div class="col-md-4">
                                <label class="small fw-bold mb-1">Tipe Laporan</label>
                                <select name="tipe_filter" id="tipe_filter" class="form-select form-select-sm" onchange="handleTipeChange()">
                                    <option value="bulan" <?= $tipe_filter == 'bulan' ? 'selected' : '' ?>>Bulanan</option>
                                    <option value="semester" <?= $tipe_filter == 'semester' ? 'selected' : '' ?>>Semesteran</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4" id="box_bulan" style="<?= $tipe_filter == 'semester' ? 'display: none;' : '' ?>">
                                <label class="small fw-bold mb-1">Bulan</label>
                                <select name="bulan" class="form-select form-select-sm" onchange="submitFilter()">
                                    <?php 
                                        $namaBulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
                                        foreach ($namaBulan as $angka => $nama): 
                                    ?>
                                        <option value="<?= $angka ?>" <?= ($bulan == $angka) ? 'selected' : '' ?>><?= $nama ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4" id="box_semester" style="<?= $tipe_filter == 'semester' ? '' : 'display: none;' ?>">
                                <label class="small fw-bold mb-1">Semester</label>
                                <select name="semester" class="form-select form-select-sm" onchange="submitFilter()">
                                    <option value="ganjil" <?= $semester == 'ganjil' ? 'selected' : '' ?>>Ganjil (Jul - Des)</option>
                                    <option value="genap" <?= $semester == 'genap' ? 'selected' : '' ?>>Genap (Jan - Jun)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="small fw-bold mb-1">Tahun</label>
                                <select name="tahun" class="form-select form-select-sm" onchange="submitFilter()">
                                    <?php 
                                        $tahunSekarang = date('Y');
                                        for ($y = $tahunSekarang - 2; $y <= $tahunSekarang + 2; $y++): 
                                    ?>
                                        <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Set Hari Efektif -->
            <div class="col-md-4">
                <div class="card card-custom h-100">
                    <div class="card-header card-header-custom">
                        <h6 class="mb-0 fw-bold" style="font-size: 13px;"><i class="fas fa-calendar-check me-1"></i> Input Hari Efektif</h6>
                    </div>
                    <div class="card-body p-3">
                        <form id="form_set_hari" action="<?= base_url('admin/rekap-sekolah/set-hari') ?>" data-url="<?= base_url('admin/rekap-sekolah/get-hari') ?>" method="POST" class="row align-items-end g-2">
                            <?= csrf_field() ?>
                            <div class="col-6">
                                <label class="small text-muted mb-1" style="font-size: 12px;">Bulan</label>
                                <select name="bulan" id="input_bulan" class="form-select form-select-sm" required onchange="updateHariInput()">
                                    <?php foreach ($namaBulan as $angka => $nama): ?>
                                        <option value="<?= $angka ?>" <?= $bulan == $angka ? 'selected' : '' ?>><?= $nama ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted mb-1" style="font-size: 12px;">Tahun</label>
                                <select name="tahun" id="input_tahun" class="form-select form-select-sm" required onchange="updateHariInput()">
                                    <?php 
                                        $tahunSekarang = date('Y');
                                        for ($y = $tahunSekarang - 2; $y <= $tahunSekarang + 2; $y++): 
                                    ?>
                                        <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-7 mt-2">
                                <div class="input-group input-group-sm">
                                    <input type="number" name="jumlah_hari" id="input_jumlah_hari" class="form-control" placeholder="Jml Hari" required>
                                    <span class="input-group-text">Hari</span>
                                </div>
                            </div>
                            <div class="col-5 mt-2">
                                <button type="submit" class="btn btn-success btn-sm w-100 fw-bold">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- KERTAS RAPOR REKAPITULASI                                                 -->
    <!-- ========================================================================= -->
    <div class="rapor-wrapper">
        <div class="rapor-container">

            <!-- Header Sekolah -->
            <div class="header-sekolah d-flex align-items-center justify-content-center gap-5">
                <div>
                    <img src="<?= base_url('assets/img/logo_kaldik1.png') ?>" alt="Logo Yayasan" style="height: 85px; width: auto; object-fit: contain;">
                </div>
                <div class="text-center px-2">
                    <h4 class="mb-0 fw-bold">
                        <?= $tipe_filter == 'semester' ? 'LAPORAN DASHBOARD SEMESTERAN' : 'LAPORAN DASHBOARD BULANAN' ?>
                    </h4>
                    <h5 class="mb-0 fw-bold">MTS INFROMATIKA MIMHA</h5>
                    <p class="mt-1 fw-bold text-secondary" style="font-size: 16px;">
                        Periode: <?= $tipe_filter == 'semester' ? "Semester " . ucfirst($semester) : "Bulan " . $namaBulan[$bulan] ?> Tahun <?= $tahun ?>
                    </p>
                </div>
                <div>
                    <img src="<?= base_url('assets/img/logo_kaldik2.png') ?>" alt="Logo MTs" style="height: 85px; width: auto; object-fit: contain;">
                </div>
            </div>

            <!-- ============================================== -->
            <!-- RINGKASAN JUMLAH SISWA (CARD)                  -->
            <!-- ============================================== -->
            <div class="row g-3 mb-3 student-cards-row">
                <div class="col-4">
                    <div class="card border-0 shadow-sm h-100 student-stat-card" style="background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); border-left: 5px solid #1565c0 !important;">
                        <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-uppercase fw-bold text-primary" style="font-size: 11px; letter-spacing: 0.5px;">Siswa Laki-Laki</div>
                                <div class="fw-bold text-dark mt-1" style="font-size: 26px; line-height: 1.1;"><?= number_format($totalSiswaL ?? 0, 0, ',', '.') ?> <span class="fs-6 fw-normal text-secondary">Siswa</span></div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: rgba(21, 101, 192, 0.15); color: #1565c0;">
                                <i class="fas fa-male fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm h-100 student-stat-card" style="background: linear-gradient(135deg, #fce4ec 0%, #f8bbd0 100%); border-left: 5px solid #c2185b !important;">
                        <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-uppercase fw-bold" style="font-size: 11px; letter-spacing: 0.5px; color: #ad1457;">Siswa Perempuan</div>
                                <div class="fw-bold text-dark mt-1" style="font-size: 26px; line-height: 1.1;"><?= number_format($totalSiswaP ?? 0, 0, ',', '.') ?> <span class="fs-6 fw-normal text-secondary">Siswa</span></div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: rgba(194, 24, 91, 0.15); color: #c2185b;">
                                <i class="fas fa-female fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm h-100 student-stat-card" style="background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-left: 5px solid #2e7d32 !important;">
                        <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-uppercase fw-bold text-success" style="font-size: 11px; letter-spacing: 0.5px;">Total Keseluruhan</div>
                                <div class="fw-bold text-dark mt-1" style="font-size: 26px; line-height: 1.1;"><?= number_format($totalSiswa ?? 0, 0, ',', '.') ?> <span class="fs-6 fw-normal text-secondary">Siswa</span></div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: rgba(46, 125, 50, 0.15); color: #2e7d32;">
                                <i class="fas fa-users fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================== -->
            <!-- BAGIAN 1: REKAPITULASI ABSENSI -->
            <!-- ============================================== -->
            <div class="section-title">1. Laporan Kehadiran</div>
            
            <?php if ($hariEfektif == 0): ?>
                <div class="alert alert-warning text-center p-4">
                    <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                    <h6>Data Hari Efektif Kosong</h6>
                    <p class="small mb-0">Persentase Absensi tidak dapat dihitung. Silakan isi jumlah <strong>Hari Efektif</strong> melalui panel di atas terlebih dahulu.</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 150px;">Nama Kelas</th>
                            <th rowspan="2">Hadir</th>
                            <th colspan="2">Sakit</th>
                            <th colspan="2">Ijin</th>
                            <th colspan="2">Alpa</th>
                            <th rowspan="2">Terlambat</th>
                            <th rowspan="2" colspan="2">Kehadiran / Tingkat</th>
                        </tr>
                        <tr>
                            <th style="width: 65px;">%</th>
                            <th style="width: 50px;">Jml</th>
                            <th style="width: 65px;">%</th>
                            <th style="width: 50px;">Jml</th>
                            <th style="width: 65px;">%</th>
                            <th style="width: 50px;">Jml</th>
                        </tr>
                    </thead>
                    <tbody>
        <?php 
            $currentTingkat = '';
            if (!empty($rekapAbsensi)):
            foreach ($rekapAbsensi as $rs): 
        ?>
            <tr>
                <td class="col-kelas"><?= esc($rs['rombel_name']) ?></td>
                <td><?= number_format(round($rs['persen_h']), 0, ',', '.') ?>%</td>
                <td><?= number_format(round($rs['persen_s']), 0, ',', '.') ?>%</td>
                <td class="fw-bold"><?= $rs['jumlah_s'] ?? 0 ?></td>
                <td><?= number_format(round($rs['persen_i']), 0, ',', '.') ?>%</td>
                <td class="fw-bold"><?= $rs['jumlah_i'] ?? 0 ?></td>
                <td><?= number_format(round($rs['persen_a']), 0, ',', '.') ?>%</td>
                <td class="fw-bold"><?= $rs['jumlah_a'] ?? 0 ?></td>
                <td><?= number_format(round($rs['persen_t']), 0, ',', '.') ?>%</td>
                
                <?php if ($rs['tingkat'] !== $currentTingkat): ?>
                    <?php 
                        $rowspan = $tingkatCounts[$rs['tingkat']];
                        $targetTingkat = $rekapTingkat[$rs['tingkat']]['target'];
                        $persenTingkat = $targetTingkat > 0 ? ($rekapTingkat[$rs['tingkat']]['h'] / $targetTingkat) * 100 : 0;
                    ?>
                    <td rowspan="<?= $rowspan ?>" style="font-weight: bold; background-color: #f8f9fa;">
                        <?= number_format(round($persenTingkat), 0, ',', '.') ?>%
                    </td>
                    <td rowspan="<?= $rowspan ?>" style="background-color: #f8f9fa;">
                        Kelas <?= esc($rs['tingkat']) ?>
                    </td>
                    <?php $currentTingkat = $rs['tingkat']; ?>
                <?php endif; ?>
            </tr>
        <?php 
            endforeach; 
            else: 
        ?>
            <tr><td colspan="11" class="text-center py-4">Data absensi belum tersedia</td></tr>
        <?php endif; ?>
        
        <!-- Rata-rata Total Absensi -->
        <?php if (!empty($rekapAbsensi)): ?>
        <tr>
            <td class="col-rata py-2">Rata-rata / Total</td>
            <td class="bg-tosca"><?= number_format(round($avg_h ?? 0), 0, ',', '.') ?>%</td>
            <td class="bg-tosca"><?= number_format(round($avg_s ?? 0), 0, ',', '.') ?>%</td>
            <td class="bg-tosca"><?= $totalSemuaS ?? 0 ?></td>
            <td class="bg-tosca"><?= number_format(round($avg_i ?? 0), 0, ',', '.') ?>%</td>
            <td class="bg-tosca"><?= $totalSemuaI ?? 0 ?></td>
            <td class="bg-tosca"><?= number_format(round($avg_a ?? 0), 0, ',', '.') ?>%</td>
            <td class="bg-tosca"><?= $totalSemuaA ?? 0 ?></td>
            <td class="bg-tosca"><?= number_format(round($avg_t ?? 0), 0, ',', '.') ?>%</td>
            <td colspan="2" class="bg-tosca"><?= number_format(round($avg_h ?? 0), 0, ',', '.') ?>%</td>
        </tr>
        <?php endif; ?>
        <tr>
            <td colspan="11" class="bg-secondary text-white font-weight-bold py-2" style="text-align: center; letter-spacing: 1px;">
                <?php 
                    if ($tipe_filter == 'semester') {
                        echo "TOTAL HARI EFEKTIF SEMESTER " . strtoupper($semester) . ": " . $hariEfektif . " HARI";
                    } else {
                        echo "HARI EFEKTIF BULAN " . strtoupper($namaBulan[$bulan]) . " " . $tahun . ": " . $hariEfektif . " HARI";
                    }
                ?>
            </td>
        </tr>
    </tbody>
                </table>
            <?php endif; ?>

            <!-- ============================================== -->
            <!-- BAGIAN 2: REKAPITULASI KEPATUHAN -->
            <!-- ============================================== -->
            <div class="section-title">2. Laporan Kepatuhan</div>
            
            <div class="legenda-box">
                <strong class="d-block mb-2">Keterangan Indikator Kolom:</strong>
                <div class="row">
                    <div class="col-4"><ul><li><strong>1</strong> = Tdk berseragam sesuai jadwal</li><li><strong>2</strong> = Tdk beratribut lengkap</li></ul></div>
                    <div class="col-4"><ul><li><strong>3</strong> = Tdk bersih diri (kuku, rambut)</li><li><strong>4</strong> = Terlambat hadir ke sekolah</li></ul></div>
                    <div class="col-4"><ul><li><strong>5</strong> = Melanggar peraturan kelas</li><li><strong>6</strong> = Melanggar tertib di masjid</li></ul></div>
                </div>
            </div>

            <table class="data-table table-kepatuhan">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th title="Seragam">1</th>
                        <th title="Atribut">2</th>
                        <th title="Bersih Diri">3</th>
                        <th title="Terlambat">4</th>
                        <th title="Aturan Kelas">5</th>
                        <th title="Masjid">6</th>
                        <th style="background-color: #d4abc9; width: 100px;">Total Kasus</th>
                        <th style="min-width: 250px;">Rincian Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapKepatuhan)):
                        foreach ($rekapKepatuhan as $rk): 
                            $totalKasusKelas = $rk['seragam'] + $rk['atribut'] + $rk['bersih_diri'] + $rk['terlambat'] + $rk['aturan_kelas'] + $rk['masjid'];
                            
                            $keteranganRaw = isset($rk['keterangan']) ? $rk['keterangan'] : '';
                            $arrKet = array_filter(array_map('trim', explode(',', $keteranganRaw)));
                            $countKet = array_count_values($arrKet);
                            
                            $hasilKet = [];
                            foreach($countKet as $teks => $jml) {
                                if ($jml > 1) { $hasilKet[] = $teks . " (<strong>" . $jml . "</strong>)"; } 
                                else { $hasilKet[] = $teks; }
                            }
                            $teksKeterangan = !empty($hasilKet) ? implode(', ', $hasilKet) : '-';
                    ?>
                        <tr>
                            <td class="col-kelas-kepatuhan"><?= esc($rk['rombel_name']) ?></td>
                            <td><?= $rk['seragam'] ?></td>
                            <td><?= $rk['atribut'] ?></td>
                            <td><?= $rk['bersih_diri'] ?></td>
                            <td><?= $rk['terlambat'] ?></td>
                            <td><?= $rk['aturan_kelas'] ?></td>
                            <td><?= $rk['masjid'] ?></td>
                            <td style="font-weight: bold; background-color: #fdf5f9;"><?= $totalKasusKelas ?></td>
                            <td class="text-start" style="font-size: 12px; line-height: 1.4;"><?= $teksKeterangan ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="9" class="text-center py-4">Data kepatuhan belum tersedia</td></tr>
                    <?php endif; ?>

                    <?php if (!empty($rekapKepatuhan)): ?>
                    <tr>
                        <td class="col-rata-kepatuhan py-2">Total Kasus</td>
                        <td class="bg-pink"><?= $total_sekolah_seragam ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_atribut ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_bersih ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_lambat ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_aturan ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_masjid ?? 0 ?></td>
                        <td class="bg-pink" style="font-size: 15px;"><?= $grand_total_kasus ?? 0 ?></td>
                        <td class="bg-pink"></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 3: REKAPITULASI SPIRITUAL -->
            <!-- ============================================== -->
            <div class="section-title">3. Laporan Aspek Spiritual (Akumulasi Insiden Peningkatan)</div>
            
            <div class="legenda-box">
                <strong class="d-block mb-2">Keterangan Indikator Kolom:</strong>
                <div class="row">
                    <div class="col-4"><ul><li><strong>1</strong> = Membiasakan Berdoa</li><li><strong>2</strong> = Kalimat Thoyibah</li><li><strong>3</strong> = Ibadah Shalat</li></ul></div>
                    <div class="col-4"><ul><li><strong>4</strong> = Membudayakan Salam</li><li><strong>5</strong> = Rasa Syukur</li></ul></div>
                    <div class="col-4"><ul><li><strong>6</strong> = Menjaga Lingkungan</li><li><strong>7</strong> = Toleransi Beragama</li></ul></div>
                </div>
            </div>

            <table class="data-table table-kepatuhan">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th title="Berdoa">1</th>
                        <th title="Kalimat Thoyibah">2</th>
                        <th title="Shalat">3</th>
                        <th title="Salam">4</th>
                        <th title="Rasa Syukur">5</th>
                        <th title="Lingkungan">6</th>
                        <th title="Toleransi">7</th>
                        <th style="background-color: #d4abc9; width: 100px;">Total Kasus</th>
                        <th style="min-width: 250px;">Rincian Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapSpiritual)):
                        foreach ($rekapSpiritual as $rs): 
                            $totalKasus = $rs['berdoa'] + $rs['kalimat_thoyibah'] + $rs['shalat'] + $rs['salam'] + $rs['syukur'] + $rs['lingkungan'] + $rs['toleransi'];
                            
                            $keteranganRaw = isset($rs['keterangan']) ? $rs['keterangan'] : '';
                            $arrKet = array_filter(array_map('trim', explode(',', $keteranganRaw)));
                            $countKet = array_count_values($arrKet);
                            
                            $hasilKet = [];
                            foreach($countKet as $teks => $jml) {
                                if ($jml > 1) { $hasilKet[] = $teks . " (<strong>" . $jml . "</strong>)"; } 
                                else { $hasilKet[] = $teks; }
                            }
                            $teksKeterangan = !empty($hasilKet) ? implode(', ', $hasilKet) : '-';
                    ?>
                        <tr>
                            <td class="col-kelas-kepatuhan"><?= esc($rs['rombel_name']) ?></td>
                            <td><?= $rs['berdoa'] ?></td>
                            <td><?= $rs['kalimat_thoyibah'] ?></td>
                            <td><?= $rs['shalat'] ?></td>
                            <td><?= $rs['salam'] ?></td>
                            <td><?= $rs['syukur'] ?></td>
                            <td><?= $rs['lingkungan'] ?></td>
                            <td><?= $rs['toleransi'] ?></td>
                            <td style="font-weight: bold; background-color: #fdf5f9;"><?= $totalKasus ?></td>
                            <td class="text-start" style="font-size: 12px; line-height: 1.4;"><?= $teksKeterangan ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="10" class="text-center py-4">Data spiritual belum tersedia</td></tr>
                    <?php endif; ?>

                    <?php if (!empty($rekapSpiritual)): ?>
                    <tr>
                        <td class="col-rata-kepatuhan py-2">Total Kasus</td>
                        <td class="bg-pink"><?= $total_sekolah_berdoa ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_kalimat ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_shalat ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_salam ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_syukur ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_lingkungan ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_toleransi ?? 0 ?></td>
                        <td class="bg-pink" style="font-size: 15px;"><?= $grand_total_spiritual ?? 0 ?></td>
                        <td class="bg-pink"></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 4: REKAPITULASI SOSIAL -->
            <!-- ============================================== -->
            <div class="section-title">4. Laporan Aspek Sosial</div>
            
            <div class="legenda-box">
                <strong class="d-block mb-2">Keterangan Indikator Kolom:</strong>
                <div class="row">
                    <div class="col-4"><ul><li><strong>1</strong> = Disiplin</li><li><strong>2</strong> = Jujur</li><li><strong>3</strong> = Percaya Diri</li></ul></div>
                    <div class="col-4"><ul><li><strong>4</strong> = Santun</li><li><strong>5</strong> = Kerjasama</li></ul></div>
                    <div class="col-4"><ul><li><strong>6</strong> = Tanggung Jawab</li><li><strong>7</strong> = Adil</li></ul></div>
                </div>
            </div>

            <table class="data-table table-kepatuhan">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th title="Disiplin">1</th>
                        <th title="Jujur">2</th>
                        <th title="Percaya Diri">3</th>
                        <th title="Santun">4</th>
                        <th title="Kerjasama">5</th>
                        <th title="Tanggung Jawab">6</th>
                        <th title="Adil">7</th>
                        <th style="background-color: #d4abc9; width: 100px;">Total Kasus</th>
                        <th style="min-width: 250px;">Rincian Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapSosial)):
                        foreach ($rekapSosial as $rso): 
                            $totalKasusSos = $rso['disiplin'] + $rso['jujur'] + $rso['percaya_diri'] + $rso['santun'] + $rso['kerjasama'] + $rso['tanggung_jawab'] + $rso['adil'];
                            
                            $keteranganRawSos = isset($rso['keterangan']) ? $rso['keterangan'] : '';
                            $arrKetSos = array_filter(array_map('trim', explode(',', $keteranganRawSos)));
                            $countKetSos = array_count_values($arrKetSos);
                            
                            $hasilKetSos = [];
                            foreach($countKetSos as $teksSos => $jmlSos) {
                                if ($jmlSos > 1) { $hasilKetSos[] = $teksSos . " (<strong>" . $jmlSos . "</strong>)"; } 
                                else { $hasilKetSos[] = $teksSos; }
                            }
                            $teksKeteranganSos = !empty($hasilKetSos) ? implode(', ', $hasilKetSos) : '-';
                    ?>
                        <tr>
                            <td class="col-kelas-kepatuhan"><?= esc($rso['rombel_name']) ?></td>
                            <td><?= $rso['disiplin'] ?></td>
                            <td><?= $rso['jujur'] ?></td>
                            <td><?= $rso['percaya_diri'] ?></td>
                            <td><?= $rso['santun'] ?></td>
                            <td><?= $rso['kerjasama'] ?></td>
                            <td><?= $rso['tanggung_jawab'] ?></td>
                            <td><?= $rso['adil'] ?></td>
                            <td style="font-weight: bold; background-color: #fdf5f9;"><?= $totalKasusSos ?></td>
                            <td class="text-start" style="font-size: 12px; line-height: 1.4;"><?= $teksKeteranganSos ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="10" class="text-center py-4">Data sosial belum tersedia</td></tr>
                    <?php endif; ?>

                    <?php if (!empty($rekapSosial)): ?>
                    <tr>
                        <td class="col-rata-kepatuhan py-2">Total Kasus</td>
                        <td class="bg-pink"><?= $total_sekolah_disiplin ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_jujur ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_percaya_diri ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_santun ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_kerjasama ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_tanggung_jawab ?? 0 ?></td>
                        <td class="bg-pink"><?= $total_sekolah_adil ?? 0 ?></td>
                        <td class="bg-pink" style="font-size: 15px;"><?= $grand_total_sosial ?? 0 ?></td>
                        <td class="bg-pink"></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 5: REKAPITULASI YAUMIYAH -->
            <!-- ============================================== -->
            <div class="section-title">5. Laporan Jurnal Yaumiyah</div>
            
            <?php if ($hariEfektif == 0): ?>
                <div class="alert alert-warning text-center p-3 small">
                    Isi data Hari Efektif terlebih dahulu untuk melihat persentase Yaumiyah.
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Nama Kelas</th>
                            <th>Dzuhur</th>
                            <th>Ashar</th>
                            <th>Ba'diah Dz</th>
                            <th>Dhuha</th>
                            <th>Tahajud</th>
                            <th>Tilawah</th>
                            <th>Infaq</th>
                            <th>Shaum</th>
                            <th>Literasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            if (!empty($rekapYaumiyah)):
                            foreach ($rekapYaumiyah as $ry): 
                        ?>
                            <tr>
                                <td class="col-kelas"><?= esc($ry['rombel_name']) ?></td>
                                <td><?= number_format(round($ry['p_dzuhur']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_ashar']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_bakdiah']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_duha']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_tahajud']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_tilawah']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_infaq']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_shaum']), 0, ',', '.') ?>%</td>
                                <td><?= number_format(round($ry['p_literasi']), 0, ',', '.') ?>%</td>
                            </tr>
                        <?php 
                            endforeach; 
                            else:
                        ?>
                            <tr><td colspan="10" class="text-center py-4">Data yaumiyah belum tersedia</td></tr>
                        <?php endif; ?>

                        <?php if (!empty($rekapYaumiyah)): ?>
                        <tr>
                            <td class="col-rata py-2">Rata-rata Sekolah</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['dzuhur']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['ashar']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['bakdiah']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['duha']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['tahajud']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['tilawah']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['infaq']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['shaum']), 0, ',', '.') ?>%</td>
                            <td class="bg-tosca"><?= number_format(round($rata_yaumiyah['literasi']), 0, ',', '.') ?>%</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- ============================================== -->
            <!-- BAGIAN 6: REKAPITULASI AL-QUR'AN -->
            <!-- ============================================== -->
            <div class="section-title">6. Laporan Perkembangan Al-Qur'an</div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th>Rata-rata Tahsin</th>
                        <th>Rata-rata Tahfidz</th>
                        <th>Rata-rata Kitabah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapQuran)):
                        foreach ($rekapQuran as $rq): 
                    ?>
                        <tr>
                            <td class="col-kelas"><?= esc($rq['rombel_name']) ?></td>
                            <td class="fw-bold"><?= $rq['avg_tahsin'] > 0 ? number_format(round($rq['avg_tahsin']), 0, ',', '.') : '-' ?></td>
                            <td class="fw-bold"><?= $rq['avg_tahfidz'] > 0 ? number_format(round($rq['avg_tahfidz']), 0, ',', '.') : '-' ?></td>
                            <td class="fw-bold"><?= $rq['avg_kitabah'] > 0 ? number_format(round($rq['avg_kitabah']), 0, ',', '.') : '-' ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="4" class="text-center py-4">Data penilaian Al-Qur'an belum tersedia</td></tr>
                    <?php endif; ?>

                    <?php if (!empty($rekapQuran)): ?>
                    <tr>
                        <td class="col-rata py-2">Rata-rata Sekolah</td>
                        <td class="bg-tosca" style="font-size: 14px;"><?= number_format(round($rata_quran_sekolah['tahsin']), 0, ',', '.') ?></td>
                        <td class="bg-tosca" style="font-size: 14px;"><?= number_format(round($rata_quran_sekolah['tahfidz']), 0, ',', '.') ?></td>
                        <td class="bg-tosca" style="font-size: 14px;"><?= number_format(round($rata_quran_sekolah['kitabah']), 0, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 7: REKAPITULASI PEMINATAN & PRAMUKA -->
            <!-- ============================================== -->
            <div class="section-title">7. Laporan Peminatan & Pramuka</div>
            <?php
                $bulatkanTeksNilai = function($val) {
                    if (empty($val) || $val === '-') return '-';
                    return preg_replace_callback('/\d+[.,]\d+/', function($m) {
                        return (string) round((float) str_replace(',', '.', $m[0]));
                    }, (string) $val);
                };
            ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th>Rata-rata Peminatan</th>
                        <th>Rata-rata Pramuka</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapPemPra)):
                        foreach ($rekapPemPra as $rp): 
                    ?>
                        <tr>
                            <td class="col-kelas"><?= esc($rp['rombel_name']) ?></td>
                            <td class="fw-bold"><?= $bulatkanTeksNilai($rp['peminatan']) ?></td>
                            <td class="fw-bold"><?= $bulatkanTeksNilai($rp['pramuka']) ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="3" class="text-center py-4">Data Peminatan & Pramuka belum tersedia</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 8: REKAPITULASI EKSTRAKURIKULER -->
            <!-- ============================================== -->
            <div class="section-title">8. Laporan Ekstrakurikuler</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Kelompok Eskul</th>
                        <th style="width: 250px;">Rata-rata Nilai / Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapEskul)):
                        foreach ($rekapEskul as $re): 
                    ?>
                        <tr>
                            <td class="col-kelas" style="background-color: #f8f9fa;"><?= esc($re['nama_kelompok']) ?></td>
                            <td class="fw-bold text-center"><?= $bulatkanTeksNilai($re['nilai']) ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="2" class="text-center py-4">Data Kelompok Eskul belum tersedia</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 9A: REKAPITULASI NILAI SUMATIF          -->
            <!-- ============================================== -->
            <div class="section-title">9. Laporan Capaian Nilai Sumatif (KKM 70)</div>
            
            <?php if ($tipe_filter == 'bulan' && in_array($bulan, ['06', '12'])): ?>
                <div class="alert alert-info text-center p-3 small">
                    Bulan <strong><?= $namaBulan[$bulan] ?></strong> merupakan periode pelaksanaan <strong>ASAS</strong>. Rekap nilai Sumatif tersedia untuk bulan Juli–November (Ganjil) dan Januari–Mei (Genap).
                </div>
            <?php else: ?>
                <table class="data-table table-sumatif">
                    <thead>
                        <tr>
                            <th class="col-kelas-sumatif">Kelas</th>
                            <th class="col-indikator">Indikator</th>
                            <?php foreach ($daftarMapel as $mapel): ?>
                                <th title="<?= esc($mapel['nama_mapel']) ?>"><?= esc($mapel['nama_singkat']) ?></th>
                            <?php endforeach; ?>
                            <th class="col-all-mapel" style="color: #0d47a1;">All Mapel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            if (!empty($rekapSumatif)):
                            foreach ($rekapSumatif as $rs): 
                                $all = $rs['all_mapel'] ?? ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                        ?>
                            <tr>
                                <td rowspan="4" class="col-kelas"><?= esc($rs['rombel_name']) ?></td>
                                <td class="text-start fw-bold" style="background-color: #f8f9fa;">Rata-rata</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rs['mapel_' . $mapel['id']];
                                ?>
                                    <td class="fw-bold <?= $d['avg'] > 0 ? '' : 'text-muted' ?>">
                                        <?= $d['avg'] > 0 ? number_format(round($d['avg']), 0, ',', '.') : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel">
                                    <?= $all['avg'] > 0 ? number_format(round($all['avg']), 0, ',', '.') : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-start" style="background-color: #f8f9fa;">% Tuntas</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rs['mapel_' . $mapel['id']];
                                ?>
                                    <td style="color: <?= $d['avg'] > 0 && $d['tuntas'] < 75 ? '#c62828' : '#2e7d32' ?>;">
                                        <?= $d['avg'] > 0 ? number_format(round($d['tuntas']), 0, ',', '.') . '%' : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel" style="color: <?= $all['avg'] > 0 && $all['tuntas'] < 75 ? '#c62828' : '#2e7d32' ?>;">
                                    <?= $all['avg'] > 0 ? number_format(round($all['tuntas']), 0, ',', '.') . '%' : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-start" style="background-color: #f8f9fa;">Terendah</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rs['mapel_' . $mapel['id']];
                                ?>
                                    <td><?= $d['min'] > 0 ? number_format(round($d['min']), 0, ',', '.') : '-' ?></td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel"><?= $all['min'] > 0 ? number_format(round($all['min']), 0, ',', '.') : '-' ?></td>
                            </tr>
                            <tr style="border-bottom: 2px solid #1976d2;">
                                <td class="text-start" style="background-color: #f8f9fa;">Tertinggi</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rs['mapel_' . $mapel['id']];
                                ?>
                                    <td><?= $d['max'] > 0 ? number_format(round($d['max']), 0, ',', '.') : '-' ?></td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel"><?= $all['max'] > 0 ? number_format(round($all['max']), 0, ',', '.') : '-' ?></td>
                            </tr>
                        <?php 
                            endforeach; 
                            else:
                        ?>
                            <tr><td colspan="<?= count($daftarMapel) + 3 ?>" class="text-center py-4">Data nilai sumatif belum tersedia</td></tr>
                        <?php endif; ?>

                        <?php if (!empty($rekapSumatif) && !empty($daftarMapel)): 
                            $allSek = $statAllMapelSekolah ?? ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                        ?>
                        <tr>
                            <td rowspan="4" class="col-rata text-center" style="text-align: center !important;">Rekap Sekolah</td>
                            <td class="bg-tosca text-start">Rata-rata</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $mapel_id = $mapel['id'];
                                $avgMapel = isset($rataSumatifMapel[$mapel_id]) && $rataSumatifMapel[$mapel_id]['count'] > 0 
                                    ? ($rataSumatifMapel[$mapel_id]['total'] / $rataSumatifMapel[$mapel_id]['count']) 
                                    : 0;
                            ?>
                                <td class="bg-tosca"><?= $avgMapel > 0 ? number_format(round($avgMapel), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['avg'] > 0 ? number_format(round($allSek['avg']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">% Tuntas</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statSumatifMapel[$mapel['id']] ?? ['persen_tuntas' => 0, 'max' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['max'] > 0 ? number_format(round($stat['persen_tuntas']), 0, ',', '.') . '%' : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['max'] > 0 ? number_format(round($allSek['tuntas']), 0, ',', '.') . '%' : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">Terendah</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statSumatifMapel[$mapel['id']] ?? ['min' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['min'] > 0 ? number_format(round($stat['min']), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['min'] > 0 ? number_format(round($allSek['min']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">Tertinggi</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statSumatifMapel[$mapel['id']] ?? ['max' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['max'] > 0 ? number_format(round($stat['max']), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['max'] > 0 ? number_format(round($allSek['max']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- ============================================== -->
            <!-- BAGIAN 9B: REKAPITULASI NILAI ASAS             -->
            <!-- ============================================== -->
            <?php if (!empty($tampilkanAsas)): ?>
                <div class="section-title">9B. Laporan Capaian Nilai ASAS - Asesmen Sumatif Akhir Semester (KKM 70)</div>
                <table class="data-table table-sumatif">
                    <thead>
                        <tr>
                            <th class="col-kelas-sumatif">Kelas</th>
                            <th class="col-indikator">Indikator</th>
                            <?php foreach ($daftarMapel as $mapel): ?>
                                <th title="<?= esc($mapel['nama_mapel']) ?>"><?= esc($mapel['nama_singkat']) ?></th>
                            <?php endforeach; ?>
                            <th class="col-all-mapel" style="color: #0d47a1;">All Mapel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            if (!empty($rekapAsas)):
                            foreach ($rekapAsas as $ra): 
                                $all = $ra['all_mapel'] ?? ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                        ?>
                            <tr>
                                <td rowspan="4" class="col-kelas"><?= esc($ra['rombel_name']) ?></td>
                                <td class="text-start fw-bold" style="background-color: #f8f9fa;">Rata-rata</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $ra['mapel_' . $mapel['id']];
                                ?>
                                    <td class="fw-bold <?= $d['avg'] > 0 ? '' : 'text-muted' ?>">
                                        <?= $d['avg'] > 0 ? number_format(round($d['avg']), 0, ',', '.') : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel">
                                    <?= $all['avg'] > 0 ? number_format(round($all['avg']), 0, ',', '.') : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-start" style="background-color: #f8f9fa;">% Tuntas</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $ra['mapel_' . $mapel['id']];
                                ?>
                                    <td style="color: <?= $d['avg'] > 0 && $d['tuntas'] < 75 ? '#c62828' : '#2e7d32' ?>;">
                                        <?= $d['avg'] > 0 ? number_format(round($d['tuntas']), 0, ',', '.') . '%' : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel" style="color: <?= $all['avg'] > 0 && $all['tuntas'] < 75 ? '#c62828' : '#2e7d32' ?>;">
                                    <?= $all['avg'] > 0 ? number_format(round($all['tuntas']), 0, ',', '.') . '%' : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-start" style="background-color: #f8f9fa;">Terendah</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $ra['mapel_' . $mapel['id']];
                                ?>
                                    <td><?= $d['min'] > 0 ? number_format(round($d['min']), 0, ',', '.') : '-' ?></td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel"><?= $all['min'] > 0 ? number_format(round($all['min']), 0, ',', '.') : '-' ?></td>
                            </tr>
                            <tr style="border-bottom: 2px solid #1976d2;">
                                <td class="text-start" style="background-color: #f8f9fa;">Tertinggi</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $ra['mapel_' . $mapel['id']];
                                ?>
                                    <td><?= $d['max'] > 0 ? number_format(round($d['max']), 0, ',', '.') : '-' ?></td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel"><?= $all['max'] > 0 ? number_format(round($all['max']), 0, ',', '.') : '-' ?></td>
                            </tr>
                        <?php 
                            endforeach; 
                            else:
                        ?>
                            <tr><td colspan="<?= count($daftarMapel) + 3 ?>" class="text-center py-4">Data nilai ASAS belum tersedia</td></tr>
                        <?php endif; ?>

                        <?php if (!empty($rekapAsas) && !empty($daftarMapel)): 
                            $allSek = $statAllAsasSekolah ?? ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                        ?>
                        <tr>
                            <td rowspan="4" class="col-rata text-center" style="text-align: center !important;">Rekap Sekolah</td>
                            <td class="bg-tosca text-start">Rata-rata</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $mapel_id = $mapel['id'];
                                $avgMapel = isset($rataAsasMapel[$mapel_id]) && $rataAsasMapel[$mapel_id]['count'] > 0 
                                    ? ($rataAsasMapel[$mapel_id]['total'] / $rataAsasMapel[$mapel_id]['count']) 
                                    : 0;
                            ?>
                                <td class="bg-tosca"><?= $avgMapel > 0 ? number_format(round($avgMapel), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['avg'] > 0 ? number_format(round($allSek['avg']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">% Tuntas</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statAsasMapel[$mapel['id']] ?? ['persen_tuntas' => 0, 'max' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['max'] > 0 ? number_format(round($stat['persen_tuntas']), 0, ',', '.') . '%' : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['max'] > 0 ? number_format(round($allSek['tuntas']), 0, ',', '.') . '%' : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">Terendah</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statAsasMapel[$mapel['id']] ?? ['min' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['min'] > 0 ? number_format(round($stat['min']), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['min'] > 0 ? number_format(round($allSek['min']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">Tertinggi</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statAsasMapel[$mapel['id']] ?? ['max' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['max'] > 0 ? number_format(round($stat['max']), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['max'] > 0 ? number_format(round($allSek['max']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- ============================================== -->
            <!-- BAGIAN 9C: REKAPITULASI NILAI RAPOR            -->
            <!-- ============================================== -->
            <?php if (!empty($tampilkanAsas)): ?>
                <div class="section-title">9C. Laporan Capaian Nilai Rapor - 70% Sumatif + 30% ASAS (KKM 70)</div>
                <table class="data-table table-sumatif">
                    <thead>
                        <tr>
                            <th class="col-kelas-sumatif">Kelas</th>
                            <th class="col-indikator">Indikator</th>
                            <?php foreach ($daftarMapel as $mapel): ?>
                                <th title="<?= esc($mapel['nama_mapel']) ?>"><?= esc($mapel['nama_singkat']) ?></th>
                            <?php endforeach; ?>
                            <th class="col-all-mapel" style="color: #0d47a1;">All Mapel</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                            if (!empty($rekapRapor)):
                            foreach ($rekapRapor as $rr): 
                                $all = $rr['all_mapel'] ?? ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                        ?>
                            <tr>
                                <td rowspan="4" class="col-kelas"><?= esc($rr['rombel_name']) ?></td>
                                <td class="text-start fw-bold" style="background-color: #f8f9fa;">Rata-rata</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rr['mapel_' . $mapel['id']];
                                ?>
                                    <td class="fw-bold <?= $d['avg'] > 0 ? '' : 'text-muted' ?>">
                                        <?= $d['avg'] > 0 ? number_format(round($d['avg']), 0, ',', '.') : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel">
                                    <?= $all['avg'] > 0 ? number_format(round($all['avg']), 0, ',', '.') : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-start" style="background-color: #f8f9fa;">% Tuntas</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rr['mapel_' . $mapel['id']];
                                ?>
                                    <td style="color: <?= $d['avg'] > 0 && $d['tuntas'] < 75 ? '#c62828' : '#2e7d32' ?>;">
                                        <?= $d['avg'] > 0 ? number_format(round($d['tuntas']), 0, ',', '.') . '%' : '-' ?>
                                    </td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel" style="color: <?= $all['avg'] > 0 && $all['tuntas'] < 75 ? '#c62828' : '#2e7d32' ?>;">
                                    <?= $all['avg'] > 0 ? number_format(round($all['tuntas']), 0, ',', '.') . '%' : '-' ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-start" style="background-color: #f8f9fa;">Terendah</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rr['mapel_' . $mapel['id']];
                                ?>
                                    <td><?= $d['min'] > 0 ? number_format(round($d['min']), 0, ',', '.') : '-' ?></td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel"><?= $all['min'] > 0 ? number_format(round($all['min']), 0, ',', '.') : '-' ?></td>
                            </tr>
                            <tr style="border-bottom: 2px solid #1976d2;">
                                <td class="text-start" style="background-color: #f8f9fa;">Tertinggi</td>
                                <?php foreach ($daftarMapel as $mapel): 
                                    $d = $rr['mapel_' . $mapel['id']];
                                ?>
                                    <td><?= $d['max'] > 0 ? number_format(round($d['max']), 0, ',', '.') : '-' ?></td>
                                <?php endforeach; ?>
                                <td class="col-all-mapel"><?= $all['max'] > 0 ? number_format(round($all['max']), 0, ',', '.') : '-' ?></td>
                            </tr>
                        <?php 
                            endforeach; 
                            else:
                        ?>
                            <tr><td colspan="<?= count($daftarMapel) + 3 ?>" class="text-center py-4">Data nilai rapor belum tersedia</td></tr>
                        <?php endif; ?>

                        <?php if (!empty($rekapRapor) && !empty($daftarMapel)): 
                            $allSek = $statAllRaporSekolah ?? ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                        ?>
                        <tr>
                            <td rowspan="4" class="col-rata text-center" style="text-align: center !important;">Rekap Sekolah</td>
                            <td class="bg-tosca text-start">Rata-rata</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $mapel_id = $mapel['id'];
                                $avgMapel = isset($rataRaporMapel[$mapel_id]) && $rataRaporMapel[$mapel_id]['count'] > 0 
                                    ? ($rataRaporMapel[$mapel_id]['total'] / $rataRaporMapel[$mapel_id]['count']) 
                                    : 0;
                            ?>
                                <td class="bg-tosca"><?= $avgMapel > 0 ? number_format(round($avgMapel), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['avg'] > 0 ? number_format(round($allSek['avg']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">% Tuntas</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statRaporMapel[$mapel['id']] ?? ['persen_tuntas' => 0, 'max' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['max'] > 0 ? number_format(round($stat['persen_tuntas']), 0, ',', '.') . '%' : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['max'] > 0 ? number_format(round($allSek['tuntas']), 0, ',', '.') . '%' : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">Terendah</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statRaporMapel[$mapel['id']] ?? ['min' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['min'] > 0 ? number_format(round($stat['min']), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['min'] > 0 ? number_format(round($allSek['min']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="bg-tosca text-start">Tertinggi</td>
                            <?php foreach ($daftarMapel as $mapel): 
                                $stat = $statRaporMapel[$mapel['id']] ?? ['max' => 0];
                            ?>
                                <td class="bg-tosca"><?= $stat['max'] > 0 ? number_format(round($stat['max']), 0, ',', '.') : '-' ?></td>
                            <?php endforeach; ?>
                            <td class="bg-tosca" style="border-left: 2px solid #1976d2 !important;"><?= $allSek['max'] > 0 ? number_format(round($allSek['max']), 0, ',', '.') : '-' ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <!-- ============================================== -->
            <!-- BAGIAN 10: REKAPITULASI ANEKDOT -->
            <!-- ============================================== -->
            <div class="section-title">10. Laporan Catatan Khusus Anekdot</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th style="width: 150px;">Total Catatan</th>
                        <th style="min-width: 250px;">Rincian Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapAnekdot)):
                        foreach ($rekapAnekdot as $ra): 
                            $ketRawAnekdot = isset($ra['keterangan']) ? $ra['keterangan'] : '';
                            $arrKetAnekdot = array_filter(array_map('trim', explode(',', $ketRawAnekdot)));
                            $countKetAnekdot = array_count_values($arrKetAnekdot);
                            
                            $hasilKetAnekdot = [];
                            foreach($countKetAnekdot as $teks => $jml) {
                                if ($jml > 1) { $hasilKetAnekdot[] = $teks . " (<strong>" . $jml . "</strong>)"; } 
                                else { $hasilKetAnekdot[] = $teks; }
                            }
                            $teksAnekdot = !empty($hasilKetAnekdot) ? implode(', ', $hasilKetAnekdot) : '-';
                    ?>
                        <tr>
                            <td class="col-kelas"><?= esc($ra['rombel_name']) ?></td>
                            <td class="fw-bold" style="font-size: 14px;"><?= $ra['total'] ?></td>
                            <td class="text-start" style="font-size: 12px; line-height: 1.4;"><?= $teksAnekdot ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="3" class="text-center py-4">Data anekdot belum tersedia</td></tr>
                    <?php endif; ?>

                    <?php if (!empty($rekapAnekdot)): ?>
                    <tr>
                        <td class="col-rata py-2">Total Kasus</td>
                        <td class="bg-tosca" style="font-size: 15px;"><?= $total_sekolah_anekdot ?? 0 ?></td>
                        <td class="bg-tosca"></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- ============================================== -->
            <!-- BAGIAN 11: REKAPITULASI PRESTASI -->
            <!-- ============================================== -->
            <div class="section-title">11. Laporan Prestasi Siswa</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Nama Kelas</th>
                        <th style="width: 150px;">Total Prestasi</th>
                        <th style="min-width: 250px;">Rincian Prestasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        if (!empty($rekapPrestasi)):
                        foreach ($rekapPrestasi as $rp): 
                            $ketRawPrestasi = isset($rp['keterangan']) ? $rp['keterangan'] : '';
                            $arrKetPrestasi = array_filter(array_map('trim', explode(',', $ketRawPrestasi)));
                            $countKetPrestasi = array_count_values($arrKetPrestasi);
                            
                            $hasilKetPrestasi = [];
                            foreach($countKetPrestasi as $teks => $jml) {
                                if ($jml > 1) { $hasilKetPrestasi[] = $teks . " (<strong>" . $jml . "</strong>)"; } 
                                else { $hasilKetPrestasi[] = $teks; }
                            }
                            $teksPrestasi = !empty($hasilKetPrestasi) ? implode(', ', $hasilKetPrestasi) : '-';
                    ?>
                        <tr>
                            <td class="col-kelas"><?= esc($rp['rombel_name']) ?></td>
                            <td class="fw-bold" style="font-size: 14px;"><?= $rp['total'] ?></td>
                            <td class="text-start" style="font-size: 12px; line-height: 1.4;"><?= $teksPrestasi ?></td>
                        </tr>
                    <?php 
                        endforeach; 
                        else:
                    ?>
                        <tr><td colspan="3" class="text-center py-4">Data prestasi belum tersedia</td></tr>
                    <?php endif; ?>

                    <?php if (!empty($rekapPrestasi)): ?>
                    <tr>
                        <td class="col-rata py-2">Total Capaian</td>
                        <td class="bg-tosca" style="font-size: 15px;"><?= $total_sekolah_prestasi ?? 0 ?></td>
                        <td class="bg-tosca"></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleFilter() {
            var tipe = document.getElementById('tipe_filter').value;
            if (tipe === 'semester') {
                document.getElementById('box_bulan').style.display = 'none';
                document.getElementById('box_semester').style.display = 'block';
            } else {
                document.getElementById('box_bulan').style.display = 'block';
                document.getElementById('box_semester').style.display = 'none';
            }
        }

        function submitFilter() {
            document.getElementById('form_filter_laporan').submit();
        }

        function handleTipeChange() {
            toggleFilter();
            submitFilter();
        }

        async function updateHariInput() {
            const selectBulan = document.getElementById('input_bulan').value;
            const selectTahun = document.getElementById('input_tahun').value;
            const inputHari = document.getElementById('input_jumlah_hari');
            const urlApi = document.getElementById('form_set_hari').getAttribute('data-url');
            
            inputHari.placeholder = "...";
            inputHari.value = "";
            
            try {
                const response = await fetch(`${urlApi}?bulan=${selectBulan}&tahun=${selectTahun}`);
                const data = await response.json();
                inputHari.value = data.jumlah_hari;
                inputHari.placeholder = "Jml Hari";
            } catch (error) {
                console.error('Gagal mengambil data:', error);
                inputHari.placeholder = "Jml Hari";
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            toggleFilter();
            updateHariInput();
        });
    </script>
</body>
</html>