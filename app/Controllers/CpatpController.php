<?php

namespace App\Controllers;

class CpatpController extends BaseController
{
    public function analisis_cp()
    {
        $db = \Config\Database::connect();

        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);
        $tahunAktif = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();

        $classOptions = [];
        $subjectOptions = [];
        $draftElemen = [];
        $analisisData = [];

        $totalJpTersedia = 0;
        $namaMapelAktif = '';
        $namaKelasAktif = '';
        $kolomIdGuru = 'teacher_id';
        $kolomSubjectId = 'subject_id';

        if ($tahunAktif && $userId) {
            // 1. Ambil Pilihan Kelas Berdasarkan Rombel
            $kelasQuery = $db->table('class_rombel cr')
                ->select('mc.id, mc.class_name, mc.curriculum_phase')
                ->join('master_classes mc', 'mc.id = cr.master_class_id')
                ->where('cr.academic_year_id', $tahunAktif['id'])
                ->groupBy('mc.id')
                ->orderBy('mc.class_name', 'ASC')
                ->get()->getResultArray();

            foreach ($kelasQuery as $k) {
                $faseAsli = trim($k['curriculum_phase'] ?? '-');
                $faseBersih = trim(str_ireplace('Fase', '', $faseAsli));
                $classOptions[$k['id']] = ($k['class_name'] ?? '') . ' / ' . $faseBersih;
            }

            // 2. Ambil Pilihan Mapel (Tunggal & Gabungan)
            $csFields = $db->getFieldNames('class_schedules');
            $kolomIdGuru = in_array('teacher_id', $csFields) ? 'teacher_id' : (in_array('guru_id', $csFields) ? 'guru_id' : 'user_id');
            $kolomSubjectId = in_array('subject_id', $csFields) ? 'subject_id' : 'mapel_id';

            $tabelMapel = $db->tableExists('master_subjects') ? 'master_subjects' : 'subjects';
            $mapelFields = $db->getFieldNames($tabelMapel);
            $kolomNamaMapel = in_array('subject_name', $mapelFields) ? 'subject_name' : (in_array('nama_mapel', $mapelFields) ? 'nama_mapel' : 'name');

            $mapelJadwal = $db->table('class_schedules cs')
                ->select("cs.{$kolomSubjectId}, cs.combined_subject_id, ms.{$kolomNamaMapel} as subject_name, c.combined_name")
                ->join("{$tabelMapel} ms", "ms.id = cs.{$kolomSubjectId}", 'left')
                ->join('schedule_combined_subjects c', 'c.id = cs.combined_subject_id', 'left')
                ->where('cs.academic_year_id', $tahunAktif['id'])
                ->where("cs.{$kolomIdGuru}", $userId)
                ->groupStart()
                    ->where("cs.{$kolomSubjectId} IS NOT NULL")
                    ->orWhere('cs.combined_subject_id IS NOT NULL')
                ->groupEnd()
                ->groupBy("cs.{$kolomSubjectId}, cs.combined_subject_id")
                ->get()->getResultArray();

            foreach ($mapelJadwal as $row) {
                if (!empty($row['combined_subject_id'])) {
                    $subjectOptions['C_' . $row['combined_subject_id']] = $row['combined_name'] ?? 'Mapel Gabungan';
                } elseif (!empty($row[$kolomSubjectId])) {
                    $subjectOptions['S_' . $row[$kolomSubjectId]] = $row['subject_name'] ?? 'Mapel Tunggal';
                }
            }
        }

        // 3. Tangkap ID Mapel & Kelas yang sedang dipilih pada filter
        $selectedMapelId = $this->request->getGet('mapel_id') ?? array_key_first($subjectOptions);
        $selectedKelasId = $this->request->getGet('kelas_id') ?? array_key_first($classOptions);

