<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=960, user-scalable=yes">
    <title>Nilai ASAS - Portal Siswa</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    
    <style>
        body { background-color: #f4f7f6; font-family: 'Open Sans', sans-serif; color: #333; min-width: 960px; overflow-x: auto; }
        .top-nav-container { width: 900px; margin: 20px auto 0 auto; padding: 0 10px; }
        .rapor-wrapper { background-color: #e3f2fd; padding: 30px; border-radius: 10px; margin: 20px auto 50px auto; width: 960px; }
        
        .rapor-container { max-width: 900px; margin: 0 auto; background: #ffffff; padding: 45px 50px; box-shadow: 0 10px 25px rgba(25, 118, 210, 0.15); border-top: 8px solid #1976d2; border-radius: 8px; }
        .header-sekolah { text-align: center; border-bottom: 2px solid #1976d2; padding-bottom: 20px; margin-bottom: 30px; }
        .header-sekolah h2 { font-family: 'Merriweather', serif; color: #15202b; margin: 0 0 8px 0; font-size: 24px; text-transform: uppercase; letter-spacing: 1px; }
        .header-sekolah p { margin: 0; font-size: 14px; color: #535c5d; }
        
        .identitas-box { display: flex; justify-content: space-between; margin-bottom: 30px; font-size: 14px; background-color: #f4f9fd; padding: 20px; border-radius: 6px; border-left: 4px solid #0d47a1; border-right: 1px solid #ddd; border-top: 1px solid #ddd; border-bottom: 1px solid #ddd; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .identitas-table td { padding: 5px 10px 5px 0; }
        .identitas-table td:first-child { font-weight: 700; width: 130px; color: #15202b; }
        
        .section-title { font-family: 'Merriweather', serif; font-size: 16px; background-color: #0d47a1; color: #ffffff; padding: 10px 15px; margin: 25px 0 15px 0; font-weight: bold; border-radius: 4px; box-shadow: 0 3px 6px rgba(0,0,0,0.1); }
        
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px; }
        table.data-table th, table.data-table td { border: 1px solid #222222; padding: 10px 8px; vertical-align: middle; }
        table.data-table th { background-color: #eaf3fa; color: #15202b; text-align: center; font-weight: 700; border-bottom: 3px solid #1976d2; }
        
        .col-aspek { width: 34%; font-weight: 600; text-align: left; }
        .col-bobot { text-align: center; width: 14%; font-size: 13px; color: #555; }
        .col-angka { text-align: center; width: 12%; }
        .col-gabungan { text-align: center; font-weight: bold; background-color: #e8f4fd; color: #0d47a1; width: 14%; }
        .col-predikat { text-align: center; font-weight: 700; width: 14%; }

        .keterangan-box { background-color: #ffffff; border: 1px solid #cccccc; border-radius: 6px; padding: 15px 20px; font-size: 13px; border-left: 4px solid #1976d2; }
    </style>
</head>
<body>

<?php 
    $fmt = static function($val) {
        if ($val === null || $val === '') return '-';
        $f = (float)$val;
        return (floor($f) == $f) ? (string)(int)$f : number_format($f, 1, ',', '');
    };
?>

<!-- NAVIGASI ATAS KHUSUS SISWA -->
<div class="top-nav-container d-flex justify-content-between align-items-center">
    <h5 class="fw-bold text-primary mb-0"><i class="fas fa-file-invoice me-2"></i> Hasil Asesmen Sumatif Akhir Semester (ASAS)</h5>
    <div>
        <a href="<?= base_url('/') ?>" class="btn btn-primary btn-sm shadow-sm">
            <i class="fas fa-home me-1"></i> Dashboard
        </a>
    </div>
</div>

<div class="rapor-wrapper">
    <div class="rapor-container">

        <!-- HEADER TANPA DUPLIKASI TAHUN -->
        <div class="header-sekolah">
            <h2>Laporan Hasil Asesmen Sumatif Akhir Semester (ASAS)</h2>
            <p>Tahun Ajaran <?= esc($tahun) ?> — Semester <?= esc(ucfirst($semester)) ?></p>
        </div>

        <!-- IDENTITAS SISWA -->
        <div class="identitas-box">
            <table class="identitas-table">
                <tr><td>Nama Lengkap</td><td>: <?= esc($dataSiswa['name']) ?></td></tr>
                <tr><td>NIS / NISN</td><td>: <?= esc($dataSiswa['nis'] ?: '-') ?> / <?= esc($dataSiswa['nisn'] ?: '-') ?></td></tr>
                <tr><td>Wali Kelas</td><td>: <?= esc($dataSiswa['wali_kelas'] ?? '-') ?></td></tr>
            </table>
            <table class="identitas-table">
                <tr><td>Kelas</td><td>: <?= esc($dataSiswa['kelas']) ?></td></tr>
                <tr><td>Semester</td><td>: <?= esc(ucfirst($semester)) ?></td></tr>
                <tr><td>Status Pengisian</td><td>: <strong><?= $countTerisi ?> / <?= $totalMapel ?> Mapel Terisi</strong></td></tr>
            </table>
        </div>

        <!-- TABEL NILAI ASAS -->
        <div class="section-title">Nilai Praktik, Tulis & Gabungan ASAS</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">No</th>
                    <th class="col-aspek">Mata Pelajaran</th>
                    <th class="col-bobot">Bobot (P : T)</th>
                    <th class="col-angka">Nilai Praktik</th>
                    <th class="col-angka">Nilai Tulis</th>
                    <th class="col-gabungan">Nilai ASAS</th>
                    <th class="col-predikat">Predikat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($matrixNilai)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada daftar nilai ASAS yang tersedia.</td></tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($matrixNilai as $m): ?>
                        <tr>
                            <td class="text-center font-weight-bold"><?= $no++ ?></td>
                            <td class="col-aspek"><?= esc($m['nama_mapel']) ?></td>
                            <td class="col-bobot"><?= $m['bobot_praktik'] ?>% : <?= $m['bobot_tulis'] ?>%</td>
                            <td class="col-angka"><?= $fmt($m['praktik']) ?></td>
                            <td class="col-angka"><?= $fmt($m['tulis']) ?></td>
                            <td class="col-gabungan"><?= $fmt($m['gabungan']) ?></td>
                            <td class="col-predikat"><?= esc($m['predikat']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($matrixNilai)): ?>
            <tfoot>
                <tr style="background-color: #f4f9fd;">
                    <td colspan="5" class="text-end font-weight-bold text-dark pe-3" style="font-size: 14px;">
                        <strong>RATA-RATA NILAI ASAS:</strong>
                    </td>
                    <td class="col-gabungan" style="font-size: 15px;">
                        <?= $rataRata !== null ? str_replace('.', ',', $rataRata) : '-' ?>
                    </td>
                    <td class="col-predikat" style="font-size: 15px;">
                        <?php if ($rataRata !== null): ?>
                            <strong>
                                <?= $rataRata >= 90 ? 'A' : ($rataRata >= 80 ? 'B' : ($rataRata >= 70 ? 'C' : 'D')) ?>
                            </strong>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>

        <!-- KETERANGAN & RUMUS -->
        <div class="keterangan-box mt-4">
            <div class="row">
                <div class="col-md-7">
                    <strong>Keterangan Perhitungan Nilai ASAS:</strong>
                    <ul class="mb-0 ps-3 mt-1" style="line-height: 1.6;">
                        <li>Nilai ASAS dihitung dari penggabungan nilai Praktik & Tulis sesuai persentase bobot mapel.</li>
                        <li>Jika hanya 1 aspek nilai (Praktik/Tulis) yang diujikan, bobot nilai tersebut dihitung 100%.</li>
                        <li>Nilai ASAS ini secara otomatis tersinkronisasi sebagai komponen Nilai Sumatif Bulan Ke-<?= ($semester === 'ganjil') ? '12' : '6' ?>.</li>
                    </ul>
                </div>
                <div class="col-md-5 mt-3 mt-md-0 border-start ps-3">
                    <strong>Skala Predikat Capaian:</strong>
                    <ul class="list-unstyled mb-0 mt-1" style="line-height: 1.5;">
                        <li><strong>A (Sangat Baik)</strong> : 90 – 100</li>
                        <li><strong>B (Baik)</strong> : 80 – 89</li>
                        <li><strong>C (Cukup)</strong> : 70 – 79</li>
                        <li><strong>D (Kurang)</strong> : &lt; 70</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>