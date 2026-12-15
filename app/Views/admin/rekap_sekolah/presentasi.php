<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SiKuMi - Presentasi Laporan Sekolah</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --primary-navy: #0d47a1;
            --accent-blue: #1976d2;
            --accent-gold: #ff9f00;
            --bg-slate: #eef2f6;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-slate);
            color: #1e293b;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .pres-toolbar {
            background: #ffffff;
            border-bottom: 1px solid #cbd5e1;
            padding: 8px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 100;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }
        .pres-brand {
            font-weight: 800;
            color: var(--primary-navy);
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .slide-stage {
            flex: 1;
            padding: 18px 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .slide-card {
            display: none;
            width: 100%;
            max-width: 1320px;
            height: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(13, 71, 161, 0.10);
            border-top: 6px solid var(--accent-blue);
            padding: 24px 32px;
            flex-direction: column;
            animation: fadeSlide 0.25s ease-out;
        }
        .slide-card.active {
            display: flex;
        }
        @keyframes fadeSlide {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .slide-cover {
            background: linear-gradient(135deg, #0d47a1 0%, #1565c0 60%, #1e88e5 100%);
            color: #ffffff;
            border-top: none;
            justify-content: space-between;
        }
        .kpi-box {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 12px;
            padding: 16px;
            backdrop-filter: blur(6px);
        }
        .kpi-box .kpi-val {
            font-size: 28px;
            font-weight: 800;
            color: #ffca28;
        }

        .slide-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .slide-header h4 {
            margin: 0;
            font-weight: 800;
            color: var(--primary-navy);
            font-size: 20px;
        }
        .slide-badge {
            background: #e3f2fd;
            color: var(--primary-navy);
            font-weight: 700;
            font-size: 12px;
            padding: 5px 12px;
            border-radius: 20px;
        }

        .slide-body {
            flex: 1;
            display: flex;
            gap: 20px;
            min-height: 0;
        }
        .chart-panel {
            flex: 1;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        .chart-title {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 8px;
            text-align: center;
        }
        .chart-canvas-wrap {
            flex: 1;
            position: relative;
            min-height: 0;
        }
        .side-summary {
            width: 290px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            overflow-y: auto;
        }
        .stat-pill {
            background: #f1f5f9;
            border-left: 4px solid var(--accent-blue);
            padding: 10px 14px;
            border-radius: 8px;
        }
        .stat-pill.pink { border-left-color: #c2185b; background: #fdf2f8; }
        .stat-pill.gold { border-left-color: #f59e0b; background: #fffbeb; }
        .stat-pill.green { border-left-color: #16a34a; background: #f0fdf4; }

        .pres-footer {
            background: #ffffff;
            border-top: 1px solid #cbd5e1;
            padding: 8px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .progress-track {
            flex: 1;
            max-width: 400px;
            height: 6px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin: 0 20px;
        }
        .progress-fill {
            height: 100%;
            background: var(--accent-blue);
            width: 10%;
            transition: width 0.25s ease;
        }
    </style>
</head>
<body>

    <div id="chart-payload" data-json="<?= esc($chartPayloadJson, 'attr') ?>" style="display: none;"></div>

    <!-- TOP TOOLBAR -->
    <div class="pres-toolbar">
        <div class="pres-brand">
            <i class="fas fa-chart-pie text-warning fs-5"></i>
            <span>SiKuMi Presentation Mode</span>
            <span class="badge bg-primary ms-2"><?= esc($periodeTeks) ?></span>
        </div>

        <!-- Mini Filter Periode -->
        <form id="presFilterForm" action="<?= base_url('admin/rekap-sekolah/presentasi') ?>" method="GET" class="d-flex align-items-center gap-2">
            <select name="tipe_filter" id="tipe_filter" class="form-select form-select-sm" style="width: 120px;" onchange="handleFilterChange()">
                <option value="bulan" <?= $tipe_filter == 'bulan' ? 'selected' : '' ?>>Bulanan</option>
                <option value="semester" <?= $tipe_filter == 'semester' ? 'selected' : '' ?>>Semesteran</option>
            </select>

            <select name="bulan" id="box_bulan" class="form-select form-select-sm" style="width: 115px; <?= $tipe_filter == 'semester' ? 'display:none;' : '' ?>" onchange="this.form.submit()">
                <?php foreach ($namaBulan as $angka => $nama): ?>
                    <option value="<?= $angka ?>" <?= $bulan == $angka ? 'selected' : '' ?>><?= $nama ?></option>
                <?php endforeach; ?>
            </select>

            <select name="semester" id="box_semester" class="form-select form-select-sm" style="width: 135px; <?= $tipe_filter == 'semester' ? '' : 'display:none;' ?>" onchange="this.form.submit()">
                <option value="ganjil" <?= $semester == 'ganjil' ? 'selected' : '' ?>>Ganjil (Jul-Des)</option>
                <option value="genap" <?= $semester == 'genap' ? 'selected' : '' ?>>Genap (Jan-Jun)</option>
            </select>

            <select name="tahun" class="form-select form-select-sm" style="width: 85px;" onchange="this.form.submit()">
                <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                    <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </form>

        <div class="d-flex align-items-center gap-2">
            <button onclick="toggleFullscreen()" class="btn btn-outline-dark btn-sm fw-bold" title="Layar Penuh">
                <i class="fas fa-expand"></i> Fullscreen
            </button>
            <a href="<?= base_url('admin/rekap-sekolah?' . http_build_query(['tipe_filter' => $tipe_filter, 'bulan' => $bulan, 'semester' => $semester, 'tahun' => $tahun])) ?>" class="btn btn-primary btn-sm fw-bold">
                <i class="fas fa-table me-1"></i> Mode Tabel
            </a>
        </div>
    </div>

    <!-- SLIDE STAGE -->
    <div class="slide-stage">

        <!-- SLIDE 1: COVER & KPI UTAMA -->
        <div class="slide-card slide-cover active">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= base_url('assets/img/logo_kaldik1.png') ?>" alt="Logo Yayasan" style="height: 68px; background: #fff; padding: 6px; border-radius: 10px;">
                    <img src="<?= base_url('assets/img/logo_kaldik2.png') ?>" alt="Logo MTs" style="height: 68px; background: #fff; padding: 6px; border-radius: 10px;">
                </div>
                <span class="badge bg-warning text-dark px-3 py-2 fs-6 fw-bold">
                    <i class="fas fa-calendar-alt me-1"></i> Hari Efektif: <?= $hariEfektif ?> Hari
                </span>
            </div>

           <div class="my-auto">
                <p class="text-uppercase fw-bold mb-1" style="letter-spacing: 2px; color: #90caf9;">Evaluasi Kurikulum & Kesiswaan</p>
                <h1 class="display-5 fw-bold mb-2">LAPORAN REKAPITULASI SEKOLAH</h1>
                <h3 class="fw-semibold mb-3" style="color: #e3f2fd;">MTs INFORMATIKA MIMHA &bull; <?= esc($periodeTeks) ?></h3>

                <!-- Card Jumlah Siswa di Cover -->
                <div class="row g-3 mt-1" style="max-width: 720px;">
                    <div class="col-4">
                        <div class="kpi-box py-2 px-3 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-uppercase opacity-75" style="font-size: 11px;">Laki-Laki</div>
                                <div class="fs-4 fw-bold text-white"><?= number_format($totalSiswaL ?? 0, 0, ',', '.') ?></div>
                            </div>
                            <i class="fas fa-male fs-3 opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="kpi-box py-2 px-3 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="small text-uppercase opacity-75" style="font-size: 11px;">Perempuan</div>
                                <div class="fs-4 fw-bold text-white"><?= number_format($totalSiswaP ?? 0, 0, ',', '.') ?></div>
                            </div>
                            <i class="fas fa-female fs-3 opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="kpi-box py-2 px-3 d-flex align-items-center justify-content-between" style="background: rgba(255, 202, 40, 0.22); border-color: rgba(255, 202, 40, 0.5);">
                            <div>
                                <div class="small text-uppercase fw-bold" style="font-size: 11px; color: #ffca28;">Total Siswa</div>
                                <div class="fs-4 fw-bold" style="color: #ffca28;"><?= number_format($totalSiswa ?? 0, 0, ',', '.') ?></div>
                            </div>
                            <i class="fas fa-users fs-3" style="color: #ffca28; opacity: 0.8;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-3">
                    <div class="kpi-box">
                        <div class="small text-uppercase opacity-75">Rata-rata Kehadiran</div>
                        <div class="kpi-val"><?= round($avg_h ?? 0) ?>%</div>
                        <div class="small">Sakit: <?= $totalSemuaS ?? 0 ?> | Ijin: <?= $totalSemuaI ?? 0 ?> | Alpa: <?= $totalSemuaA ?? 0 ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-box">
                        <div class="small text-uppercase opacity-75">Insiden Kepatuhan</div>
                        <div class="kpi-val"><?= $grand_total_kasus ?? 0 ?> <span class="fs-6 fw-normal">Kasus</span></div>
                        <div class="small">Spiritual: <?= $grand_total_spiritual ?? 0 ?> | Sosial: <?= $grand_total_sosial ?? 0 ?></div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-box">
                        <div class="small text-uppercase opacity-75">Rata-rata Sumatif / ASAS</div>
                        <div class="kpi-val">
                            <?= round($statAllMapelSekolah['avg'] ?? 0) ?>
                            <?php if (!empty($tampilkanAsas)): ?>
                                <span class="fs-5 text-white">/ <?= round($statAllAsasSekolah['avg'] ?? 0) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small">Ketuntasan KKM 70: <?= round($statAllMapelSekolah['tuntas'] ?? 0) ?>%</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="kpi-box">
                        <div class="small text-uppercase opacity-75">Capaian Prestasi Siswa</div>
                        <div class="kpi-val"><?= $total_sekolah_prestasi ?? 0 ?> <span class="fs-6 fw-normal">Prestasi</span></div>
                        <div class="small">Catatan Anekdot: <?= $total_sekolah_anekdot ?? 0 ?> kejadian</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 2: KEHADIRAN SISWA -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-user-check me-2 text-primary"></i>1. Laporan Kehadiran Siswa</h4>
                <span class="slide-badge">Hari Efektif: <?= $hariEfektif ?> Hari</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel">
                    <div class="chart-title">Persentase Kehadiran & Ketidakhadiran per Kelas (%)</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartAbsensi"></canvas>
                    </div>
                </div>
                <div class="side-summary">
                    <div class="stat-pill" style="background: #eff6ff; border-left-color: #1d4ed8;">
                        <div class="small text-muted fw-bold mb-1"><i class="fas fa-users text-primary me-1"></i> Data Jumlah Siswa</div>
                        <div class="d-flex justify-content-between align-items-center text-center mt-2">
                            <div class="px-2 py-1 rounded bg-white border flex-fill me-1">
                                <div style="font-size: 10px;" class="text-muted fw-bold">LAKI-LAKI</div>
                                <div class="fw-bold text-primary fs-6"><?= number_format($totalSiswaL ?? 0, 0, ',', '.') ?></div>
                            </div>
                            <div class="px-2 py-1 rounded bg-white border flex-fill mx-1">
                                <div style="font-size: 10px;" class="text-muted fw-bold">PEREMPUAN</div>
                                <div class="fw-bold fs-6" style="color: #c2185b;"><?= number_format($totalSiswaP ?? 0, 0, ',', '.') ?></div>
                            </div>
                            <div class="px-2 py-1 rounded bg-primary text-white flex-fill ms-1">
                                <div style="font-size: 10px;" class="fw-bold opacity-75">TOTAL</div>
                                <div class="fw-bold fs-6"><?= number_format($totalSiswa ?? 0, 0, ',', '.') ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-pill">
                        <div class="small text-muted fw-bold">Rata-rata Hadir Sekolah</div>
                        <div class="fs-3 fw-bold text-primary"><?= round($avg_h ?? 0) ?>%</div>
                    </div>
                    <div class="stat-pill gold">
                        <div class="small text-muted fw-bold">Total Kejadian Absen</div>
                        <div class="small mt-1">
                            Sakit: <strong><?= $totalSemuaS ?? 0 ?></strong> (<?= round($avg_s ?? 0) ?>%)<br>
                            Ijin: <strong><?= $totalSemuaI ?? 0 ?></strong> (<?= round($avg_i ?? 0) ?>%)<br>
                            Alpa: <strong><?= $totalSemuaA ?? 0 ?></strong> (<?= round($avg_a ?? 0) ?>%)<br>
                            Terlambat: <strong><?= round($avg_t ?? 0) ?>%</strong>
                        </div>
                    </div>
                    <div class="stat-pill green">
                        <div class="small text-muted fw-bold mb-1">Kehadiran per Tingkat</div>
                        <?php foreach ($rekapTingkat as $tkt => $valT): ?>
                            <div class="d-flex justify-content-between small border-bottom py-1">
                                <span>Kelas <?= esc($tkt) ?></span>
                                <strong><?= $valT['target'] > 0 ? round(($valT['h'] / $valT['target']) * 100) : 0 ?>%</strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 3: KEPATUHAN SISWA -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-shield-alt me-2 text-danger"></i>2. Laporan Kepatuhan & Kedisiplinan</h4>
                <span class="slide-badge bg-danger-subtle text-danger">Total: <?= $grand_total_kasus ?? 0 ?> Kasus</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel">
                    <div class="chart-title">Total Insiden Pelanggaran per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartKepatuhanKelas"></canvas>
                    </div>
                </div>
                <div class="chart-panel">
                    <div class="chart-title">Distribusi Berdasarkan 6 Indikator Kepatuhan</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartKepatuhanIndikator"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 4: SPIRITUAL & SOSIAL -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-hands-helping me-2 text-primary"></i>3 & 4. Laporan Aspek Spiritual dan Sosial</h4>
                <span class="slide-badge">Spiritual: <?= $grand_total_spiritual ?? 0 ?> | Sosial: <?= $grand_total_sosial ?? 0 ?></span>
            </div>
            <div class="slide-body">
                <div class="chart-panel">
                    <div class="chart-title">Akumulasi Catatan Aspek Spiritual per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartSpiritual"></canvas>
                    </div>
                </div>
                <div class="chart-panel">
                    <div class="chart-title">Akumulasi Catatan Aspek Sosial per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartSosial"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 5: JURNAL YAUMIYAH -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-mosque me-2 text-success"></i>5. Capaian Jurnal Yaumiyah Sekolah</h4>
                <span class="slide-badge bg-success-subtle text-success">Rata-rata 9 Amalan Harian & Mingguan</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel">
                    <div class="chart-title">Persentase Capaian Rata-rata Sekolah (%)</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartYaumiyah"></canvas>
                    </div>
                </div>
                <div class="side-summary">
                    <div class="stat-pill green">
                        <div class="small fw-bold text-success mb-1">Ringkasan Capaian (%)</div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Dzuhur</span><strong><?= round($rata_yaumiyah['dzuhur'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Ashar</span><strong><?= round($rata_yaumiyah['ashar'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Ba'diah Dzuhur</span><strong><?= round($rata_yaumiyah['bakdiah'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Dhuha</span><strong><?= round($rata_yaumiyah['duha'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Tahajud</span><strong><?= round($rata_yaumiyah['tahajud'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Tilawah</span><strong><?= round($rata_yaumiyah['tilawah'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Infaq</span><strong><?= round($rata_yaumiyah['infaq'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small border-bottom py-1"><span>Shaum</span><strong><?= round($rata_yaumiyah['shaum'] ?? 0) ?>%</strong></div>
                        <div class="d-flex justify-content-between small py-1"><span>Literasi</span><strong><?= round($rata_yaumiyah['literasi'] ?? 0) ?>%</strong></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 6: PERKEMBANGAN AL-QUR'AN -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-book-open me-2 text-primary"></i>6. Perkembangan Al-Qur'an (Tahsin, Tahfidz, Kitabah)</h4>
                <span class="slide-badge">Rata-rata Sekolah: Tahsin <?= round($rata_quran_sekolah['tahsin'] ?? 0) ?> | Tahfidz <?= round($rata_quran_sekolah['tahfidz'] ?? 0) ?> | Kitabah <?= round($rata_quran_sekolah['kitabah'] ?? 0) ?></span>
            </div>
            <div class="slide-body">
                <div class="chart-panel">
                    <div class="chart-title">Perbandingan Rata-rata Nilai Al-Qur'an per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartQuran"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 7: PEMINATAN, PRAMUKA & EKSTRAKURIKULER -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-award me-2 text-warning"></i>7 & 8. Peminatan, Pramuka & Ekstrakurikuler</h4>
                <span class="slide-badge">Pengembangan Minat & Bakat</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel">
                    <div class="chart-title">Rata-rata Nilai Peminatan & Pramuka per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartPemPra"></canvas>
                    </div>
                </div>
                <div class="chart-panel">
                    <div class="chart-title">Rata-rata Nilai per Kelompok Ekstrakurikuler</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartEskul"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 8: CAPAIAN NILAI SUMATIF -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-graduation-cap me-2 text-primary"></i>9A. Capaian Nilai Sumatif (KKM 70)</h4>
                <span class="slide-badge">Rata-rata Sekolah: <?= round($statAllMapelSekolah['avg'] ?? 0) ?> | Ketuntasan: <?= round($statAllMapelSekolah['tuntas'] ?? 0) ?>%</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel" style="flex: 1.4;">
                    <div class="chart-title">Rata-rata Nilai & % Ketuntasan Sekolah per Mata Pelajaran</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartSumatifMapel"></canvas>
                    </div>
                </div>
                <div class="chart-panel" style="flex: 1;">
                    <div class="chart-title">Rata-rata All Mapel per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartSumatifKelas"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- SLIDE 9: CAPAIAN NILAI ASAS (MUNCUL SAAT PERIODE ASAS / SEMESTERAN) -->
        <?php if (!empty($tampilkanAsas)): ?>
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-file-signature me-2 text-primary"></i>9B. Capaian Nilai ASAS (KKM 70)</h4>
                <span class="slide-badge">Rata-rata Sekolah: <?= round($statAllAsasSekolah['avg'] ?? 0) ?> | Ketuntasan: <?= round($statAllAsasSekolah['tuntas'] ?? 0) ?>%</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel" style="flex: 1.4;">
                    <div class="chart-title">Rata-rata Nilai ASAS & % Ketuntasan Sekolah per Mata Pelajaran</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartAsasMapel"></canvas>
                    </div>
                </div>
                <div class="chart-panel" style="flex: 1;">
                    <div class="chart-title">Rata-rata All Mapel ASAS per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartAsasKelas"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- SLIDE 9C: CAPAIAN NILAI RAPOR (70% SUMATIF + 30% ASAS) -->
        <?php if (!empty($tampilkanAsas)): ?>
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-book-reader me-2 text-primary"></i>9C. Capaian Nilai Rapor (70% Sumatif + 30% ASAS)</h4>
                <span class="slide-badge">Rata-rata Sekolah: <?= round($statAllRaporSekolah['avg'] ?? 0) ?> | Ketuntasan: <?= round($statAllRaporSekolah['tuntas'] ?? 0) ?>%</span>
            </div>
            <div class="slide-body">
                <div class="chart-panel" style="flex: 1.4;">
                    <div class="chart-title">Rata-rata Nilai Rapor & % Ketuntasan Sekolah per Mata Pelajaran</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartRaporMapel"></canvas>
                    </div>
                </div>
                <div class="chart-panel" style="flex: 1;">
                    <div class="chart-title">Rata-rata All Mapel Rapor per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartRaporKelas"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- SLIDE 10: ANEKDOT & PRESTASI SISWA -->
        <div class="slide-card">
            <div class="slide-header">
                <h4><i class="fas fa-trophy me-2 text-warning"></i>10 & 11. Catatan Anekdot & Prestasi Siswa</h4>
                <span class="slide-badge bg-warning-subtle text-dark">Total Prestasi: <?= $total_sekolah_prestasi ?? 0 ?> | Anekdot: <?= $total_sekolah_anekdot ?? 0 ?></span>
            </div>
            <div class="slide-body">
                <div class="chart-panel" style="flex: 1.1;">
                    <div class="chart-title">Perbandingan Jumlah Catatan Anekdot vs Capaian Prestasi per Kelas</div>
                    <div class="chart-canvas-wrap">
                        <canvas id="chartAnekdotPrestasi"></canvas>
                    </div>
                </div>
                <div class="side-summary" style="width: 380px;">
                    <div class="stat-pill gold">
                        <div class="small fw-bold text-dark mb-2"><i class="fas fa-medal text-warning me-1"></i> Sorotan Prestasi Siswa</div>
                        <div style="max-height: 360px; overflow-y: auto; font-size: 12px;">
                            <?php if (($total_sekolah_prestasi ?? 0) > 0): ?>
                                <?php foreach ($rekapPrestasi as $rp): ?>
                                    <?php if (!empty($rp['keterangan'])): ?>
                                        <div class="mb-2 pb-1 border-bottom">
                                            <span class="badge bg-primary mb-1"><?= esc($rp['rombel_name']) ?> (<?= $rp['total'] ?>)</span>
                                            <div><?= esc($rp['keterangan']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted mb-0">Belum ada catatan prestasi pada periode ini.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- BOTTOM NAVIGATION BAR -->
    <div class="pres-footer">
        <button id="btnPrev" onclick="changeSlide(-1)" class="btn btn-outline-secondary btn-sm fw-bold px-3">
            <i class="fas fa-chevron-left me-1"></i> Sebelumnya
        </button>

        <div class="d-flex align-items-center flex-grow-1 justify-content-center">
            <span id="slideCounter" class="small fw-bold text-secondary">Slide 1 / 10</span>
            <div class="progress-track">
                <div id="progressFill" class="progress-fill"></div>
            </div>
            <span class="small text-muted d-none d-md-inline"><i class="fas fa-keyboard me-1"></i> Gunakan tombol panah &larr; &rarr;</span>
        </div>

        <button id="btnNext" onclick="changeSlide(1)" class="btn btn-primary btn-sm fw-bold px-3">
            Selanjutnya <i class="fas fa-chevron-right ms-1"></i>
        </button>
    </div>

    <script>
        const slides = document.querySelectorAll('.slide-card');
        let currentSlide = 0;

        function showSlide(index) {
            if (index < 0) index = 0;
            if (index >= slides.length) index = slides.length - 1;
            currentSlide = index;

            slides.forEach((s, i) => {
                s.classList.toggle('active', i === currentSlide);
            });

            document.getElementById('slideCounter').innerText = `Slide ${currentSlide + 1} / ${slides.length}`;
            document.getElementById('progressFill').style.width = `${((currentSlide + 1) / slides.length) * 100}%`;
            document.getElementById('btnPrev').disabled = currentSlide === 0;
            document.getElementById('btnNext').disabled = currentSlide === slides.length - 1;

            window.dispatchEvent(new Event('resize'));
        }

        function changeSlide(step) {
            showSlide(currentSlide + step);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowRight' || e.key === ' ') {
                e.preventDefault();
                changeSlide(1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                changeSlide(-1);
            }
        });

        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen();
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }

        function handleFilterChange() {
            const tipe = document.getElementById('tipe_filter').value;
            document.getElementById('box_bulan').style.display = tipe === 'semester' ? 'none' : 'block';
            document.getElementById('box_semester').style.display = tipe === 'semester' ? 'block' : 'none';
            document.getElementById('presFilterForm').submit();
        }

        const chartData = JSON.parse(document.getElementById('chart-payload').dataset.json || '{}');

        Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        Chart.defaults.font.size = 11;

        new Chart(document.getElementById('chartAbsensi'), {
            type: 'bar',
            data: {
                labels: chartData.kelasLabels,
                datasets: [
                    { label: 'Hadir (%)', data: chartData.absenH, backgroundColor: '#1976d2' },
                    { label: 'Sakit (%)', data: chartData.absenS, backgroundColor: '#f59e0b' },
                    { label: 'Ijin (%)', data: chartData.absenI, backgroundColor: '#0288d1' },
                    { label: 'Alpa (%)', data: chartData.absenA, backgroundColor: '#dc2626' },
                    { label: 'Terlambat (%)', data: chartData.absenT, backgroundColor: '#7c3aed' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        new Chart(document.getElementById('chartKepatuhanKelas'), {
            type: 'bar',
            data: {
                labels: chartData.kepLabels,
                datasets: [{ label: 'Total Kasus', data: chartData.kepTotal, backgroundColor: '#c2185b', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('chartKepatuhanIndikator'), {
            type: 'bar',
            data: {
                labels: ['Seragam', 'Atribut', 'Bersih Diri', 'Terlambat', 'Aturan Kelas', 'Tertib Masjid'],
                datasets: [{ label: 'Jumlah Insiden', data: chartData.kepIndikator, backgroundColor: '#880e4f', borderRadius: 6 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('chartSpiritual'), {
            type: 'bar',
            data: {
                labels: chartData.spiLabels,
                datasets: [{ label: 'Catatan Spiritual', data: chartData.spiTotal, backgroundColor: '#00897b', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('chartSosial'), {
            type: 'bar',
            data: {
                labels: chartData.sosLabels,
                datasets: [{ label: 'Catatan Sosial', data: chartData.sosTotal, backgroundColor: '#3949ab', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('chartYaumiyah'), {
            type: 'bar',
            data: {
                labels: ['Dzuhur', 'Ashar', "Ba'diah Dzuhur", 'Dhuha', 'Tahajud', 'Tilawah', 'Infaq', 'Shaum', 'Literasi'],
                datasets: [{ label: 'Capaian Sekolah (%)', data: chartData.yaumiyahVals, backgroundColor: '#16a34a', borderRadius: 6 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, max: 100 } } }
        });

        new Chart(document.getElementById('chartQuran'), {
            type: 'bar',
            data: {
                labels: chartData.quranLabels,
                datasets: [
                    { label: 'Tahsin', data: chartData.quranTahsin, backgroundColor: '#0284c7' },
                    { label: 'Tahfidz', data: chartData.quranTahfidz, backgroundColor: '#0d9488' },
                    { label: 'Kitabah', data: chartData.quranKitabah, backgroundColor: '#f59e0b' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        new Chart(document.getElementById('chartPemPra'), {
            type: 'bar',
            data: {
                labels: chartData.pemLabels,
                datasets: [
                    { label: 'Peminatan', data: chartData.pemVals, backgroundColor: '#2563eb' },
                    { label: 'Pramuka', data: chartData.praVals, backgroundColor: '#d97706' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        new Chart(document.getElementById('chartEskul'), {
            type: 'bar',
            data: {
                labels: chartData.eskulLabels,
                datasets: [{ label: 'Rata-rata Nilai', data: chartData.eskulVals, backgroundColor: '#7c3aed', borderRadius: 6 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, max: 100 } } }
        });

        new Chart(document.getElementById('chartSumatifMapel'), {
            type: 'bar',
            data: {
                labels: chartData.mapelLabels,
                datasets: [
                    { label: 'Rata-rata Nilai', data: chartData.sumatifMapelAvg, backgroundColor: '#0d47a1' },
                    { label: '% Tuntas (KKM 70)', data: chartData.sumatifMapelTuntas, backgroundColor: '#2e7d32' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        new Chart(document.getElementById('chartSumatifKelas'), {
            type: 'bar',
            data: {
                labels: chartData.sumatifKelasLabels,
                datasets: [{ label: 'Rata-rata All Mapel', data: chartData.sumatifKelasAvg, backgroundColor: '#ff9f00', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
        });

        if (chartData.tampilkanAsas && document.getElementById('chartAsasMapel')) {
            new Chart(document.getElementById('chartAsasMapel'), {
                type: 'bar',
                data: {
                    labels: chartData.mapelLabels,
                    datasets: [
                        { label: 'Rata-rata ASAS', data: chartData.asasMapelAvg, backgroundColor: '#1565c0' },
                        { label: '% Tuntas (KKM 70)', data: chartData.asasMapelTuntas, backgroundColor: '#16a34a' }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
            });

            new Chart(document.getElementById('chartAsasKelas'), {
                type: 'bar',
                data: {
                    labels: chartData.asasKelasLabels,
                    datasets: [{ label: 'Rata-rata All Mapel ASAS', data: chartData.asasKelasAvg, backgroundColor: '#f59e0b', borderRadius: 6 }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
            });
        }

        if (chartData.tampilkanAsas && document.getElementById('chartRaporMapel')) {
            new Chart(document.getElementById('chartRaporMapel'), {
                type: 'bar',
                data: {
                    labels: chartData.mapelLabels,
                    datasets: [
                        { label: 'Rata-rata Rapor', data: chartData.raporMapelAvg, backgroundColor: '#0d47a1' },
                        { label: '% Tuntas (KKM 70)', data: chartData.raporMapelTuntas, backgroundColor: '#16a34a' }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
            });

            new Chart(document.getElementById('chartRaporKelas'), {
                type: 'bar',
                data: {
                    labels: chartData.raporKelasLabels,
                    datasets: [{ label: 'Rata-rata All Mapel Rapor', data: chartData.raporKelasAvg, backgroundColor: '#ff9f00', borderRadius: 6 }]
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, max: 100 } } }
            });
        }

        new Chart(document.getElementById('chartAnekdotPrestasi'), {
            type: 'bar',
            data: {
                labels: chartData.kelasLabels,
                datasets: [
                    { label: 'Catatan Anekdot', data: chartData.anekdotTotal, backgroundColor: '#ef4444' },
                    { label: 'Capaian Prestasi', data: chartData.prestasiTotal, backgroundColor: '#eab308' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        showSlide(0);
    </script>
</body>
</html>