        if ($tahunAktif && $userId && $selectedMapelId && $selectedKelasId) {
            $namaMapelAktif = $subjectOptions[$selectedMapelId] ?? '';
            $namaKelasAktif = $classOptions[$selectedKelasId] ?? '';

            // Hitung Total JP Tersedia (Minimum) dari Jadwal & Kalender Akademik
            $totalJpTersedia = $this->_calculateMinTotalJp(
                $db,
                $userId,
                $tahunAktif,
                $selectedMapelId,
                $selectedKelasId,
                $kolomIdGuru,
                $kolomSubjectId
            );

            // Ambil Data Tabel A: Capaian Pembelajaran (CP)
            // Tanpa filter master_class_id agar otomatis tampil di Kelas 7, 8, dan 9
            $draftElemen = $db->table('kurikulum_cp_drafts')
                ->where('teacher_id', $userId)
                ->where('academic_year_id', $tahunAktif['id'])
                ->where('mapel_id', $selectedMapelId)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();

            // Ambil Data Tabel B: Alur Tujuan Pembelajaran (ATP)
            $analisisData = $db->table('kurikulum_atp_details d')
                ->select('d.*, h.elemen_cp')
                ->join('kurikulum_cp_headers h', 'h.id = d.header_id')
                ->where('h.teacher_id', $userId)
                ->where('h.academic_year_id', $tahunAktif['id'])
                ->where('h.mapel_id', $selectedMapelId)
                ->where('h.master_class_id', $selectedKelasId)
                ->orderBy('h.id', 'ASC')
                ->orderBy('d.id', 'ASC')
                ->get()->getResultArray();

            // Ambil semua IKTP dari tabel kurikulum_atp_iktp lalu tempelkan ke masing-masing baris TP
            $atpIds = array_column($analisisData, 'id');
            $iktpMap = [];
            if (!empty($atpIds) && $db->tableExists('kurikulum_atp_iktp')) {
                $iktpRows = $db->table('kurikulum_atp_iktp')
                    ->whereIn('atp_detail_id', $atpIds)
                    ->orderBy('id', 'ASC')
                    ->get()->getResultArray();

                foreach ($iktpRows as $row) {
                    $iktpMap[$row['atp_detail_id']][] = $row;
                }
            }

            foreach ($analisisData as &$dt) {
                $kodeTpBersih = trim((string) ($dt['kode_tp'] ?? ''));
                $listIktp = $iktpMap[$dt['id']] ?? [];

                // Fallback jika data lama belum punya kode_iktp
                foreach ($listIktp as $idx => &$ik) {
                    if (empty($ik['kode_iktp'])) {
                        $ik['kode_iktp'] = $kodeTpBersih !== '' ? $kodeTpBersih . '.' . ($idx + 1) : (string) ($idx + 1);
                    }
                }
                unset($ik);

                $dt['iktp_list'] = $listIktp;
            }
            unset($dt);
        }

        // ==============================================================
        // AMBIL PENGATURAN MADRASAH & TTD (UNTUK CETAK)
        // ==============================================================
        $namaMadrasah  = $db->tableExists('settings') ? $db->table('settings')->where('key', 'kaldik_lembaga_nama')->get()->getRowArray() : null;
        $titiMangsa    = $db->tableExists('settings') ? $db->table('settings')->where('key', 'kaldik_titi_mangsa')->get()->getRowArray() : null;
        $kepalaSekolah = $db->tableExists('settings') ? $db->table('settings')->where('key', 'kaldik_kepala_nama')->get()->getRowArray() : null;
        $npkKepala     = $db->tableExists('settings') ? $db->table('settings')->where('key', 'kaldik_kepala_npk')->get()->getRowArray() : null;

        // Prioritaskan titi mangsa yang diinput dari modal cetak pada cpatp.php
        $titiMangsaInput = trim((string) $this->request->getGet('titi_mangsa'));
        $titiMangsaFinal = $titiMangsaInput !== ''
            ? $titiMangsaInput
            : ($titiMangsa ? $titiMangsa['value'] : 'Bandung, ' . date('d F Y'));

        $guruNpk = '-';
        $namaGuruCetak = '.....................................';

        if ($db->tableExists('teacher_profiles')) {
            $guruProfile = $db->table('teacher_profiles')->where('user_id', $userId)->get()->getRowArray();
            if ($guruProfile) {
                $guruNpk = $guruProfile['nip'] ?? $guruProfile['npk'] ?? '-';
                $namaGuruCetak = $guruProfile['nama_guru'] ?? $guruProfile['nama'] ?? $guruProfile['full_name'] ?? $namaGuruCetak;
            }
        }

        if ($namaGuruCetak == '.....................................' && $db->tableExists('users')) {
            $userData = $db->table('users')->where('id', $userId)->get()->getRowArray();
            if ($userData) {
                $namaGuruCetak = $userData['fullname'] ?? $userData['name'] ?? $userData['username'] ?? $namaGuruCetak;
            }
        }

