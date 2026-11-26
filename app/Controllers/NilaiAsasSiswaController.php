<?php

namespace App\Controllers;

use CodeIgniter\Controller;

class NilaiAsasSiswaController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        // 1. Ambil ID Siswa dari Session Login
        $studentId = session()->get('user_id') 
            ?? session()->get('id') 
            ?? (function_exists('user_id') ? user_id() : 0);

        if (!$studentId) {
            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        // 2. Ambil Tahun Ajaran & Semester Aktif
        $tahunRow = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();
        $tahunId = $tahunRow['id'] ?? 0;
        $tahunNama = $tahunRow['academic_year'] ?? date('Y');
        $semester = strtolower(trim($tahunRow['semester'] ?? 'ganjil'));

        if (strpos($tahunNama, '/') === false && is_numeric($tahunNama)) {
            $tahunNama = $tahunNama . '/' . ((int)$tahunNama + 1);
        }

        // 3. Ambil Identitas Siswa & Rombel (Join Eksplisist ke student_profiles)
        $userFields  = $db->getFieldNames('users');
        $nameCol     = in_array('fullname', $userFields) ? 'COALESCE(NULLIF(u.fullname, ""), NULLIF(u.name, ""), u.username)' : (in_array('name', $userFields) ? 'COALESCE(NULLIF(u.name, ""), u.username)' : 'u.username');
        $waliNameCol = in_array('fullname', $userFields) ? 'COALESCE(NULLIF(u_wali.fullname, ""), NULLIF(u_wali.name, ""), u_wali.username)' : (in_array('name', $userFields) ? 'COALESCE(NULLIF(u_wali.name, ""), u_wali.username)' : 'u_wali.username');

        // Deteksi kolom Wali Kelas di class_rombel
        $crFields  = $db->getFieldNames('class_rombel');
        $kolomWali = in_array('teacher_id', $crFields) ? 'teacher_id' 
            : (in_array('guru_id', $crFields) ? 'guru_id' 
            : (in_array('user_id', $crFields) ? 'user_id' 
            : (in_array('homeroom_teacher_id', $crFields) ? 'homeroom_teacher_id' : null)));

        $builder = $db->table('class_rombel_students crs')
            ->select("u.id as student_id, {$nameCol} as name, sp.nis, sp.nisn, crs.rombel_id, cr.rombel_name")
            ->join('users u', 'u.id = crs.student_id')
            ->join('student_profiles sp', 'sp.user_id = u.id', 'left')
            ->join('class_rombel cr', 'cr.id = crs.rombel_id')
            ->where('crs.student_id', $studentId)
            ->where('cr.academic_year_id', $tahunId);

        if ($kolomWali) {
            $builder->select("{$waliNameCol} as wali_kelas")
                    ->join('users u_wali', "u_wali.id = cr.{$kolomWali}", 'left');
        } else {
            $builder->select("'-' as wali_kelas");
        }

        $dataSiswa = $builder->get()->getRowArray();

        if (!$dataSiswa) {
            $userBase = $db->table('users')->where('id', $studentId)->get()->getRowArray();
            $spBase   = $db->table('student_profiles')->where('user_id', $studentId)->get()->getRowArray();
            
            $dataSiswa = [
                'name'       => $userBase['fullname'] ?? $userBase['name'] ?? $userBase['username'] ?? 'Siswa',
                'nis'        => $spBase['nis'] ?? '-',
                'nisn'       => $spBase['nisn'] ?? '-',
                'kelas'      => '-',
                'wali_kelas' => '-',
                'rombel_id'  => 0
            ];
        } else {
            $dataSiswa['kelas'] = trim($dataSiswa['rombel_name'] ?? '-');
        }

        // 4. Ambil Mata Pelajaran dari Jadwal (Exclude BK)
        $versi = $db->table('schedule_versions')->where('academic_year_id', $tahunId)
            ->where('is_active', 1)->get()->getRowArray();

        $isBK = static function($namaMapel) {
            return (bool)preg_match('/bimbingan\s*(dan)?\s*konseling|\bbk\b/i', $namaMapel);
        };

        $daftarMapel = [];
        if ($versi && $db->tableExists('class_schedules')) {
            $csFields = $db->getFieldNames('class_schedules');
            $kolomSubject = in_array('subject_id', $csFields) ? 'subject_id' : 'mapel_id';
            $kolomCombined = in_array('combined_subject_id', $csFields) ? 'combined_subject_id' : null;

            $tabelMapel = $db->tableExists('master_subjects') ? 'master_subjects' : ($db->tableExists('subjects') ? 'subjects' : 'mata_pelajaran');
            $mapelFields = $db->getFieldNames($tabelMapel);
            $kolomNama = in_array('subject_name', $mapelFields) ? 'subject_name' : (in_array('nama_mapel', $mapelFields) ? 'nama_mapel' : 'name');

            // Mapel Reguler (S_)
            $reguler = $db->table('class_schedules cs')
                ->select("cs.{$kolomSubject} as id, s.{$kolomNama} as subject_name")
                ->join("{$tabelMapel} s", "s.id = cs.{$kolomSubject}", 'left')
                ->where('cs.version_id', $versi['id'])
                ->where('cs.rombel_id', $dataSiswa['rombel_id'])
                ->where("cs.{$kolomSubject} IS NOT NULL AND cs.{$kolomSubject} != 0")
                ->groupBy("cs.{$kolomSubject}")
                ->orderBy("s.{$kolomNama}", 'ASC')
                ->get()->getResultArray();

            foreach ($reguler as $m) {
                if (!empty($m['id']) && !$isBK($m['subject_name'] ?? '')) {
                    $daftarMapel['S_' . $m['id']] = $m['subject_name'];
                }
            }

            // Mapel Gabungan (C_)
            if ($kolomCombined && $db->tableExists('schedule_combined_subjects')) {
                $cFields = $db->getFieldNames('schedule_combined_subjects');
                $cSubjectCol = in_array('subject_id', $cFields) ? 'COALESCE(c.subject_id, c.id)' : "c.id";
                $gabungan = $db->table('class_schedules cs')
                    ->select("{$cSubjectCol} as id, c.combined_name")
                    ->join("schedule_combined_subjects c", "c.id = cs.{$kolomCombined}", 'left')
                    ->where('cs.version_id', $versi['id'])
                    ->where('cs.rombel_id', $dataSiswa['rombel_id'])
                    ->where("cs.{$kolomCombined} IS NOT NULL AND cs.{$kolomCombined} != 0")
                    ->groupBy("cs.{$kolomCombined}")
                    ->orderBy("c.combined_name", 'ASC')
                    ->get()->getResultArray();

                foreach ($gabungan as $mg) {
                    if (!empty($mg['id']) && !$isBK($mg['combined_name'] ?? '')) {
                        $daftarMapel['C_' . $mg['id']] = $mg['combined_name'] . ' (Gabungan)';
                    }
                }
            }
        }

        if (empty($daftarMapel)) {
            $tabelMapel = $db->tableExists('master_subjects') ? 'master_subjects' : ($db->tableExists('subjects') ? 'subjects' : 'mata_pelajaran');
            $mapelFields = $db->getFieldNames($tabelMapel);
            $kolomNama = in_array('subject_name', $mapelFields) ? 'subject_name' : (in_array('nama_mapel', $mapelFields) ? 'nama_mapel' : 'name');
            $masterAll = $db->table($tabelMapel)->select("id, {$kolomNama} as subject_name")->orderBy($kolomNama, 'ASC')->get()->getResultArray();
            foreach ($masterAll as $ma) {
                if (!$isBK($ma['subject_name'] ?? '')) {
                    $daftarMapel['S_' . $ma['id']] = $ma['subject_name'];
                }
            }
        }

        // 5. Ambil Nilai ASAS & Aturan Bobot
        $rawNilai = $db->table('nilai_asas')
            ->where('academic_year_id', $tahunId)
            ->where('semester', $semester)
            ->whereIn('student_id', [0, $studentId])
            ->get()->getResultArray();

        $bobotMapel = [];
        $nilaiSiswa = [];

        foreach ($rawNilai as $r) {
            if ((int)$r['student_id'] === 0) {
                $bobotMapel[$r['mapel_id']] = (int)$r['bobot_praktik'];
            } else {
                $nilaiSiswa[$r['mapel_id']] = $r;
            }
        }

        // 6. Matrix Nilai ASAS
        $matrixNilai = [];
        $totalGabungan = 0;
        $countTerisi = 0;

        foreach ($daftarMapel as $mapelKey => $namaMapel) {
            $item = $nilaiSiswa[$mapelKey] ?? null;
            $bobotPrk = $item['bobot_praktik'] ?? ($bobotMapel[$mapelKey] ?? 40);
            $bobotTls = 100 - $bobotPrk;

            $praktik  = ($item && $item['praktik'] !== null) ? (float)$item['praktik'] : null;
            $tulis    = ($item && $item['tulis'] !== null) ? (float)$item['tulis'] : null;
            $gabungan = ($item && $item['gabungan'] !== null) ? (float)$item['gabungan'] : null;

            if ($gabungan !== null) {
                $totalGabungan += $gabungan;
                $countTerisi++;
            }

            $predikat = '-';
            if ($gabungan !== null) {
                if ($gabungan >= 90) $predikat = 'A';
                elseif ($gabungan >= 80) $predikat = 'B';
                elseif ($gabungan >= 70) $predikat = 'C';
                else $predikat = 'D';
            }

            $matrixNilai[] = [
                'mapel_key'     => $mapelKey,
                'nama_mapel'    => $namaMapel,
                'bobot_praktik' => $bobotPrk,
                'bobot_tulis'   => $bobotTls,
                'praktik'       => $praktik,
                'tulis'         => $tulis,
                'gabungan'      => $gabungan,
                'predikat'      => $predikat
            ];
        }

        $rataRata = $countTerisi > 0 ? round($totalGabungan / $countTerisi, 1) : null;

        $dataView = [
            'dataSiswa'     => $dataSiswa,
            'tahun'         => $tahunNama,
            'semester'      => $semester,
            'matrixNilai'   => $matrixNilai,
            'rataRata'      => $rataRata,
            'countTerisi'   => $countTerisi,
            'totalMapel'    => count($matrixNilai)
        ];

        return view('siswa/nilai_asas_index', $dataView);
    }
}