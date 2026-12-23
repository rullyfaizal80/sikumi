<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>SiKuMi - <?= esc($pageTitle ?? 'Capaian Pembelajaran (CP) & Alur Tujuan Pembelajaran (ATP)') ?></title>
    <!-- CSS AdminLTE Lokal -->
    <link rel="stylesheet" href="<?= base_url('assets/css/adminlte.min.css') ?>">
</head>
<body class="p-4 bg-light">

    <div id="app-data" data-url-reload="<?= base_url('guru/cpatp') ?>"></div>

    <div class="container-fluid">
        <!-- HEADER HALAMAN & TOMBOL DASHBOARD -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-0" style="color: #FF9F00; font-weight: 700;">
                    📘 <?= esc($pageTitle ?? 'Capaian Pembelajaran (CP) & Alur Tujuan Pembelajaran (ATP)') ?>
                </h3>
                <p class="text-muted small mb-0">
                    Kelola elemen CP serta susun ATP, IKTP, Insersi Panca Cinta (KBC), alokasi JP/Pertemuan, dan pendekatan KKTP.
                </p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm font-weight-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCetakTitiMangsa">
                    🖨️ Cetak (PDF)
                </button>
                <a href="<?= base_url('/') ?>" class="btn btn-secondary btn-sm font-weight-bold shadow-sm">
                    🏠 Kembali ke Dashboard
                </a>
            </div>
        </div>

        <?php if(session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible shadow-sm">
                ✅ <?= session()->getFlashdata('success') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if(session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible shadow-sm">
                ⚠️ <?= session()->getFlashdata('error') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- 1. FILTER MAPEL, KELAS, & TOTAL JP -->
        <div class="card p-3 mb-4 shadow-sm border-0">
            <div class="row">
                <div class="col-md-4">
                    <label class="small font-weight-bold text-secondary">Mata Pelajaran Anda</label>
                    <select id="mapel_id" class="form-control form-control-sm" onchange="reloadTabel()">
                        <?php if(empty($subjectOptions)): ?>
                            <option value="">- Tidak ada mapel -</option>
                        <?php else: ?>
                            <?php foreach($subjectOptions as $id => $val): ?>
                                <option value="<?= esc($id) ?>" <?= ($id == $selectedMapelId) ? 'selected' : '' ?>><?= esc($val) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="small font-weight-bold text-secondary">Kelas / Fase Anda</label>
                    <select id="kelas_id" class="form-control form-control-sm" onchange="reloadTabel()">
                        <?php if(empty($classOptions)): ?>
                            <option value="">- Tidak ada kelas -</option>
                        <?php else: ?>
                            <?php foreach($classOptions as $id => $val): ?>
                                <option value="<?= esc($id) ?>" <?= ($id == $selectedKelasId) ? 'selected' : '' ?>><?= esc($val) ?></option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="small font-weight-bold text-secondary">Total JP Tersedia (Semester Ini)</label>
                    <div class="form-control form-control-sm bg-light border-success text-success font-weight-bold text-center" id="label-jp-tersedia">
                        ⏳ <?= isset($totalJpTersedia) && $totalJpTersedia > 0 ? esc($totalJpTersedia) . ' JP' : '0 JP' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. BAGIAN A: CAPAIAN PEMBELAJARAN (CP) -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="m-0 font-weight-bold" style="color: #FF9F00;">
                    📋 <?= esc($judulBagianA ?? 'A. Capaian Pembelajaran (CP)') ?>
                </h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered bg-white table-hover" id="tabel-elemen">
                        <thead class="bg-light">
                            <tr>
                                <th width="5%" class="text-center">No</th>
                                <th width="20%">Nama Elemen</th>
                                <th width="60%">Deskripsi CP</th>
                                <th width="15%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($draftElemen)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada elemen CP yang ditambahkan.</td></tr>
                            <?php else: ?>
                                <?php foreach($draftElemen as $no => $d): ?>
                                <tr class="baris-data-elemen">
                                    <td class="text-center"><?= $no+1 ?></td>
                                    <td class="font-weight-bold kolom-nama" dir="auto"><?= esc($d['nama_elemen']) ?></td>
                                    <td class="small kolom-teks" dir="auto"><?= nl2br(esc($d['deskripsi_cp'])) ?></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-primary btn-sm py-0 px-2 btn-edit-elemen"
                                            data-bs-toggle="modal" data-bs-target="#modalEditElemen"
                                            data-id="<?= $d['id'] ?>"
                                            data-nama="<?= esc($d['nama_elemen']) ?>"
                                            data-teks="<?= esc($d['deskripsi_cp']) ?>">✏️</button>
                                        <a href="<?= base_url('guru/cpatp/delete-draft-elemen/'.$d['id']) ?>" class="btn btn-danger btn-sm py-0 px-2" onclick="return confirm('Hapus elemen CP ini? Data ATP turunannya tidak akan ikut terhapus.')">🗑️</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm text-white font-weight-bold shadow-sm" style="background-color: #FF9F00;" data-bs-toggle="modal" data-bs-target="#modalTambahElemen">
                        ➕ Tambah Elemen Baru
                    </button>
                </div>
            </div>
        </div>

        <!-- 3. BAGIAN B: ALUR TUJUAN PEMBELAJARAN (ATP) -->
        <div class="card shadow-sm mb-4 border-success">
            <div class="card-header bg-white border-0 pb-0">
                <h6 class="m-0 font-weight-bold text-success">
                    📊 <?= esc($judulBagianB ?? 'B. Alur Tujuan Pembelajaran (ATP)') ?>
                </h6>
            </div>

            <div class="card-body">
                <div class="alert alert-info py-2 small shadow-sm">
                    💡 <b>Info:</b> Pastikan total alokasi JP seimbang dengan <b>Total JP Tersedia</b>. Jumlah <b>Pertemuan</b> digunakan untuk menghitung banyaknya RPP yang harus dibuat (1 Pertemuan = 1 RPP). Kode IKTP otomatis mengikuti <b>Kode TP</b> (contoh: TP <code>7.1</code> → IKTP <code>7.1.1</code>, <code>7.1.2</code>).
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover bg-white small">
                        <thead class="bg-light">
                            <tr>
                                <th width="3%" class="text-center align-middle">No</th>
                                <th width="10%" class="align-middle">Elemen</th>
                                <th width="7%" class="text-center align-middle">Kode</th>
                                <th width="18%" class="align-middle">Tujuan Pembelajaran (TP)</th>
                                <th width="20%" class="align-middle">Indikator Ketercapaian Tujuan Pembelajaran (IKTP)</th>
                                <th width="11%" class="align-middle">Insersi Panca Cinta (KBC)</th>
                                <th width="5%" class="text-center align-middle">JP</th>
                                <th width="6%" class="text-center align-middle">Pertemuan</th>
                                <th width="12%" class="align-middle">Pendekatan KKTP</th>
                                <th width="8%" class="text-center align-middle">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-atp">
                            <?php if(empty($analisisData)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-3">Belum ada data ATP. Silakan klik tombol Tambah ATP di bawah.</td></tr>
                            <?php else: ?>
                                <?php foreach($analisisData as $no => $dt): ?>
                                <tr>
                                    <td class="text-center"><?= $no+1 ?></td>
                                    <td class="font-weight-bold text-primary" dir="auto"><?= esc($dt['elemen_cp']) ?></td>
                                    <td class="text-center font-weight-bold" dir="auto"><?= esc($dt['kode_tp'] ?? '-') ?></td>
                                    <td dir="auto"><?= nl2br(esc($dt['tujuan_pembelajaran'])) ?></td>
                                    <td dir="auto">
                                        <?php if (!empty($dt['iktp_list'])): ?>
                                            <ul class="list-unstyled mb-0">
                                                <?php foreach ($dt['iktp_list'] as $idx => $ik): ?>
                                                    <?php
                                                        $kodeTpRow = trim((string) ($dt['kode_tp'] ?? ''));
                                                        $kodeIktpTampil = !empty($ik['kode_iktp'])
                                                            ? $ik['kode_iktp']
                                                            : ($kodeTpRow !== '' ? $kodeTpRow . '.' . ($idx + 1) : ($idx + 1));
                                                    ?>
                                                    <li class="mb-1">
                                                        <span class="fw-bold text-success"><?= esc($kodeIktpTampil) ?></span>
                                                        <?= esc($ik['deskripsi_iktp']) ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <?= nl2br(esc($dt['iktp'] ?? $dt['kktp'] ?? '-')) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td dir="auto"><?= nl2br(esc($dt['insersi_kbc'] ?? $dt['lingkup_materi'] ?? '')) ?></td>
                                    <td class="text-center font-weight-bold kolom-jp-analisis"><?= esc($dt['estimasi_jp']) ?></td>
                                    <td class="text-center font-weight-bold kolom-pertemuan-analisis"><?= esc($dt['jumlah_pertemuan'] ?? 0) ?></td>
                                    <td dir="auto"><?= nl2br(esc($dt['pendekatan_kktp'] ?? $dt['aktivitas_tarl'] ?? '')) ?></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-primary btn-sm py-0 px-2 btn-edit-analisis mb-1"
                                            data-bs-toggle="modal" data-bs-target="#modalEditAnalisis"
                                            data-id="<?= $dt['id'] ?>"
                                            data-elemen="<?= esc($dt['elemen_cp']) ?>"
                                            data-kode="<?= esc($dt['kode_tp'] ?? '') ?>"
                                            data-tp="<?= esc($dt['tujuan_pembelajaran']) ?>"
                                            data-iktp-json="<?= htmlspecialchars(json_encode($dt['iktp_list'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                            data-kbc="<?= esc($dt['insersi_kbc'] ?? $dt['lingkup_materi'] ?? '') ?>"
                                            data-jp="<?= esc($dt['estimasi_jp']) ?>"
                                            data-pertemuan="<?= esc($dt['jumlah_pertemuan'] ?? '') ?>"
                                            data-pendekatan="<?= esc($dt['pendekatan_kktp'] ?? $dt['aktivitas_tarl'] ?? '') ?>">✏️</button>
                                        <a href="<?= base_url('guru/cpatp/delete-analisis-manual/'.$dt['id']) ?>" class="btn btn-danger btn-sm py-0 px-2" onclick="return confirm('Hapus baris ATP beserta seluruh IKTP-nya?')">🗑️</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="bg-light font-weight-bold">
                            <tr>
                                <td colspan="6" class="text-end">Total Alokasi JP & Pertemuan (Target RPP):</td>
                                <td class="text-center text-primary" id="total-jp-alokasi" style="font-size: 1.05em;">0</td>
                                <td class="text-center text-success" id="total-pertemuan-alokasi" style="font-size: 1.05em;">0</td>
                                <td colspan="2" class="small text-muted align-middle" id="label-total-rpp">0 RPP</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div id="jp-warning" style="display:none;"></div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button type="button" class="btn btn-sm text-white font-weight-bold shadow-sm" style="background-color: #28a745;" data-bs-toggle="modal" data-bs-target="#modalTambahAnalisis" <?= empty($draftElemen) ? 'disabled title="Isi Elemen CP dulu"' : '' ?>>
                        ➕ Tambah ATP Manual
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL CETAK: ATUR TANGGAL TITI MANGSA                     -->
    <!-- ========================================================= -->
    <div class="modal fade" id="modalCetakTitiMangsa" tabindex="-1">
        <div class="modal-dialog"><div class="modal-content shadow-lg">
            <div class="modal-header text-white bg-primary">
                <h6 class="modal-title font-weight-bold">📅 Atur Titi Mangsa Cetak</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php
                    $titiMangsaDefault = trim((string) ($titiMangsa ?? 'Bandung, ' . date('d F Y')));
                    $kotaDefault = 'Bandung';
                    if (strpos($titiMangsaDefault, ',') !== false) {
                        $bagianKota = trim(explode(',', $titiMangsaDefault)[0]);
                        if ($bagianKota !== '') $kotaDefault = $bagianKota;
                    }
                ?>
                <div class="mb-3">
                    <label class="small font-weight-bold">Kota / Tempat</label>
                    <input type="text" id="cetak_kota" class="form-control" value="<?= esc($kotaDefault) ?>" placeholder="Contoh: Bandung" oninput="updatePreviewTitiMangsa()">
                </div>
                <div class="mb-3">
                    <label class="small font-weight-bold">Tanggal Titi Mangsa</label>
                    <input type="date" id="cetak_tanggal" class="form-control" value="<?= date('Y-m-d') ?>" oninput="updatePreviewTitiMangsa()">
                </div>
                <div class="p-2 bg-light border rounded text-center small">
                    Hasil: <strong id="preview_titi_mangsa" class="text-primary"><?= esc($titiMangsaDefault) ?></strong>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" onclick="prosesCetakPdf()">🖨️ Buka Halaman Cetak</button>
            </div>
        </div></div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL BAGIAN A: CAPAIAN PEMBELAJARAN (CP)                 -->
    <!-- ========================================================= -->

    <!-- Modal Tambah Elemen -->
    <div class="modal fade" id="modalTambahElemen" tabindex="-1">
        <div class="modal-dialog modal-lg"><div class="modal-content shadow-lg">
            <div class="modal-header text-white" style="background-color: #FF9F00;">
                <h6 class="modal-title font-weight-bold">➕ Tambah Elemen CP Baru</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('guru/cpatp/save-draft-elemen') ?>" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="mapel_id" value="<?= esc($selectedMapelId) ?>">
                    <input type="hidden" name="master_class_id" value="<?= esc($selectedKelasId) ?>">
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Nama Elemen</label>
                        <input type="text" name="nama_elemen" class="form-control" required dir="auto">
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Deskripsi CP</label>
                        <textarea name="deskripsi_cp" class="form-control" rows="5" required dir="auto"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-sm text-white font-weight-bold" style="background-color: #FF9F00;">💾 Simpan</button>
                </div>
            </form>
        </div></div>
    </div>

    <!-- Modal Edit Elemen -->
    <div class="modal fade" id="modalEditElemen" tabindex="-1">
        <div class="modal-dialog modal-lg"><div class="modal-content shadow-lg">
            <div class="modal-header text-white bg-primary">
                <h6 class="modal-title font-weight-bold">✏️ Edit Elemen CP</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('guru/cpatp/update-draft-elemen') ?>" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="draft_id" id="edit_draft_id">
                    <input type="hidden" name="mapel_id" value="<?= esc($selectedMapelId) ?>">
                    <input type="hidden" name="master_class_id" value="<?= esc($selectedKelasId) ?>">
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold">Nama Elemen</label>
                        <input type="text" name="nama_elemen" id="edit_nama_elemen" class="form-control" required dir="auto">
                    </div>
                    <div class="form-group mb-0">
                        <label class="small font-weight-bold">Deskripsi CP</label>
                        <textarea name="deskripsi_cp" id="edit_deskripsi_cp" class="form-control" rows="5" required dir="auto"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold">💾 Simpan Perubahan</button>
                </div>
            </form>
        </div></div>
    </div>

    <!-- ========================================================= -->
    <!-- MODAL BAGIAN B: ALUR TUJUAN PEMBELAJARAN (ATP)            -->
    <!-- ========================================================= -->

    <!-- Modal Tambah ATP -->
    <div class="modal fade" id="modalTambahAnalisis" tabindex="-1">
        <div class="modal-dialog modal-xl"><div class="modal-content shadow-lg">
            <div class="modal-header text-white bg-success">
                <h6 class="modal-title font-weight-bold">➕ Tambah Baris ATP Manual</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('guru/cpatp/save-analisis-manual') ?>" method="POST">
                <div class="modal-body bg-light">
                    <input type="hidden" name="mapel_id" value="<?= esc($selectedMapelId) ?>">
                    <input type="hidden" name="master_class_id" value="<?= esc($selectedKelasId) ?>">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Pilih Elemen CP</label>
                            <select name="draft_id" class="form-control" required dir="auto">
                                <option value="">-- Pilih Elemen --</option>
                                <?php foreach($draftElemen as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= esc($d['nama_elemen']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Kode TP (Manual)</label>
                            <input type="text" name="kode_tp" id="ta_kode" class="form-control" placeholder="Contoh: 7.1" dir="auto" oninput="updateKodeIktpPreview('tambah-iktp-list', 'ta_kode')">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="small font-weight-bold">JP</label>
                            <input type="number" name="estimasi_jp" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="small font-weight-bold">Pertemuan</label>
                            <input type="number" name="jumlah_pertemuan" class="form-control" min="1" value="1" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="small font-weight-bold">Tujuan Pembelajaran (TP)</label>
                            <textarea name="tujuan_pembelajaran" class="form-control" rows="2" required dir="auto"></textarea>
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">Indikator Ketercapaian Tujuan Pembelajaran (IKTP)</label>
                                <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" onclick="tambahBarisIktp('tambah-iktp-list', 'ta_kode')">➕ Tambah IKTP</button>
                            </div>
                            <div id="tambah-iktp-list"></div>
                            <small class="text-muted">Kode IKTP dibuat otomatis dari Kode TP (contoh: TP <b>7.1</b> → <b>7.1.1</b>, <b>7.1.2</b>, dst.).</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-0">
                            <label class="small font-weight-bold">Insersi Panca Cinta (KBC)</label>
                            <input type="text" name="insersi_kbc" class="form-control" placeholder="Contoh: Cinta Allah dan Rasul-Nya, Cinta Ilmu" dir="auto">
                        </div>
                        <div class="col-md-6 mb-0">
                            <label class="small font-weight-bold">Pendekatan KKTP</label>
                            <input type="text" name="pendekatan_kktp" class="form-control" placeholder="Contoh: Deskripsi Kriteria / Rubrik / Interval Nilai" dir="auto">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold">💾 Simpan ATP</button>
                </div>
            </form>
        </div></div>
    </div>

    <!-- Modal Edit ATP -->
    <div class="modal fade" id="modalEditAnalisis" tabindex="-1">
        <div class="modal-dialog modal-xl"><div class="modal-content shadow-lg">
            <div class="modal-header text-white bg-primary">
                <h6 class="modal-title font-weight-bold">✏️ Edit Baris ATP</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('guru/cpatp/update-analisis-manual') ?>" method="POST">
                <div class="modal-body bg-light">
                    <input type="hidden" name="detail_id" id="edit_analisis_id">
                    <input type="hidden" name="mapel_id" value="<?= esc($selectedMapelId) ?>">
                    <input type="hidden" name="master_class_id" value="<?= esc($selectedKelasId) ?>">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Pilih Elemen CP</label>
                            <select name="draft_id" id="ea_draft_id" class="form-control" required dir="auto">
                                <option value="">-- Pilih Elemen --</option>
                                <?php foreach($draftElemen as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= esc($d['nama_elemen']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="small font-weight-bold">Kode TP (Manual)</label>
                            <input type="text" name="kode_tp" id="ea_kode" class="form-control" placeholder="Contoh: 7.1" dir="auto" oninput="updateKodeIktpPreview('edit-iktp-list', 'ea_kode')">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="small font-weight-bold">JP</label>
                            <input type="number" name="estimasi_jp" id="ea_jp" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="small font-weight-bold">Pertemuan</label>
                            <input type="number" name="jumlah_pertemuan" id="ea_pertemuan" class="form-control" min="1" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="small font-weight-bold">Tujuan Pembelajaran (TP)</label>
                            <textarea name="tujuan_pembelajaran" id="ea_tp" class="form-control" rows="2" required dir="auto"></textarea>
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">Indikator Ketercapaian Tujuan Pembelajaran (IKTP)</label>
                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="tambahBarisIktp('edit-iktp-list', 'ea_kode')">➕ Tambah IKTP</button>
                            </div>
                            <div id="edit-iktp-list"></div>
                            <small class="text-muted">Kode IKTP dibuat otomatis dari Kode TP (contoh: TP <b>7.1</b> → <b>7.1.1</b>, <b>7.1.2</b>, dst.).</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-0">
                            <label class="small font-weight-bold">Insersi Panca Cinta (KBC)</label>
                            <input type="text" name="insersi_kbc" id="ea_kbc" class="form-control" dir="auto">
                        </div>
                        <div class="col-md-6 mb-0">
                            <label class="small font-weight-bold">Pendekatan KKTP</label>
                            <input type="text" name="pendekatan_kktp" id="ea_pendekatan" class="form-control" dir="auto">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold">💾 Simpan Perubahan</button>
                </div>
            </form>
        </div></div>
    </div>

    <div id="jp-config" data-total-jp="<?= esc($totalJpTersedia ?? 0) ?>" style="display: none;"></div>

    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/adminlte.min.js') ?>"></script>

    <script>
        const totalJpSemester = parseInt(document.getElementById('jp-config').getAttribute('data-total-jp')) || 0;

        // ============================================================
        // KONTROL MODAL CETAK & TITI MANGSA
        // ============================================================
        const namaBulanIndo = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        function formatTitiMangsaCetak() {
            const kota = (document.getElementById('cetak_kota')?.value.trim()) || 'Bandung';
            const rawDate = document.getElementById('cetak_tanggal')?.value || '';
            if (!rawDate) return `${kota}, ....................................`;

            const parts = rawDate.split('-');
            if (parts.length === 3) {
                const hari = parseInt(parts[2], 10);
                const bulan = namaBulanIndo[parseInt(parts[1], 10) - 1] || parts[1];
                return `${kota}, ${hari} ${bulan} ${parts[0]}`;
            }
            return `${kota}, ${rawDate}`;
        }

        function updatePreviewTitiMangsa() {
            const preview = document.getElementById('preview_titi_mangsa');
            if (preview) preview.textContent = formatTitiMangsaCetak();
        }

        function prosesCetakPdf() {
            const baseUrl = document.getElementById('app-data').getAttribute('data-url-reload');
            const mapelId = document.getElementById('mapel_id').value;
            const kelasId = document.getElementById('kelas_id').value;
            const titiMangsa = encodeURIComponent(formatTitiMangsaCetak());

            const modalEl = document.getElementById('modalCetakTitiMangsa');
            if (modalEl && typeof bootstrap !== 'undefined') {
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            }

            window.open(`${baseUrl}?mapel_id=${mapelId}&kelas_id=${kelasId}&print=1&titi_mangsa=${titiMangsa}`, '_blank');
        }

        document.getElementById('modalCetakTitiMangsa')?.addEventListener('shown.bs.modal', updatePreviewTitiMangsa);

        // ============================================================
        // RELOAD FILTER MAPEL & KELAS
        // ============================================================
        function reloadTabel() {
            const b = document.getElementById('app-data').getAttribute('data-url-reload');
            const m = document.getElementById('mapel_id').value;
            const k = document.getElementById('kelas_id').value;
            if (m && k) window.location.href = b + "?mapel_id=" + m + "&kelas_id=" + k;
        }

        // Update otomatis label nomor IKTP (misal 7.1.1, 7.1.2, ...) berdasarkan input Kode TP
        function updateKodeIktpPreview(containerId, kodeInputId) {
            const container = document.getElementById(containerId);
            const kodeInput = document.getElementById(kodeInputId);
            if (!container) return;

            const kodeTp = kodeInput ? kodeInput.value.trim() : '';
            const badges = container.querySelectorAll('.iktp-kode-badge');

            badges.forEach((badge, index) => {
                badge.textContent = kodeTp !== '' ? `${kodeTp}.${index + 1}` : `${index + 1}`;
            });
        }

        // Fungsi Tambah Baris IKTP Dinamis (penomoran otomatis mengikuti Kode TP)
        function tambahBarisIktp(containerId, kodeInputId, deskripsi = '') {
            const container = document.getElementById(containerId);
            if (!container) return;

            const row = document.createElement('div');
            row.className = 'input-group input-group-sm mb-2 iktp-row';

            const labelKode = document.createElement('span');
            labelKode.className = 'input-group-text bg-light fw-bold text-success iktp-kode-badge';
            labelKode.style.minWidth = '72px';
            labelKode.style.justifyContent = 'center';

            const inputDesk = document.createElement('input');
            inputDesk.type = 'text';
            inputDesk.name = 'iktp_deskripsi[]';
            inputDesk.className = 'form-control';
            inputDesk.placeholder = 'Tulis deskripsi indikator (IKTP)...';
            inputDesk.dir = 'auto';
            inputDesk.required = true;
            inputDesk.value = deskripsi || '';

            const btnHapus = document.createElement('button');
            btnHapus.type = 'button';
            btnHapus.className = 'btn btn-outline-danger';
            btnHapus.textContent = '×';
            btnHapus.title = 'Hapus baris IKTP';
            btnHapus.onclick = function () {
                if (container.querySelectorAll('.iktp-row').length > 1) {
                    row.remove();
                    updateKodeIktpPreview(containerId, kodeInputId);
                } else {
                    inputDesk.value = '';
                }
            };

            row.appendChild(labelKode);
            row.appendChild(inputDesk);
            row.appendChild(btnHapus);
            container.appendChild(row);

            updateKodeIktpPreview(containerId, kodeInputId);
        }

        // Auto-Fill Modal Edit Elemen CP
        document.querySelectorAll('.btn-edit-elemen').forEach(b => {
            b.addEventListener('click', function () {
                document.getElementById('edit_draft_id').value = this.getAttribute('data-id');
                document.getElementById('edit_nama_elemen').value = this.getAttribute('data-nama');
                document.getElementById('edit_deskripsi_cp').value = this.getAttribute('data-teks');
            });
        });

        // Auto-Fill Modal Edit ATP (termasuk daftar multi-IKTP & kode otomatisnya)
        document.querySelectorAll('.btn-edit-analisis').forEach(b => {
            b.addEventListener('click', function () {
                document.getElementById('edit_analisis_id').value = this.getAttribute('data-id');
                document.getElementById('ea_kode').value = this.getAttribute('data-kode');
                document.getElementById('ea_jp').value = this.getAttribute('data-jp');
                document.getElementById('ea_pertemuan').value = this.getAttribute('data-pertemuan');
                document.getElementById('ea_tp').value = this.getAttribute('data-tp');
                document.getElementById('ea_kbc').value = this.getAttribute('data-kbc');
                document.getElementById('ea_pendekatan').value = this.getAttribute('data-pendekatan');

                // Isi ulang baris IKTP
                const editList = document.getElementById('edit-iktp-list');
                editList.innerHTML = '';
                let iktpArr = [];
                try {
                    iktpArr = JSON.parse(this.getAttribute('data-iktp-json') || '[]');
                } catch (e) {
                    iktpArr = [];
                }

                if (iktpArr.length > 0) {
                    iktpArr.forEach(item => {
                        tambahBarisIktp('edit-iktp-list', 'ea_kode', item.deskripsi_iktp || '');
                    });
                } else {
                    tambahBarisIktp('edit-iktp-list', 'ea_kode', '');
                }

                updateKodeIktpPreview('edit-iktp-list', 'ea_kode');

                let selectedElemenText = this.getAttribute('data-elemen');
                let selectDraft = document.getElementById('ea_draft_id');
                if (selectDraft) {
                    for (let i = 0; i < selectDraft.options.length; i++) {
                        if (selectDraft.options[i].text === selectedElemenText) {
                            selectDraft.selectedIndex = i;
                            break;
                        }
                    }
                }
            });
        });

        // Kalkulator Real-time Total JP & Total Pertemuan (= Jumlah RPP)
        function kalkulasiJP() {
            let totalJp = 0;
            let totalPertemuan = 0;

            document.querySelectorAll('.kolom-jp-analisis').forEach(td => {
                totalJp += parseInt(td.innerText) || 0;
            });
            document.querySelectorAll('.kolom-pertemuan-analisis').forEach(td => {
                totalPertemuan += parseInt(td.innerText) || 0;
            });

            const lblJp = document.getElementById('total-jp-alokasi');
            const lblPert = document.getElementById('total-pertemuan-alokasi');
            const lblRpp = document.getElementById('label-total-rpp');
            const wrn = document.getElementById('jp-warning');

            if (lblJp) lblJp.innerText = totalJp;
            if (lblPert) lblPert.innerText = totalPertemuan;
            if (lblRpp) lblRpp.innerText = totalPertemuan + " RPP harus dibuat";
            if (!lblJp || !wrn) return;

            if (totalJp === 0) {
                wrn.style.display = 'none';
            } else if (totalJp > totalJpSemester) {
                wrn.style.display = 'block';
                wrn.className = "alert alert-danger py-2 small mt-3 shadow-sm";
                wrn.innerHTML = `🚨 <b>Kelebihan JP!</b> Anda mengalokasikan <b>${totalJp} JP</b>, padahal batas maksimal hanya <b>${totalJpSemester} JP</b>.`;
                lblJp.className = "text-center text-danger font-weight-bold";
            } else if (totalJp < totalJpSemester) {
                wrn.style.display = 'block';
                wrn.className = "alert alert-warning py-2 small mt-3 shadow-sm";
                wrn.innerHTML = `⚠️ <b>Kekurangan JP.</b> Anda baru mengalokasikan <b>${totalJp} JP</b> dari total target <b>${totalJpSemester} JP</b>.`;
                lblJp.className = "text-center text-warning font-weight-bold";
            } else {
                wrn.style.display = 'block';
                wrn.className = "alert alert-success py-2 small mt-3 shadow-sm";
                wrn.innerHTML = `✅ <b>Sempurna!</b> Total alokasi JP sudah seimbang (${totalPertemuan} pertemuan = ${totalPertemuan} RPP).`;
                lblJp.className = "text-center text-success font-weight-bold";
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            kalkulasiJP();
            const tambahList = document.getElementById('tambah-iktp-list');
            if (tambahList && tambahList.children.length === 0) {
                tambahBarisIktp('tambah-iktp-list', 'ta_kode', '');
                tambahBarisIktp('tambah-iktp-list', 'ta_kode', '');
            }
        });
    </script>
</body>
</html>