        if ($namaGuruCetak == '.....................................') {
            $namaGuruCetak = session()->get('nama_guru') ?? session()->get('fullname') ?? session()->get('name') ?? 'Guru Pengampu';
        }

        $dataView = [
            // Identitas Halaman
            'pageTitle'       => 'Capaian Pembelajaran (CP) & Alur Tujuan Pembelajaran (ATP)',
            'judulBagianA'    => 'A. Capaian Pembelajaran (CP)',
            'judulBagianB'    => 'B. Alur Tujuan Pembelajaran (ATP)',

            // Data Filter & Utama
            'tahunAktif'      => $tahunAktif,
            'classOptions'    => $classOptions,
            'subjectOptions'  => $subjectOptions,
            'draftElemen'     => $draftElemen,
            'analisisData'    => $analisisData,
            'selectedMapelId' => $selectedMapelId,
            'selectedKelasId' => $selectedKelasId,
            'totalJpTersedia' => $totalJpTersedia,
            'namaMapelAktif'  => $namaMapelAktif,
            'namaKelasAktif'  => $namaKelasAktif,

            // Variabel khusus cetak
            'namaMadrasah'    => $namaMadrasah ? $namaMadrasah['value'] : 'MTs MIFTAHUL HUDA (MIMHa)',
            'titiMangsa'      => $titiMangsaFinal,
            'kepalaNama'      => $kepalaSekolah ? $kepalaSekolah['value'] : 'Rully Faizal, S.T.',
            'kepalaNpk'       => $npkKepala ? $npkKepala['value'] : '-',
            'guruNpk'         => $guruNpk,
            'namaGuruCetak'   => $namaGuruCetak,
            'userId'          => $userId
        ];

