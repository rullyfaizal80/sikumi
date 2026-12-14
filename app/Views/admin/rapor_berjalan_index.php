<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- REVISI: Mengubah viewport agar tampil utuh (seperti PDF) dan bisa di-zoom di HP -->
    <meta name="viewport" content="width=960, user-scalable=yes">
    <title>Rapor Berjalan - Panel Admin</title>
    
    <!-- CSS & Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    
    <style>
        /* REVISI: Mengunci ukuran body agar tidak menyusut dan tata letak tidak hancur di HP */
        body { background-color: #f4f7f6; font-family: 'Open Sans', sans-serif; color: #333; min-width: 960px; overflow-x: auto; }
        
        /* ======================== CSS FILTER FORM ======================== */
        /* REVISI: Lebar dikunci ke 900px dan ditengahkan agar sejajar persis dengan rapor */
        .filter-container { width: 900px; margin: 2vh auto; }
        .card-custom { border: none; border-radius: 10px; box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05); }
        .card-header-custom { background: linear-gradient(135deg, #0d47a1 0%, #1976d2 100%); color: white; border-radius: 10px 10px 0 0 !important; padding: 10px 15px; }
        .form-label { font-weight: 600; color: #2c3e50; font-size: 13px; margin-bottom: 0; }
        
        /* ======================== CSS LAPORAN/RAPOR ======================== */
        /* REVISI: Rapor wrapper dikunci ke 960px agar sejajar dengan layar */
        .rapor-wrapper { background-color: #e3f2fd; padding: 30px; border-radius: 10px; width: 960px; margin: 0 auto 50px auto; }
        .rapor-container { max-width: 900px; margin: 0 auto; background: #ffffff; padding: 45px 50px; box-shadow: 0 10px 25px rgba(25, 118, 210, 0.15); border-top: 8px solid #1976d2; border-radius: 8px; }
        
        .header-sekolah { text-align: center; border-bottom: 2px solid #1976d2; padding-bottom: 20px; margin-bottom: 30px; }
        .header-sekolah h2 { font-family: 'Merriweather', serif; color: #15202b; margin: 0 0 8px 0; font-size: 26px; text-transform: uppercase; letter-spacing: 1px; }
        .header-sekolah p { margin: 0; font-size: 15px; color: #535c5d; }
        .identitas-box { display: flex; justify-content: space-between; margin-bottom: 35px; font-size: 14px; background-color: #f4f9fd; padding: 20px; border-radius: 6px; border-left: 4px solid #0d47a1; border-right: 1px solid #ddd; border-top: 1px solid #ddd; border-bottom: 1px solid #ddd; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .identitas-table td { padding: 5px 10px 5px 0; }
        .identitas-table td:first-child { font-weight: 700; width: 130px; color: #15202b; }
        .section-title { font-family: 'Merriweather', serif; font-size: 16px; background-color: #0d47a1; color: #ffffff; padding: 10px 15px; margin: 30px 0 15px 0; font-weight: bold; border-radius: 4px; box-shadow: 0 3px 6px rgba(0,0,0,0.1); }
        
        /* PENGATURAN TABEL AGAR LUAS DAN TIDAK VERTIKAL */
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px; }
        table.data-table th, table.data-table td { border: 1px solid #222222; padding: 10px 8px; vertical-align: middle; }
        table.data-table th { background-color: #eaf3fa; color: #15202b; text-align: center; font-weight: 700; border-bottom: 3px solid #1976d2; }
        
        .col-aspek { width: 35%; font-weight: 600; text-align: left; }
        .col-angka { text-align: center; width: 8%; }
        .col-rata { text-align: center; font-weight: bold; background-color: #e8f4fd; color: #0d47a1; width: 12%; }

        .catatan-box-container { display: flex; gap: 20px; }
        .catatan-box { flex: 1; border: 1px solid #888888; background-color: #ffffff; border-radius: 6px; padding: 20px; border-top: 4px solid #1976d2; }
        .catatan-box h4 { margin-top: 0; font-family: 'Merriweather', serif; font-size: 15px; color: #15202b; border-bottom: 1px solid #cccccc; padding-bottom: 10px; margin-bottom: 15px; }
        ul.list-catatan { margin: 0; padding-left: 20px; color: #212529; }
        ul.list-catatan li { margin-bottom: 8px; line-height: 1.5; }

        @media print {
            body { background: none; padding: 0; }
            .filter-container, .rapor-wrapper { background: none; padding: 0; margin: 0; }
            .filter-container { display: none !important; } 
            .rapor-container { box-shadow: none; border-top: 8px solid #1976d2 !important; padding: 0; }
            .section-title { background-color: #0d47a1 !important; color: #fff !important; }
            table.data-table th, table.data-table td { border: 1px solid #000000 !important; } 
            table.data-table th { background-color: #eaf3fa !important; border-bottom: 3px solid #1976d2 !important; }
        }
    </style>
</head>
<body>

<?php 
    $namaBulanIndo = [
        '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', 
        '04' => 'Apr', '05' => 'Mei', '06' => 'Jun', 
        '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', 
        '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
    ];
?>

<!-- 1. BAGIAN FORM FILTER PENCARIAN -->
<div class="container filter-container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <?php if (session()->getFlashdata('error')) : ?>
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?= session()->getFlashdata('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card card-custom">
                <!-- HEADER (Atas): Hanya Export Excel & Dashboard -->
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-book-open fs-6 me-2"></i>
                        <h6 class="mb-0 fw-bold" style="font-size: 14px;">Pencarian Laporan Perkembangan Murid</h6>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= base_url('admin/rapor-berjalan/export-links?semester=' . esc($semester ?? 'ganjil') . '&tahun=' . esc($tahun ?? date('Y'))) ?>" 
                           class="btn btn-warning btn-sm fw-bold px-2 py-0 d-flex align-items-center" style="font-size: 12px; color: #212529;" target="_blank">
                            <i class="fas fa-file-excel me-1"></i> Export Link Ortu
                        </a>
                        <a href="<?= base_url('/') ?>" class="btn btn-light btn-sm text-secondary fw-semibold px-2 py-0 d-flex align-items-center" style="font-size: 12px;">
                            <i class="fas fa-arrow-left me-1"></i> Dashboard
                        </a>
                    </div>
                </div>
                
                <div class="card-body p-2 px-3">
                    <!-- FORM FILTER -->
                    <form action="" method="GET" id="filterForm">
                        <input type="hidden" name="tahun" value="<?= esc($tahun ?? date('Y')) ?>">
                        <input type="hidden" name="semester" value="<?= esc($semester ?? 'ganjil') ?>">
                        <input type="hidden" name="titi_mangsa" id="hidden_titi_mangsa" value="<?= esc($selected_titi_mangsa ?? date('Y-m-d')) ?>">

                        <div class="row align-items-center g-2">
                            <div class="col-md-6">
                                <div class="row align-items-center g-1">
                                    <div class="col-auto">
                                        <label for="rombel_id" class="form-label text-nowrap">Kelas (Rombel) :</label>
                                    </div>
                                    <div class="col">
                                        <select id="rombel_id" name="rombel_id" class="form-select form-select-sm" style="max-width: 150px;" required>
                                            <option value="">-- Pilih Kelas --</option>
                                            <?php if (!empty($daftarRombel)): ?>
                                                <?php foreach ($daftarRombel as $rombel): ?>
                                                    <option value="<?= $rombel['id'] ?>" <?= (($selected_rombel ?? '') == $rombel['id']) ? 'selected' : '' ?>>
                                                        <?= esc($rombel['rombel_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row align-items-center g-1">
                                    <div class="col-auto">
                                        <label for="student_id" class="form-label text-nowrap">Nama Siswa :</label>
                                    </div>
                                    <div class="col">
                                        <select name="student_id" id="student_id" class="form-select form-select-sm" style="max-width: 350px;" required>
                                            <option value="">-- Pilih Kelas Dulu --</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- DIV BARU (Bawah): KHUSUS TITI MANGSA & CETAK -->
                    <?php if (!empty($selected_student)): ?>
                    <hr class="mt-3 mb-2" style="border-color: #ddd;">
                    <div class="d-flex justify-content-end align-items-center gap-2">
                        <label for="titi_mangsa" class="form-label text-nowrap mb-0" style="font-size: 13px;">Titi Mangsa :</label>
                       <div class="input-group input-group-sm" style="width: 150px;">
    <span class="input-group-text bg-light border-end-0 text-secondary"><i class="fas fa-calendar-alt"></i></span>
    <input type="date" id="titi_mangsa" class="form-control border-start-0" value="<?= esc($selected_titi_mangsa ?? date('Y-m-d')) ?>" title="Tanggal Titi Mangsa">
</div>
                       <a href="#" id="btnCetakRapor" data-baselink="<?= base_url('admin/rapor-berjalan?rombel_id=' . esc($selected_rombel ?? '') . '&student_id=' . esc($selected_student ?? '') . '&semester=' . esc($semester ?? '') . '&tahun=' . esc($tahun ?? '') . '&titi_mangsa=' . esc($selected_titi_mangsa ?? '') . '&cetak=1') ?>" 
   class="btn btn-primary btn-sm fw-bold px-3 py-1 d-flex align-items-center">
    <i class="fas fa-download me-1"></i> Download PDF
</a>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. BAGIAN HALAMAN RAPOR -->
<?php if (!empty($dataSiswa)): ?>
<?php 
    $fmt = function($angka, $b) use ($bulanAktif) { 
        if (!in_array($b, $bulanAktif)) return ''; 
        return $angka !== null ? str_replace('.', ',', (float)$angka) : '-'; 
    };
    
    $semuaBulan = (strtolower($semester) === 'ganjil') ? ['07', '08', '09', '10', '11', '12'] : ['01', '02', '03', '04', '05', '06'];
?>
<div class="rapor-wrapper">
    <div class="rapor-container">

        <div class="header-sekolah">
            <h2>Laporan Perkembangan Murid</h2>
        </div>

        <div class="identitas-box">
            <table class="identitas-table">
                <tr><td>Nama Lengkap</td><td>: <?= esc($dataSiswa['name']) ?></td></tr>
                <tr><td>NIS / NISN</td><td>: <?= esc($dataSiswa['nis'] ?: '-') ?> / <?= esc($dataSiswa['nisn'] ?: '-') ?></td></tr>
                <tr><td>Wali Kelas</td><td>: <?= esc($dataSiswa['wali_kelas'] ?? '-') ?></td></tr>
            </table>
            <table class="identitas-table">
                <tr><td>Kelas</td><td>: <?= esc($dataSiswa['kelas']) ?></td></tr>
                <tr><td>Semester</td><td>: <?= esc(ucfirst($semester)) ?></td></tr>
                <tr><td>Tahun Ajaran</td><td>: <?= esc($tahun) ?>/<?= esc($tahun + 1) ?></td></tr>
            </table>
        </div>

        <!-- A. PERKEMBANGAN AKADEMIK -->
        <div class="section-title">A. Perkembangan Akademik (Nilai Sumatif)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-aspek" style="vertical-align: middle;">Mata Pelajaran</th>
                    <?php foreach ($semuaBulan as $b): ?>
                        <th class="col-angka"><?= $namaBulanIndo[$b] ?></th>
                    <?php endforeach; ?>
                    <th class="col-rata" style="vertical-align: middle;">Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matrixSumatif)): ?>
                    <tr><td colspan="<?= count($semuaBulan) + 2 ?>" class="text-center text-muted">Belum ada data nilai mata pelajaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($matrixSumatif as $mapel): ?>
                        <tr>
                            <td class="col-aspek" style="font-weight: 600;"><?= esc($mapel['nama_mapel']) ?></td>
                            <?php foreach ($semuaBulan as $b): ?>
                                <td class="col-angka"><?= $fmt($mapel['nilai'][$b] ?? null, $b) ?></td>
                            <?php endforeach; ?>
                            <td class="col-rata"><?= $mapel['count'] > 0 ? str_replace('.', ',', round($mapel['total'] / $mapel['count'], 2)) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- B. PERKEMBANGAN AL-QUR'AN -->
        <div class="section-title">B. Perkembangan Al-Qur'an</div>
        <table class="data-table">
            <thead> 
                <tr> 
                    <th class="col-aspek" style="vertical-align: middle;">Aspek Penilaian</th> 
                    <?php foreach ($semuaBulan as $b): ?> 
                        <th class="col-angka"><?= $namaBulanIndo[$b] ?></th> 
                    <?php endforeach; ?> 
                    <th class="col-rata" style="vertical-align: middle;">Rata-rata</th> 
                </tr> 
            </thead>
            <tbody>
                <?php if (empty($matrixQuran)): ?>
                    <tr><td colspan="<?= count($semuaBulan) + 2 ?>" class="text-center text-muted">Belum ada data nilai Al-Qur'an.</td></tr>
                <?php else: ?>
                    <?php 
                        $kelasSiswa = $dataSiswa['kelas'] ?? '';
                        $isKelas7 = preg_match('/(7|VII)/i', $kelasSiswa);
                    ?>
                    <?php foreach ($matrixQuran as $aspek => $dataQuran): ?>
                        <?php 
                            if ($isKelas7 && strtolower($aspek) === 'tahfidz') {
                                continue;
                            }
                        ?>
                        <tr>
                            <td class="col-aspek" style="font-weight: 600;"><?= esc($aspek) ?></td>
                            <?php foreach ($semuaBulan as $b): ?>
                                <td class="col-angka"><?= $fmt($dataQuran['nilai'][$b] ?? null, $b) ?></td>
                            <?php endforeach; ?>
                            <td class="col-rata"><?= $dataQuran['count'] > 0 ? str_replace('.', ',', round($dataQuran['total'] / $dataQuran['count'], 2)) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- C. KEHADIRAN (ABSENSI) -->
            <div class="section-title" style="margin-top: 25px;">C. Rekapitulasi Kehadiran</div>
            <?php
                $listBulanAbsen = isset($semuaBulan)
                    ? $semuaBulan
                    : ((strtolower($semester) === 'ganjil') ? ['07', '08', '09', '10', '11', '12'] : ['01', '02', '03', '04', '05', '06']);
            ?>
            <table class="data-table" style="table-layout: fixed; width: 100%;">
                <colgroup>
                    <col style="width: 23%;">
                    <?php foreach ($listBulanAbsen as $b): ?>
                        <col style="width: 6%;">
                        <col style="width: 5%;">
                    <?php endforeach; ?>
                    <col style="width: 6%;">
                    <col style="width: 5%;">
                </colgroup>
                <thead>
                    <tr>
                        <th rowspan="2">Keterangan</th>
                        <?php foreach ($listBulanAbsen as $b): ?>
                            <th colspan="2"><?= esc(substr($namaBulanIndo[$b] ?? $b, 0, 3)) ?></th>
                        <?php endforeach; ?>
                        <th colspan="2">Total</th>
                    </tr>
                    <tr>
                        <?php foreach ($listBulanAbsen as $b): ?>
                            <th style="font-size: 11px; padding: 3px 1px;">%</th>
                            <th style="font-size: 11px; padding: 3px 1px; background-color: #dfeef9;">Jml</th>
                        <?php endforeach; ?>
                        <th style="font-size: 11px; padding: 3px 1px;">%</th>
                        <th style="font-size: 11px; padding: 3px 1px; background-color: #dfeef9;">Jml</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $labelAbsen = [
                            'H' => 'Hadir',
                            'S' => 'Sakit',
                            'I' => 'Izin',
                            'A' => 'Alpa (Tanpa Keterangan)',
                            'T' => 'Frekuensi Keterlambatan',
                            'M' => 'Akumulasi Menit Terlambat'
                        ];
                        foreach ($labelAbsen as $kode => $label):
                    ?>
                    <tr>
                        <td class="col-aspek"><?= $label ?></td>

                        <?php if ($kode === 'M'): ?>
                            <?php foreach ($listBulanAbsen as $b): ?>
                                <td colspan="2" class="col-angka" style="padding: 6px 2px; white-space: nowrap;">
                                    <?php
                                        if (!in_array($b, $bulanAktif)) {
                                            echo '';
                                        } else {
                                            $val = $matrixAbsen['M'][$b] ?? '-';
                                            if (is_array($val)) $val = $val['jumlah'] ?? '-';
                                            echo ($val === '-' || $val === '' || $val === null) ? '0 mnt' : esc($val);
                                        }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                            <td colspan="2" class="col-rata" style="padding: 6px 2px; white-space: nowrap;">
                                <?php
                                    $valTotal = $totalAbsen['M'] ?? '-';
                                    if (is_array($valTotal)) $valTotal = $valTotal['jumlah'] ?? '-';
                                    echo ($valTotal === '-' || $valTotal === '' || $valTotal === null) ? '0 mnt' : esc($valTotal);
                                ?>
                            </td>
                        <?php else: ?>
                            <?php foreach ($listBulanAbsen as $b): ?>
                                <?php if (!in_array($b, $bulanAktif)): ?>
                                    <td class="col-angka" style="padding: 6px 1px;"></td>
                                    <td class="col-angka" style="padding: 6px 1px; background-color: #fafafa;"></td>
                                <?php else:
                                    $cell   = $matrixAbsen[$kode][$b] ?? ['persen' => '-', 'jumlah' => '-'];
                                    $persen = is_array($cell) ? ($cell['persen'] ?? '-') : $cell;
                                    $jumlah = is_array($cell) ? ($cell['jumlah'] ?? '-') : '-';
                                ?>
                                    <td class="col-angka" style="padding: 6px 1px; white-space: nowrap;"><?= esc($persen) ?></td>
                                    <td class="col-angka" style="padding: 6px 1px; background-color: #fafafa; font-weight: 600; white-space: nowrap;"><?= esc($jumlah) ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>

                            <?php
                                $totCell   = $totalAbsen[$kode] ?? ['persen' => '-', 'jumlah' => '-'];
                                $totPersen = is_array($totCell) ? ($totCell['persen'] ?? '-') : $totCell;
                                $totJumlah = is_array($totCell) ? ($totCell['jumlah'] ?? '-') : '-';
                            ?>
                            <td class="col-rata" style="padding: 6px 1px; white-space: nowrap;"><?= esc($totPersen) ?></td>
                            <td class="col-rata" style="padding: 6px 1px; background-color: #d9ecfc; white-space: nowrap;"><?= esc($totJumlah) ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <!-- D. SIKAP & KEPATUHAN -->
        <div class="section-title">D. Catatan Kepatuhan (Jumlah Kejadian/Pelanggaran)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-aspek">Indikator Kepatuhan</th>
                    <?php foreach ($semuaBulan as $b): ?>
                        <th class="col-angka"><?= $namaBulanIndo[$b] ?></th>
                    <?php endforeach; ?>
                    <th class="col-rata">Total Kasus</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $labelPatuh = ['seragam' => 'Ketidaksesuaian Seragam', 'atribut' => 'Atribut Tidak Lengkap', 'bersih_diri' => 'Kurang Menjaga Kebersihan Diri', 'terlambat' => 'Keterlambatan Hadir', 'aturan_kelas' => 'Melanggar Peraturan Kelas', 'masjid' => 'Melanggar Ketertiban Masjid'];
                    foreach ($labelPatuh as $k => $label):
                ?>
                <tr>
                    <td class="col-aspek"><?= $label ?></td>
                    <?php foreach ($semuaBulan as $b): ?>
                        <td class="col-angka"><?= in_array($b, $bulanAktif) ? ($kepatuhan['matrix'][$k][$b] ?? 0) : '' ?></td>
                    <?php endforeach; ?>
                    <td class="col-rata"><?= $kepatuhan['totals'][$k] ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background-color: #f9f9f9;">
                    <td class="col-aspek" style="font-weight: bold; font-style: italic;">Rincian Pelanggaran:</td>
                    <td colspan="<?= count($semuaBulan) + 1 ?>" style="font-size: 0.9em; padding: 6px 12px; line-height: 1.5; color: #444; text-align: left;">
                        <?= $keteranganPelanggaran ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- E. PERKEMBANGAN SIKAP SPIRITUAL -->
        <div class="section-title">E. Perkembangan Sikap Spiritual</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-aspek">Sikap Spiritual yang Diamati</th>
                    <?php foreach ($semuaBulan as $b): ?>
                        <th class="col-angka"><?= $namaBulanIndo[$b] ?></th>
                    <?php endforeach; ?>
                    <th class="col-rata">Predikat</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $labelSpiritual = ['berdoa' => 'Membiasakan Berdoa', 'kalimat_thoyibah' => 'Mengucapkan Kalimat Thoyibah', 'shalat' => 'Menjalankan Ibadah Shalat', 'salam' => 'Membudayakan Salam', 'syukur' => 'Menunjukkan Rasa Syukur', 'lingkungan' => 'Menjaga Lingkungan', 'toleransi' => 'Toleransi Beragama'];
                    foreach ($labelSpiritual as $k => $label):
                ?>
                <tr>
                    <td class="col-aspek" style="font-weight: normal;"><?= $label ?></td>
                    <?php foreach ($semuaBulan as $b): ?>
                        <td class="col-angka"><?= in_array($b, $bulanAktif) ? ($spiritual['matrix'][$k][$b] ?? '-') : '' ?></td>
                    <?php endforeach; ?>
                   <td class="col-rata"><?= $spiritual['totals_predikat'][$k] ?? '-' ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background-color: #f9f9f9;">
                    <td class="col-aspek" style="font-weight: bold; font-style: italic;">Rincian Catatan Spiritual:</td>
                    <td colspan="<?= count($semuaBulan) + 1 ?>" style="font-size: 0.9em; padding: 6px 12px; line-height: 1.5; color: #444; text-align: left;">
                        <?= $spiritual['keterangan_rincian'] ?? '-' ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- F. PERKEMBANGAN SIKAP SOSIAL -->
        <div class="section-title">F. Perkembangan Sikap Sosial</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-aspek">Sikap Sosial yang Diamati</th>
                    <?php foreach ($semuaBulan as $b): ?>
                        <th class="col-angka"><?= $namaBulanIndo[$b] ?></th>
                    <?php endforeach; ?>
                    <th class="col-rata">Predikat</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $labelSosial = ['disiplin' => 'Kedisiplinan', 'jujur' => 'Kejujuran', 'percaya_diri' => 'Kepercayaan Diri', 'santun' => 'Kesantunan', 'kerjasama' => 'Kerja Sama', 'tanggung_jawab' => 'Tanggung Jawab', 'adil' => 'Keadilan'];
                    foreach ($labelSosial as $k => $label):
                ?>
                <tr>
                    <td class="col-aspek" style="font-weight: normal;"><?= $label ?></td>
                    <?php foreach ($semuaBulan as $b): ?>
                        <td class="col-angka"><?= in_array($b, $bulanAktif) ? ($sosial['matrix'][$k][$b] ?? '-') : '' ?></td>
                    <?php endforeach; ?>
                    <td class="col-rata"><?= $sosial['totals_predikat'][$k] ?? '-' ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background-color: #f9f9f9;">
                    <td class="col-aspek" style="font-weight: bold; font-style: italic;">Rincian Catatan Sosial:</td>
                    <td colspan="<?= count($semuaBulan) + 1 ?>" style="font-size: 0.9em; padding: 6px 12px; line-height: 1.5; color: #444; text-align: left;">
                        <?= $sosial['keterangan_rincian'] ?? '-' ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="keterangan-predikat" style="margin-top: 15px; font-size: 14px;">
        <strong>Keterangan Penilaian Karakter:</strong><br>
        A = Tidak pernah melanggar ketentuan<br>
        B = 1 - 2 kali melanggar ketentuan<br>
        C = 3 - 4 kali melanggar ketentuan<br>
        D = > 4 kali melanggar ketentuan
        </div>

        <!-- G. EKSTRAKURIKULER, PRAMUKA & PEMINATAN -->
        <div class="section-title">G. Ekstrakurikuler, Pramuka & Peminatan</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-aspek">Kegiatan / Ekstrakurikuler</th>
                    <?php foreach ($semuaBulan as $b): ?>
                        <th class="col-angka"><?= $namaBulanIndo[$b] ?? $b ?></th>
                    <?php endforeach; ?>
                    <th class="col-rata">Predikat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matrixEskul)): ?>
                    <tr><td colspan="<?= count($semuaBulan) + 2 ?>" class="text-center text-muted">Belum ada data ekstrakurikuler.</td></tr>
                <?php else: ?>
                    <?php foreach ($matrixEskul as $key => $row): ?>
                    <tr>
                        <td class="col-aspek"><?= esc($row['label']) ?></td>
                        <?php foreach ($semuaBulan as $b): ?>
                            <td class="col-angka"><?= in_array($b, $bulanAktif) ? esc($row['bulan'][$b] ?? '-') : '' ?></td>
                        <?php endforeach; ?>
                        <td class="col-rata"><strong><?= esc($row['predikat_akhir'] ?? '-') ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="keterangan-predikat" style="margin-top: 10px; font-size: 0.85em; line-height: 1.5; color: #333;">
            <strong>Keterangan Predikat Nilai:</strong><br>
            A = Sangat Baik (90 - 100)<br>
            B = Baik (80 - 89)<br>
            C = Cukup (70 - 79)<br>
            D = Kurang (&lt; 69)
        </div>

        <!-- H. ANEKDOT & PRESTASI -->
        <div class="section-title">H. Catatan Anekdot & Prestasi</div>
        <div class="catatan-box-container">
            <div class="catatan-box">
                <h4>Prestasi / Penghargaan</h4>
                <?php if (!empty($prestasi)): ?>
                    <ul class="list-catatan">
                        <?php foreach ($prestasi as $p): ?>
                            <li><strong><?= esc($p['nama_prestasi']) ?></strong>: <?= esc($p['keterangan']) ?> <em>(<?= date('d/m/Y', strtotime($p['created_at'])) ?>)</em></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted small">Belum ada catatan prestasi di semester ini.</p>
                <?php endif; ?>
            </div>
            <div class="catatan-box">
                <h4>Catatan Khusus (Anekdot)</h4>
                <?php if (!empty($anekdot)): ?>
                    <ul class="list-catatan">
                        <?php foreach ($anekdot as $a): ?>
                            <li><?= esc($a['kejadian']) ?> <em>(<?= date('d/m/Y', strtotime($a['tanggal'])) ?>)</em></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted small">Belum ada catatan khusus di semester ini.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- I. REKAPITULASI ASPEK YAUMIYAH -->
        <div class="section-title">I. Rekapitulasi Aspek Yaumiyah</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="col-aspek">Aspek Yaumiyah</th>
                    <?php foreach ($semuaBulan as $b): ?>
                        <th class="col-angka"><?= esc($namaBulanIndo[$b] ?? $b) ?></th>
                    <?php endforeach; ?>
                    <th class="col-rata">Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $labelYaumiyah = [
                    'p_dzuhur'   => 'Shalat Dzuhur di Sekolah',
                    'p_ashar'    => 'Shalat Ashar di Sekolah',
                    'p_bakdiah'  => 'Ba\'diah Dzuhur di Sekolah',
                    'p_duha'     => 'Shalat Duha di Sekolah',
                    'p_tahajud'  => 'Shalat Tahajud (1x/minggu)',
                    'p_tilawah'  => 'Tilawah (1 halaman/hari)',
                    'p_infaq'    => 'Infaq (1x/minggu)',
                    'p_shaum'    => 'Puasa Sunah (2x/bulan)',
                    'p_literasi' => 'Literasi (1 halaman/hari)'
                ];
                
                if (isset($matrixYaumiyah) && !empty($matrixYaumiyah)):
                    foreach ($labelYaumiyah as $key => $label): 
                        $totalSatuBaris = 0;
                        $jumlahBulanAktif = 0;
                ?>
                    <tr>
                        <td class="col-aspek" style="padding-left: 20px; font-weight: normal;"><?= esc($label) ?></td>
                        <?php foreach ($semuaBulan as $b): 
                            if (!in_array($b, $bulanAktif)) {
                                echo '<td class="col-angka"></td>'; 
                            } else {
                                $nilaiPersen = isset($matrixYaumiyah[$key][$b]) ? (float)$matrixYaumiyah[$key][$b] : 0;
                                if ($nilaiPersen > 0) {
                                    $totalSatuBaris += $nilaiPersen;
                                    $jumlahBulanAktif++;
                                }
                                $tampilanNilai = $nilaiPersen > 0 ? number_format($nilaiPersen, 0) . '%' : '0%';
                                echo '<td class="col-angka">' . $tampilanNilai . '</td>';
                            }
                        ?>
                        <?php endforeach; ?>
                        
                        <?php $rataRata = $jumlahBulanAktif > 0 ? ($totalSatuBaris / $jumlahBulanAktif) : 0; ?>
                        <td class="col-rata">
                            <strong><?= $rataRata > 0 ? number_format($rataRata, 0) . '%' : '0%' ?></strong>
                        </td>
                    </tr>
                <?php 
                    endforeach; 
                else:
                ?>
                    <tr>
                        <td colspan="<?= count($semuaBulan) + 2 ?>" class="text-center text-muted">
                            Belum ada data rekapitulasi yaumiyah di semester ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div style="margin-top: 5px; margin-bottom: 25px; font-size: 0.85em; color: #555;">
            <em>* Nilai yang ditampilkan adalah persentase capaian (%) dari target berdasarkan jumlah hari efektif sekolah per bulan.</em>
        </div>

    </div>
</div>
<?php endif; ?>

<!-- Script -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    var selectedRombel = "<?= esc($selected_rombel ?? '') ?>";
    var selectedStudent = "<?= esc($selected_student ?? '') ?>";

    function loadSiswa(rombelId, selectedSiswaId = null) {
        var studentDropdown = $('#student_id');
        studentDropdown.html('<option value="">Mencari siswa...</option>');
        
        if(rombelId !== '') {
            $.ajax({
                url: '<?= site_url("admin/rapor-berjalan/get-siswa") ?>', 
                type: 'POST',
                data: { rombel_id: rombelId },
                dataType: 'json',
                success: function(response) {
                    studentDropdown.html('<option value="">-- Pilih Siswa --</option>');
                    if(response.length > 0) {
                        $.each(response, function(index, siswa) {
                            var isSelected = (siswa.id == selectedSiswaId) ? 'selected' : '';
                            studentDropdown.append('<option value="' + siswa.id + '" ' + isSelected + '>' + siswa.name + '</option>');
                        });
                    } else {
                        studentDropdown.html('<option value="">Siswa tidak ditemukan</option>');
                    }
                },
                error: function() {
                    studentDropdown.html('<option value="">Gagal memuat data</option>');
                }
            });
        } else {
            studentDropdown.html('<option value="">-- Pilih Kelas Dulu --</option>');
        }
    }

    $('#rombel_id').change(function() {
        loadSiswa($(this).val());
        $('#student_id').html('<option value="">-- Pilih Siswa --</option>');
    });

    // Saat siswa diganti, form disubmit dan tanggal titi mangsa tetap ikut terkirim
    $('#student_id').change(function() {
        if ($(this).val() !== '') {
            $('#filterForm').submit();
        }
    });

    if (selectedRombel !== '') {
        loadSiswa(selectedRombel, selectedStudent);
    }

    // Sinkronisasi perubahan tanggal ke hidden input secara real-time
    $(document).on('change', '#titi_mangsa', function() {
        $('#hidden_titi_mangsa').val($(this).val());
    });

    // SCRIPT CETAK RAPOR
    $(document).on('click', '#btnCetakRapor', function(e) {
        e.preventDefault();
        let baseLink = $(this).attr('data-baselink');
        let tgl = $('#titi_mangsa').val();
        window.open(baseLink + '&titi_mangsa=' + tgl, '_blank');
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnCetak = document.getElementById('btnCetakRapor');
    
    if (btnCetak) {
        btnCetak.addEventListener('click', function(e) {
            e.preventDefault();
            
            let btn = this;
            let originalText = btn.innerHTML;
            
            // 1. Ubah status tombol menjadi loading
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Memproses PDF...';
            btn.style.pointerEvents = 'none'; 
            btn.disabled = true;

            // 2. Ambil baselink dari tombol
            let link = btn.getAttribute('data-baselink');

            // BARU: Ambil nilai tanggal titi mangsa secara live dari input form (jika ada)
            // Asumsinya input kalender Anda memiliki atribut name="titi_mangsa"
            let inputTitiMangsa = document.querySelector('input[name="titi_mangsa"]');
            if (inputTitiMangsa && inputTitiMangsa.value !== '') {
                link += '&titi_mangsa=' + inputTitiMangsa.value;
            }

            // Tambahkan perintah auto download
            link += '&auto_download=1';

            // 3. Buat Iframe tersembunyi
            let iframe = document.getElementById('hiddenPdfFrame');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'hiddenPdfFrame';
                iframe.style.position = 'fixed';
                iframe.style.left = '-9999px'; 
                iframe.style.top = '0';
                iframe.style.width = '210mm';  
                iframe.style.height = '100vh';
                iframe.style.border = 'none';
                document.body.appendChild(iframe);
            }
            
            // 4. Load halaman print ke dalam iframe
            iframe.src = link;

            // 5. Dengarkan sinyal pesan dari iframe saat PDF selesai
            window.addEventListener('message', function pdfListener(event) {
                if (event.data === 'pdf_done') {
                    btn.innerHTML = originalText;
                    btn.style.pointerEvents = 'auto';
                    btn.disabled = false;
                    window.removeEventListener('message', pdfListener);
                }
            });
        });
    }
});
</script>

</body>
</html>