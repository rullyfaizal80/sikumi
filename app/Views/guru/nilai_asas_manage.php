<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian ASAS - Guru</title>
    
    <link rel="stylesheet" href="<?= base_url('assets/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .table-input-nilai input {
            border: 1px solid #ced4da;
            border-radius: 4px;
        }
        .table-input-nilai input:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            outline: none;
        }
        .badge-status-tersimpan {
            background-color: #28a745 !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body class="p-4 bg-light">
    <?php
    // Helper function format angka PHP (bulat tanpa koma, desimal 1 angka dibelakang koma)
    $fmt = static function($val, $isGabungan = false) {
        if ($val === null || $val === '') return $isGabungan ? '—' : '';
        $f = (float)$val;
        return (floor($f) == $f) ? (string)(int)$f : number_format($f, 1, '.', '');
    };
    ?>

    <div class="container-fluid" style="max-width: 1300px;">
        
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-0" style="color: #4e73df; font-weight: 700;">
                    <i class="fas fa-file-alt mr-2"></i> PENILAIAN ASAS
                </h3>
                <p class="text-muted small mb-0">
                    Asesmen Sumatif Akhir Semester · <?= esc($tahun['academic_year'] ?? 'Tahun ajaran belum aktif') ?> · <?= esc(ucfirst($semester)) ?>
                </p>
            </div>
            <div>
                <a href="<?= base_url('/') ?>" class="btn btn-secondary btn-sm font-weight-bold shadow-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Dashboard
                </a>
            </div>
        </div>

        <?php foreach (['success'=>'success','error'=>'danger'] as $key=>$style): ?>
            <?php if ($message = session()->getFlashdata($key)): ?>
                <div class="alert alert-<?= $style ?> alert-dismissible fade show" role="alert">
                    <?= esc($message) ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <!-- Filter Data -->
        <div class="card shadow-sm border-0 border-left-primary mb-4" style="border-left: 4px solid #4e73df;">
            <div class="card-body">
                <form action="<?= site_url('guru/nilai-asas') ?>" method="GET" id="filterForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-md-0 mb-3">
                                <label class="font-weight-bold text-secondary">Pilih Kelas / Rombel</label>
                                <select name="rombel_id" class="form-control bg-light" onchange="document.getElementById('filterForm').submit()">
                                    <?php if (!empty($kelas)) : ?>
                                        <?php foreach ($kelas as $k): ?>
                                            <?php $isSelected = ($k['id'] == $selectedRombelId) ? 'selected' : ''; ?>
                                            <option value="<?= esc($k['id']) ?>" <?= $isSelected ?>>
                                                <?= esc($k['class_name'] . ' - ' . $k['rombel_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold text-secondary">Pilih Mata Pelajaran</label>
                                <select name="mapel_id" class="form-control bg-light" onchange="document.getElementById('filterForm').submit()">
                                    <?php if (!empty($daftarMapel)) : ?>
                                        <?php foreach ($daftarMapel as $mapel): ?>
                                            <?php 
                                                $isSelectedMapel = ($mapel['id'] == $selectedMapelId) ? 'selected' : ''; 
                                                $labelGabungan = ($mapel['type'] === 'gabungan') ? '(Gabungan)' : '';
                                            ?>
                                            <option value="<?= esc($mapel['id']) ?>" <?= $isSelectedMapel ?>>
                                                <?= esc($mapel['subject_name']) ?> <?= esc($labelGabungan) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!$aktif || empty($siswaData)): ?>
            <div class="alert alert-info shadow-sm">
                <i class="fas fa-info-circle mr-2"></i>Belum ada daftar siswa untuk pilihan ini. Periksa semester aktif, jadwal guru, dan anggota rombel.
            </div>
        <?php else: ?>

        <!-- Form Input ASAS -->
        <form method="post" action="<?= site_url('guru/nilai-asas/simpan') ?>" id="formNilaiAsas">
            <?= csrf_field() ?>
            <input type="hidden" name="rombel_id" value="<?= esc($selectedRombelId) ?>">
            <input type="hidden" name="mapel_id" value="<?= esc($selectedMapelId) ?>">
            <input type="hidden" name="academic_year_id" value="<?= esc($tahunId) ?>">
            <input type="hidden" name="semester" value="<?= esc($semester) ?>">

            <!-- Pengaturan Bobot -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold" style="color: #333;">
                        <i class="fas fa-calculator mr-2"></i>Rumus & Bobot Penilaian ASAS
                    </h5>
                </div>
                <div class="card-body">
                    <?php $bobot = (int)($nilai[0]['bobot_praktik'] ?? 40); ?>
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <label class="font-weight-bold text-secondary">Praktik (%)</label>
                            <input id="bobot" class="form-control" type="number" min="0" max="100" step="1" required name="bobot" value="<?= $bobot ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="font-weight-bold text-secondary">Tulis (%)</label>
                            <output class="form-control bg-light font-weight-bold text-dark" id="tulis"><?= 100 - $bobot ?></output>
                        </div>
                        <div class="col-md-6 mt-3 mt-md-0">
                            <small class="text-muted d-block">
                                <i class="fas fa-exclamation-circle text-warning mr-1"></i>
                                Jika hanya 1 nilai yang diisi (Praktik/Tulis), bobot nilai tersebut otomatis menjadi 100%. Nilai gabungan otomatis masuk ke Nilai Sumatif Bulan Ke-<?= ($semester === 'ganjil') ? '12' : '6' ?>.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Input Nilai -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex flex-row align-items-center justify-content-between">
                    <h5 class="m-0 font-weight-bold" style="color: #333;">Daftar Siswa & Input Nilai ASAS</h5>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-1"></i> Simpan / Update Nilai
                    </button>
                </div>
                
                <div class="card-body p-0 table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0 table-input-nilai">
                        <thead class="table-dark text-center">
                            <tr>
                                <th style="width: 50px; vertical-align: middle;">No</th>
                                <th style="min-width: 250px; vertical-align: middle;" class="text-left">Nama Siswa</th>
                                <th style="width: 150px; vertical-align: middle;">Praktik</th>
                                <th style="width: 150px; vertical-align: middle;">Tulis</th>
                                <th style="width: 150px; vertical-align: middle;">Gabungan</th>
                                <th style="width: 130px; vertical-align: middle;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1; 
                            foreach ($siswaData as $s): 
                                $id = $s['student_id']; 
                                $row = $nilai[$id] ?? null; 
                                $valPraktik = $fmt($row['praktik'] ?? null);
                                $valTulis   = $fmt($row['tulis'] ?? null);
                                $valGabungan = $fmt($row['gabungan'] ?? null, true);
                            ?>
                            <tr>
                                <td class="text-center font-weight-bold align-middle"><?= $no++ ?></td>
                                <td class="align-middle text-uppercase"><strong><?= esc($s['name']) ?></strong></td>
                                
                                <td>
                                    <input class="form-control form-control-sm text-center nilai-input" type="number" min="0" max="100" step="0.1" data-score="praktik" name="nilai[<?= esc($id) ?>][praktik]" value="<?= esc($valPraktik) ?>" placeholder="-">
                                </td>
                                
                                <td>
                                    <input class="form-control form-control-sm text-center nilai-input" type="number" min="0" max="100" step="0.1" data-score="tulis" name="nilai[<?= esc($id) ?>][tulis]" value="<?= esc($valTulis) ?>" placeholder="-">
                                </td>

                                <td class="text-center font-weight-bold align-middle text-primary" data-total>
                                    <?= esc($valGabungan) ?>
                                </td>

                                <td class="text-center align-middle">
                                    <?php if ($row): ?>
                                        <span class="badge badge-status-tersimpan px-3 py-2 font-weight-bold" style="font-size: 85%;">
                                            <i class="fas fa-check-circle mr-1"></i>Tersimpan
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-warning text-dark px-3 py-2 font-weight-bold" style="font-size: 85%;">
                                            <i class="fas fa-exclamation-circle mr-1"></i>Belum diisi
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <input type="hidden" name="form_lengkap" value="1">
        </form>
        <?php endif; ?>

    </div>

    <script>
    const form = document.querySelector('#formNilaiAsas');
    const weight = form ? form.elements.bobot : null;

    // Helper format angka tanpa koma jika bulat, dan 1 desimal jika ada koma
    function formatAngkaJS(num) {
        if (num === null || isNaN(num)) return '—';
        let rounded = Math.round(num * 10) / 10;
        return (rounded % 1 === 0) ? rounded.toString() : rounded.toFixed(1);
    }

    function hitung() {
        if (!form || !weight) return;
        const w = weight.valueAsNumber;
        document.querySelector('#tulis').textContent = weight.validity.valid ? 100 - w : '—';
        
        for (const row of form.querySelectorAll('tbody tr')) {
            const [a, b] = row.querySelectorAll('[data-score]');
            if (!a) continue;

            a.required = false;
            b.required = false;

            const hasA = a.value !== '';
            const hasB = b.value !== '';

            if (hasA || hasB) {
                const valA = hasA ? a.valueAsNumber : 0;
                const valB = hasB ? b.valueAsNumber : 0;
                
                let total = 0;
                if (hasA && !hasB) {
                    total = valA; // 100% Bobot Praktik
                } else if (!hasA && hasB) {
                    total = valB; // 100% Bobot Tulis
                } else {
                    total = (valA * w + valB * (100 - w)) / 100;
                }

                row.querySelector('[data-total]').textContent = formatAngkaJS(total);
            } else {
                row.querySelector('[data-total]').textContent = '—';
            }
        }
    }

    $(document).ready(function() {
        if (form) {
            form.addEventListener('input', hitung);
            hitung();
        }

        // Intersepsi input: batasi nilai maksimal 100 dan 1 desimal
        $(document).on('input', '.nilai-input', function() {
            let val = $(this).val();
            if (val !== '') {
                if (parseFloat(val) > 100) { 
                    $(this).val(100); 
                    val = "100"; 
                }
                if (parseFloat(val) < 0) { 
                    $(this).val(0); 
                    val = "0"; 
                }
                if (val.indexOf('.') !== -1) {
                    let parts = val.split('.');
                    if (parts[1].length > 1) {
                        $(this).val(parts[0] + '.' + parts[1].substring(0, 1));
                    }
                }
            }
        });

        $('#formNilaiAsas').on('submit', function(e) {
            if (!window.confirm('Simpan / perbarui nilai ASAS? Nilai gabungan akan otomatis diperbarui pada nilai sumatif bulanan.')) {
                e.preventDefault();
            }
        });
    });
    </script>
</body>
</html>