        if ($this->request->getGet('print') == '1') {
            return view('guru/print_cpatp', $dataView);
        }
        return view('guru/cpatp', $dataView);
    }

    // =========================================================================
    // CRUD TABEL A: CAPAIAN PEMBELAJARAN (CP) -> kurikulum_cp_drafts
    // =========================================================================
    public function save_draft_elemen()
    {
        $db = \Config\Database::connect();
        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);
        $tahunAktif = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();

        if (!$tahunAktif || !$userId) {
            return redirect()->back()->with('error', 'Tahun ajaran aktif atau sesi guru tidak valid.');
        }

        $mapelId = $this->request->getPost('mapel_id');
        $kelasId = $this->request->getPost('master_class_id');
        $namaElemen = trim((string)$this->request->getPost('nama_elemen'));

        if (empty($mapelId) || empty($kelasId) || empty($namaElemen)) {
            return redirect()->back()->with('error', 'Mapel, kelas, dan nama elemen wajib diisi.');
        }

        $data = [
            'teacher_id'       => $userId,
            'academic_year_id' => $tahunAktif['id'],
            'semester'         => $tahunAktif['semester'] ?? 'Ganjil',
            'mapel_id'         => $mapelId,
            'master_class_id'  => $kelasId,
            'nama_elemen'      => $namaElemen,
            'deskripsi_cp'     => $this->request->getPost('deskripsi_cp'),
            'created_at'       => date('Y-m-d H:i:s')
        ];

        $db->table('kurikulum_cp_drafts')->insert($data);

        return redirect()->to(base_url("guru/cpatp?mapel_id={$mapelId}&kelas_id={$kelasId}"))
                         ->with('success', 'Elemen CP berhasil disimpan ke tabel.');
    }

    public function update_draft_elemen()
    {
        $db = \Config\Database::connect();
        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);

        $id = $this->request->getPost('draft_id');
        $mapelId = $this->request->getPost('mapel_id');
        $kelasId = $this->request->getPost('master_class_id');
        $namaElemenBaru = trim((string)$this->request->getPost('nama_elemen'));
        $deskripsiBaru  = $this->request->getPost('deskripsi_cp');

        $draftLama = $db->table('kurikulum_cp_drafts')
            ->where('id', $id)
            ->where('teacher_id', $userId)
            ->get()->getRowArray();

        if (!$draftLama) {
            return redirect()->to(base_url("guru/cpatp?mapel_id={$mapelId}&kelas_id={$kelasId}"))
                             ->with('error', 'Data Elemen CP tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $db->table('kurikulum_cp_drafts')
            ->where('id', $id)
            ->where('teacher_id', $userId)
            ->update([
                'nama_elemen'  => $namaElemenBaru,
                'deskripsi_cp' => $deskripsiBaru
            ]);

        // Sinkronkan nama elemen & teks CP asli di seluruh header kelas yang terkait
        $db->table('kurikulum_cp_headers')
           ->where([
               'teacher_id'       => $draftLama['teacher_id'],
               'academic_year_id' => $draftLama['academic_year_id'],
               'mapel_id'         => $draftLama['mapel_id'],
               'elemen_cp'        => $draftLama['nama_elemen']
           ])
           ->update([
               'elemen_cp'    => $namaElemenBaru,
               'teks_cp_asli' => $deskripsiBaru
           ]);

        return redirect()->to(base_url("guru/cpatp?mapel_id={$mapelId}&kelas_id={$kelasId}"))
                         ->with('success', 'Elemen CP berhasil diperbarui.');
    }

    public function delete_draft_elemen($id)
    {
        $db = \Config\Database::connect();
        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);

        $draft = $db->table('kurikulum_cp_drafts')
            ->where('id', $id)
            ->where('teacher_id', $userId)
            ->get()->getRowArray();

        if (!$draft) {
            return redirect()->back()->with('error', 'Data Draft Elemen CP tidak ditemukan.');
        }

        // Hanya hapus data CP di Tabel A tanpa menghapus turunannya (header & ATP)
        $db->table('kurikulum_cp_drafts')
            ->where('id', $id)
            ->where('teacher_id', $userId)
            ->delete();

        return redirect()->back()->with('success', 'Draft Elemen CP berhasil dihapus. Data ATP turunannya tetap aman.');
    }

    /**
     * FUNGSI PRIVATE: Mencari Total JP paling sedikit dari suatu tingkat kelas (berdasarkan Jadwal & Kaldik).
     */
    private function _calculateMinTotalJp($db, $userId, $tahunAktif, $selectedMapelId, $selectedKelasId, $kolomIdGuru, $kolomSubjectId)
    {
        $jadwalAktif = $db->table('schedule_versions')
            ->where('academic_year_id', $tahunAktif['id'])
            ->where('is_active', 1)
            ->get()->getRowArray();

        if (!$jadwalAktif) return 0;

        $isCombined = (strpos($selectedMapelId, 'C_') === 0);
        $realSubjectId = str_replace(['S_', 'C_'], '', $selectedMapelId);

        $builder = $db->table('class_schedules cs')
            ->select('cs.rombel_id')
            ->join('class_rombel r', 'r.id = cs.rombel_id')
            ->where('cs.version_id', $jadwalAktif['id'])
            ->where("cs.{$kolomIdGuru}", $userId)
            ->where('r.master_class_id', $selectedKelasId);

        if ($isCombined) {
            $builder->where('cs.combined_subject_id', $realSubjectId);
        } else {
            $builder->where("cs.{$kolomSubjectId}", $realSubjectId);
        }

        $rombels = $builder->groupBy('cs.rombel_id')->get()->getResultArray();
        if (empty($rombels)) return 0;

        $tahunSplit = explode('/', $tahunAktif['academic_year']);
        $tahunStart = (int)trim($tahunSplit[0]);
        $tahunEnd = isset($tahunSplit[1]) ? (int)trim($tahunSplit[1]) : $tahunStart + 1;
        $isGanjil = strtolower($tahunAktif['semester']) == 'ganjil';
        $bulanList = $isGanjil ? [7, 8, 9, 10, 11, 12] : [1, 2, 3, 4, 5, 6];
        $hariNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat'];

        $kaldikEvents = $db->tableExists('academic_calendars')
            ? $db->table('academic_calendars')
                ->where('academic_year_id', $tahunAktif['id'])
                ->where('class_id', $selectedKelasId)
                ->get()->getResultArray()
            : [];

        $minTotalJp = null;

        foreach ($rombels as $rombel) {
            $schBuilder = $db->table('class_schedules cs')
                ->join('schedule_time_slots ts', 'ts.id = cs.slot_id')
                ->where('cs.version_id', $jadwalAktif['id'])
                ->where('cs.rombel_id', $rombel['rombel_id'])
                ->where("cs.{$kolomIdGuru}", $userId);

            if ($isCombined) {
                $schBuilder->where('cs.combined_subject_id', $realSubjectId);
            } else {
                $schBuilder->where("cs.{$kolomSubjectId}", $realSubjectId);
            }

            $schedules = $schBuilder->get()->getResultArray();
            $jpPerHari = ['Senin' => 0, 'Selasa' => 0, 'Rabu' => 0, 'Kamis' => 0, 'Jumat' => 0];

            foreach ($schedules as $sch) {
                if (isset($jpPerHari[$sch['day_name']])) {
                    $jpPerHari[$sch['day_name']] += 1;
                }
            }

            $grandTotalJp = 0;
            foreach ($bulanList as $bln) {
                $tahunTerkait = $isGanjil ? $tahunStart : $tahunEnd;
                $jmlHariBulan = cal_days_in_month(CAL_GREGORIAN, $bln, $tahunTerkait);

                $hebBulanIni = ['Senin' => 0, 'Selasa' => 0, 'Rabu' => 0, 'Kamis' => 0, 'Jumat' => 0];
                for ($d = 1; $d <= $jmlHariBulan; $d++) {
                    $dateStr = sprintf('%04d-%02d-%02d', $tahunTerkait, $bln, $d);
                    $dayOfWeek = date('N', strtotime($dateStr));
                    if ($dayOfWeek <= 5) {
                        $isLibur = false;
                        foreach ($kaldikEvents as $ev) {
                            if ($dateStr >= $ev['start_date'] && $dateStr <= $ev['end_date']) {
                                $isLibur = true;
                                break;
                            }
                        }
                        if (!$isLibur) {
                            $hebBulanIni[$hariNames[$dayOfWeek]]++;
                        }
                    }
                }
                foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari) {
                    $grandTotalJp += ($hebBulanIni[$hari] * $jpPerHari[$hari]);
                }
            }

            if ($minTotalJp === null || $grandTotalJp < $minTotalJp) {
                $minTotalJp = $grandTotalJp;
            }
        }

        return $minTotalJp ?? 0;
    }

    /**
     * FUNGSI PRIVATE: Menyusun array IKTP beserta kode otomatis berdasarkan Kode TP
     * Contoh: kode_tp = "7.1" -> "7.1.1", "7.1.2", dst.
     */
    private function _buildIktpList(string $kodeTp, array $iktpDeskripsi): array
    {
        $kodeTpBersih = trim($kodeTp);
        $hasil = [];
        $nomor = 1;

        foreach ($iktpDeskripsi as $teks) {
            $teksTrim = trim((string) $teks);
            if ($teksTrim === '') {
                continue;
            }

            $kodeIktp = $kodeTpBersih !== '' ? $kodeTpBersih . '.' . $nomor : (string) $nomor;

            $hasil[] = [
                'kode_iktp'        => $kodeIktp,
                'deskripsi_iktp'   => $teksTrim,
                'urutan_pertemuan' => 1,
            ];
            $nomor++;
        }

        return $hasil;
    }

    // =========================================================================
    // CRUD TABEL B: ALUR TUJUAN PEMBELAJARAN (ATP) -> kurikulum_atp_details
    //               & MULTI-IKTP -> kurikulum_atp_iktp
    // =========================================================================
    public function save_analisis_manual()
    {
        $db = \Config\Database::connect();
        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);
        $tahunAktif = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();

        $mapelId = $this->request->getPost('mapel_id');
        $kelasId = $this->request->getPost('master_class_id');
        $draftId = $this->request->getPost('draft_id');

        if (!$tahunAktif || !$userId || !$draftId) {
            return redirect()->back()->with('error', 'Data tidak lengkap untuk menyimpan ATP.');
        }

        $draft = $db->table('kurikulum_cp_drafts')
            ->where('id', $draftId)
            ->where('teacher_id', $userId)
            ->get()->getRowArray();

        if (!$draft) {
            return redirect()->back()->with('error', 'Elemen CP yang dipilih tidak ditemukan.');
        }

        $header = $db->table('kurikulum_cp_headers')
            ->where([
                'teacher_id'       => $userId,
                'academic_year_id' => $tahunAktif['id'],
                'mapel_id'         => $mapelId,
                'master_class_id'  => $kelasId,
                'elemen_cp'        => $draft['nama_elemen']
            ])->get()->getRowArray();

        if (!$header) {
            $db->table('kurikulum_cp_headers')->insert([
                'academic_year_id' => $tahunAktif['id'],
                'master_class_id'  => $kelasId,
                'mapel_id'         => $mapelId,
                'teacher_id'       => $userId,
                'elemen_cp'        => $draft['nama_elemen'],
                'teks_cp_asli'     => $draft['deskripsi_cp'],
                'created_at'       => date('Y-m-d H:i:s')
            ]);
            $headerId = $db->insertID();
        } else {
            $headerId = $header['id'];
        }

        $kodeTp = trim((string) $this->request->getPost('kode_tp'));
        $iktpDeskripsi = $this->request->getPost('iktp_deskripsi') ?? [];
        $iktpListBersih = $this->_buildIktpList($kodeTp, is_array($iktpDeskripsi) ? $iktpDeskripsi : []);

        // Simpan teks gabungan sebagai backup di kolom iktp lama
        $iktpBackupText = implode("\n", array_map(
            fn($item) => $item['kode_iktp'] . ' ' . $item['deskripsi_iktp'],
            $iktpListBersih
        ));

        $db->table('kurikulum_atp_details')->insert([
            'header_id'           => $headerId,
            'kode_tp'             => $kodeTp,
            'tujuan_pembelajaran' => $this->request->getPost('tujuan_pembelajaran'),
            'iktp'                => $iktpBackupText,
            'insersi_kbc'         => $this->request->getPost('insersi_kbc') ?? $this->request->getPost('lingkup_materi'),
            'estimasi_jp'         => (int) $this->request->getPost('estimasi_jp'),
            'jumlah_pertemuan'    => max(1, (int) $this->request->getPost('jumlah_pertemuan')),
            'pendekatan_kktp'     => $this->request->getPost('pendekatan_kktp') ?? $this->request->getPost('aktivitas'),
            'created_at'          => date('Y-m-d H:i:s')
        ]);

        $atpDetailId = $db->insertID();
        if ($atpDetailId && !empty($iktpListBersih) && $db->tableExists('kurikulum_atp_iktp')) {
            foreach ($iktpListBersih as $item) {
                $db->table('kurikulum_atp_iktp')->insert([
                    'atp_detail_id'    => $atpDetailId,
                    'kode_iktp'        => $item['kode_iktp'],
                    'deskripsi_iktp'   => $item['deskripsi_iktp'],
                    'urutan_pertemuan' => $item['urutan_pertemuan'],
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Data ATP dan IKTP berhasil ditambahkan.');
    }

    public function update_analisis_manual()
    {
        $db = \Config\Database::connect();
        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);
        $tahunAktif = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();

        $detailId = $this->request->getPost('detail_id');
        $mapelId = $this->request->getPost('mapel_id');
        $kelasId = $this->request->getPost('master_class_id');
        $draftId = $this->request->getPost('draft_id');

        if (!$tahunAktif || !$userId || !$detailId || !$draftId) {
            return redirect()->back()->with('error', 'Data tidak lengkap untuk memperbarui ATP.');
        }

        $draft = $db->table('kurikulum_cp_drafts')
            ->where('id', $draftId)
            ->where('teacher_id', $userId)
            ->get()->getRowArray();

        if (!$draft) {
            return redirect()->back()->with('error', 'Elemen CP yang dipilih tidak ditemukan.');
        }

        $detailLama = $db->table('kurikulum_atp_details d')
            ->select('d.id, d.header_id')
            ->join('kurikulum_cp_headers h', 'h.id = d.header_id')
            ->where('d.id', $detailId)
            ->where('h.teacher_id', $userId)
            ->get()->getRowArray();

        if (!$detailLama) {
            return redirect()->back()->with('error', 'Data ATP tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $header = $db->table('kurikulum_cp_headers')
            ->where([
                'teacher_id'       => $userId,
                'academic_year_id' => $tahunAktif['id'],
                'mapel_id'         => $mapelId,
                'master_class_id'  => $kelasId,
                'elemen_cp'        => $draft['nama_elemen']
            ])->get()->getRowArray();

        if (!$header) {
            $db->table('kurikulum_cp_headers')->insert([
                'academic_year_id' => $tahunAktif['id'],
                'master_class_id'  => $kelasId,
                'mapel_id'         => $mapelId,
                'teacher_id'       => $userId,
                'elemen_cp'        => $draft['nama_elemen'],
                'teks_cp_asli'     => $draft['deskripsi_cp'],
                'created_at'       => date('Y-m-d H:i:s')
            ]);
            $headerId = $db->insertID();
        } else {
            $headerId = $header['id'];
        }

        $kodeTp = trim((string) $this->request->getPost('kode_tp'));
        $iktpDeskripsi = $this->request->getPost('iktp_deskripsi') ?? [];
        $iktpListBersih = $this->_buildIktpList($kodeTp, is_array($iktpDeskripsi) ? $iktpDeskripsi : []);

        // Simpan teks gabungan sebagai backup di kolom iktp lama
        $iktpBackupText = implode("\n", array_map(
            fn($item) => $item['kode_iktp'] . ' ' . $item['deskripsi_iktp'],
            $iktpListBersih
        ));

        $db->table('kurikulum_atp_details')->where('id', $detailId)->update([
            'header_id'           => $headerId,
            'kode_tp'             => $kodeTp,
            'tujuan_pembelajaran' => $this->request->getPost('tujuan_pembelajaran'),
            'iktp'                => $iktpBackupText,
            'insersi_kbc'         => $this->request->getPost('insersi_kbc') ?? $this->request->getPost('lingkup_materi'),
            'estimasi_jp'         => (int) $this->request->getPost('estimasi_jp'),
            'jumlah_pertemuan'    => max(1, (int) $this->request->getPost('jumlah_pertemuan')),
            'pendekatan_kktp'     => $this->request->getPost('pendekatan_kktp') ?? $this->request->getPost('aktivitas'),
            'updated_at'          => date('Y-m-d H:i:s')
        ]);

        // Reset lalu simpan ulang seluruh IKTP milik TP ini beserta kode otomatisnya
        if ($db->tableExists('kurikulum_atp_iktp')) {
            $db->table('kurikulum_atp_iktp')->where('atp_detail_id', $detailId)->delete();
            foreach ($iktpListBersih as $item) {
                $db->table('kurikulum_atp_iktp')->insert([
                    'atp_detail_id'    => $detailId,
                    'kode_iktp'        => $item['kode_iktp'],
                    'deskripsi_iktp'   => $item['deskripsi_iktp'],
                    'urutan_pertemuan' => $item['urutan_pertemuan'],
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);
            }
        }

        // Bersihkan header lama jika sudah tidak punya detail lagi
        if ($detailLama['header_id'] != $headerId) {
            $sisaLama = $db->table('kurikulum_atp_details')->where('header_id', $detailLama['header_id'])->countAllResults();
            if ($sisaLama == 0) {
                $db->table('kurikulum_cp_headers')->where('id', $detailLama['header_id'])->delete();
            }
        }

        return redirect()->back()->with('success', 'Data ATP dan IKTP berhasil diperbarui.');
    }

    public function delete_analisis_manual($id)
    {
        $db = \Config\Database::connect();
        $userId = session()->has('user_id') ? session()->get('user_id') : (function_exists('user_id') ? user_id() : 0);

        $detail = $db->table('kurikulum_atp_details d')
            ->select('d.id, d.header_id')
            ->join('kurikulum_cp_headers h', 'h.id = d.header_id')
            ->where('d.id', $id)
            ->where('h.teacher_id', $userId)
            ->get()->getRowArray();

        if ($detail) {
            $headerId = $detail['header_id'];

            // Hapus seluruh IKTP terkait secara manual terlebih dahulu
            if ($db->tableExists('kurikulum_atp_iktp')) {
                $db->table('kurikulum_atp_iktp')->where('atp_detail_id', $id)->delete();
            }

            $db->table('kurikulum_atp_details')->where('id', $id)->delete();

            $cekSisaDetail = $db->table('kurikulum_atp_details')->where('header_id', $headerId)->countAllResults();
            if ($cekSisaDetail == 0) {
                $db->table('kurikulum_cp_headers')->where('id', $headerId)->delete();
            }
            return redirect()->back()->with('success', 'Data ATP beserta IKTP-nya berhasil dihapus.');
        }

        return redirect()->back()->with('error', 'Data ATP tidak ditemukan.');
    }
}