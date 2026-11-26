<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class NilaiAsasController extends BaseController
{
    private function pilihan($db, $rombelId, $mapelId): array
    {
        $rombelId = is_scalar($rombelId) || $rombelId === null ? $rombelId : '';
        $mapelId = is_scalar($mapelId) || $mapelId === null ? $mapelId : '';
        
        $guruId = session()->get('user_id') 
            ?? session()->get('id') 
            ?? session()->get('logged_in') 
            ?? (function_exists('user_id') ? user_id() : 0);

        $tahun = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();
        $tahunId = $tahun['id'] ?? 0;
        $semester = strtolower(trim($tahun['semester'] ?? 'ganjil'));

        $kelas = $db->table('class_rombel cr')
            ->select('cr.id, cr.rombel_name, mc.class_name')
            ->join('master_classes mc', 'mc.id = cr.master_class_id')
            ->where('cr.academic_year_id', $tahunId)
            ->orderBy('mc.id', 'ASC')
            ->orderBy('cr.rombel_name', 'ASC')
            ->get()->getResultArray();

        $selectedRombelId = ($rombelId !== '') ? $rombelId : ($kelas[0]['id'] ?? null);
        $versi = $db->table('schedule_versions')->where('academic_year_id', $tahunId)
            ->where('is_active', 1)->get()->getRowArray();

        $daftarMapel = [];
        $mapelGuruDefault = null;

        if ($versi && $db->tableExists('class_schedules')) {
            $csFields = $db->getFieldNames('class_schedules');
            $kolomGuru = in_array('teacher_id', $csFields) ? 'teacher_id' : (in_array('guru_id', $csFields) ? 'guru_id' : 'user_id');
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
                ->where("cs.{$kolomSubject} IS NOT NULL AND cs.{$kolomSubject} != 0")
                ->groupBy("cs.{$kolomSubject}")
                ->orderBy("s.{$kolomNama}", 'ASC')
                ->get()->getResultArray();

            foreach ($reguler as $m) {
                if (!empty($m['id'])) {
                    $daftarMapel[] = ['id' => 'S_' . $m['id'], 'subject_name' => $m['subject_name'], 'type' => 'reguler'];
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
                    ->where("cs.{$kolomCombined} IS NOT NULL AND cs.{$kolomCombined} != 0")
                    ->groupBy("cs.{$kolomCombined}")
                    ->orderBy("c.combined_name", 'ASC')
                    ->get()->getResultArray();

                foreach ($gabungan as $mg) {
                    if (!empty($mg['id'])) {
                        $daftarMapel[] = ['id' => 'C_' . $mg['id'], 'subject_name' => $mg['combined_name'], 'type' => 'gabungan'];
                    }
                }
            }

            // Cari Mapel Default Guru login
            if ($guruId && $selectedRombelId) {
                $mGuruRombel = $db->table('class_schedules cs')
                    ->select("cs.{$kolomSubject} as subject_id" . ($kolomCombined ? ", cs.{$kolomCombined} as combined_id" : ""))
                    ->where('cs.version_id', $versi['id'])
                    ->where('cs.rombel_id', $selectedRombelId)
                    ->where("cs.{$kolomGuru}", $guruId)
                    ->get()->getRowArray();

                if ($mGuruRombel) {
                    if (!empty($mGuruRombel['subject_id'])) {
                        $mapelGuruDefault = 'S_' . $mGuruRombel['subject_id'];
                    } elseif (!empty($mGuruRombel['combined_id'])) {
                        $mapelGuruDefault = 'C_' . $mGuruRombel['combined_id'];
                    }
                }
            }

            if (!$mapelGuruDefault && $guruId) {
                $mGuruReg = $db->table('class_schedules cs')->select("cs.{$kolomSubject} as id")
                    ->where('cs.version_id', $versi['id'])->where("cs.{$kolomGuru}", $guruId)
                    ->where("cs.{$kolomSubject} IS NOT NULL AND cs.{$kolomSubject} != 0")->get()->getRowArray();

                if ($mGuruReg) {
                    $mapelGuruDefault = 'S_' . $mGuruReg['id'];
                } elseif ($kolomCombined) {
                    $mGuruGab = $db->table('class_schedules cs')->select("cs.{$kolomCombined} as id")
                        ->where('cs.version_id', $versi['id'])->where("cs.{$kolomGuru}", $guruId)
                        ->where("cs.{$kolomCombined} IS NOT NULL AND cs.{$kolomCombined} != 0")->get()->getRowArray();
                    if ($mGuruGab) {
                        $mapelGuruDefault = 'C_' . $mGuruGab['id'];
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
                $daftarMapel[] = ['id' => 'S_' . $ma['id'], 'subject_name' => $ma['subject_name'], 'type' => 'reguler'];
            }
        }

        $selectedMapelId = ($mapelId !== '') ? $mapelId : ($mapelGuruDefault ?? ($daftarMapel[0]['id'] ?? null));
        $aktif = !empty($selectedRombelId) && !empty($selectedMapelId) && in_array($semester, ['ganjil', 'genap'], true);

        $siswaData = [];
        if ($aktif) {
            $userFields = $db->getFieldNames('users');
            $nameCol = in_array('fullname', $userFields) ? 'COALESCE(u.fullname, u.name, u.username)' : (in_array('name', $userFields) ? 'COALESCE(u.name, u.username)' : 'u.username');
            
            $siswaData = $db->table('class_rombel_students crs')
                ->select("u.id as student_id, {$nameCol} as name")
                ->join('users u', 'u.id = crs.student_id')
                ->where('crs.rombel_id', $selectedRombelId)
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
        }

        $scope = ['academic_year_id' => $tahunId, 'semester' => $semester, 'mapel_id' => $selectedMapelId];
        return compact('tahun', 'tahunId', 'semester', 'kelas', 'selectedRombelId', 'daftarMapel', 'selectedMapelId', 'aktif', 'siswaData', 'scope');
    }

    public function index()
    {
        $db = \Config\Database::connect();
        $data = $this->pilihan($db, $this->request->getGet('rombel_id'), $this->request->getGet('mapel_id'));
        $ids = array_merge([0], array_column($data['siswaData'], 'student_id'));

        $rows = $data['aktif'] ? $db->table('nilai_asas')->where($data['scope'])->whereIn('student_id', $ids)->get()->getResultArray() : [];
        $data['nilai'] = array_column($rows, null, 'student_id');

        return view('guru/nilai_asas_manage', $data);
    }

    public function simpanNilai()
{
    $p = $this->request->getPost();
    $db = \Config\Database::connect();
    $data = $this->pilihan($db, $p['rombel_id'] ?? '', $p['mapel_id'] ?? '');

    $kembali = redirect()->to(site_url('guru/nilai-asas') . '?' . http_build_query([
        'rombel_id' => $data['selectedRombelId'],
        'mapel_id'  => $data['selectedMapelId']
    ]));

    if (!$data['aktif'] || (string)$data['tahunId'] !== ($p['academic_year_id'] ?? '') || $data['semester'] !== ($p['semester'] ?? '')) {
        return $kembali->with('error', 'Pilihan kelas, jadwal, atau semester sudah berubah.');
    }

    $weight = filter_var($p['bobot'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
    $roster = array_column($data['siswaData'], null, 'student_id');

    if (($p['form_lengkap'] ?? '') !== '1' || $weight === false || !is_array($p['nilai'] ?? [])) {
        return $kembali->with('error', 'Bobot atau data nilai tidak valid.');
    }

    // Semester Ganjil -> Bulan 12, Genap -> Bulan 6
    $bulanAkhirSemester = ($data['semester'] === 'ganjil') ? 12 : 6;

    $db->transBegin();
    try {
        // 1. Aturan Bobot Mapel (student_id = 0)
        $existingRule = $db->table('nilai_asas')->where($data['scope'])->where('student_id', 0)->get()->getRowArray();
        if ($existingRule) {
            $db->table('nilai_asas')->where('id', $existingRule['id'])->update([
                'bobot_praktik' => $weight,
                'updated_at'    => date('Y-m-d H:i:s')
            ]);
        } else {
            $db->table('nilai_asas')->insert($data['scope'] + [
                'student_id'    => 0,
                'rombel_id'     => null,
                'bobot_praktik' => $weight,
                'praktik'       => null,
                'tulis'         => null,
                'gabungan'      => null,
                'created_at'    => date('Y-m-d H:i:s')
            ]);
        }

        $savedCount = 0;
        $deletedCount = 0;

        // 2. Loop Setiap Siswa dari Input Form
        foreach (($p['nilai'] ?? []) as $id => $pair) {
            if (!isset($roster[$id])) continue;

            $a = trim($pair['praktik'] ?? '');
            $b = trim($pair['tulis'] ?? '');

            // JIKA KEDUA INPUT DIKOSONGKAN: Hapus record dari DB (nilai_asas & nilai_sumatif)
            if ($a === '' && $b === '') {
                $existAsas = $db->table('nilai_asas')->where($data['scope'])->where('student_id', $id)->get()->getRowArray();
                if ($existAsas) {
                    $db->table('nilai_asas')->where('id', $existAsas['id'])->delete();
                    $deletedCount++;
                }

                // Hapus sinkronisasi dari nilai_sumatif
                $existSumatif = $db->table('nilai_sumatif')
                    ->where('student_id', $id)
                    ->where('rombel_id', $data['selectedRombelId'])
                    ->where('academic_year_id', $data['tahunId'])
                    ->where('mapel_id', $data['selectedMapelId'])
                    ->where('bulan', $bulanAkhirSemester)
                    ->get()->getRowArray();

                if ($existSumatif) {
                    $db->table('nilai_sumatif')->where('id', $existSumatif['id'])->delete();
                }

                continue;
            }

            // JIKA ADA SALAH SATU ATAU KEDUA NILAI DIISI: Validasi & Simpan
            if ($a !== '') {
                if (!is_numeric($a) || (float)$a < 0 || (float)$a > 100 || !preg_match('/^\d{1,3}(\.\d{1})?$/D', $a)) {
                    throw new \DomainException('Nilai Praktik harus angka 0–100 (maks 1 desimal).');
                }
            }
            if ($b !== '') {
                if (!is_numeric($b) || (float)$b < 0 || (float)$b > 100 || !preg_match('/^\d{1,3}(\.\d{1})?$/D', $b)) {
                    throw new \DomainException('Nilai Tulis harus angka 0–100 (maks 1 desimal).');
                }
            }

            $praktikVal = ($a !== '') ? (float)$a : null;
            $tulisVal   = ($b !== '') ? (float)$b : null;

            // Perhitungan Nilai Gabungan (Bobot 100% jika hanya 1 nilai diisi)
            if ($praktikVal !== null && $tulisVal === null) {
                $gabunganVal = round($praktikVal, 1);
            } elseif ($praktikVal === null && $tulisVal !== null) {
                $gabunganVal = round($tulisVal, 1);
            } else {
                $gabunganVal = round(($praktikVal * $weight + $tulisVal * (100 - $weight)) / 100, 1);
            }

            $item = $data['scope'] + [
                'student_id'    => $id,
                'rombel_id'     => $data['selectedRombelId'],
                'bobot_praktik' => $weight,
                'praktik'       => $praktikVal,
                'tulis'         => $tulisVal,
                'gabungan'      => $gabunganVal,
                'updated_at'    => date('Y-m-d H:i:s')
            ];

            $existAsas = $db->table('nilai_asas')->where($data['scope'])->where('student_id', $id)->get()->getRowArray();
            if ($existAsas) {
                $db->table('nilai_asas')->where('id', $existAsas['id'])->update($item);
            } else {
                $item['created_at'] = date('Y-m-d H:i:s');
                $db->table('nilai_asas')->insert($item);
            }

            // Update / Insert ke nilai_sumatif
            $existSumatif = $db->table('nilai_sumatif')
                ->where('student_id', $id)
                ->where('rombel_id', $data['selectedRombelId'])
                ->where('academic_year_id', $data['tahunId'])
                ->where('mapel_id', $data['selectedMapelId'])
                ->where('bulan', $bulanAkhirSemester)
                ->get()->getRowArray();

            if ($existSumatif) {
                $db->table('nilai_sumatif')->where('id', $existSumatif['id'])->update([
                    'nilai_angka' => $gabunganVal,
                    'updated_at'  => date('Y-m-d H:i:s')
                ]);
            } else {
                $db->table('nilai_sumatif')->insert([
                    'student_id'       => $id,
                    'rombel_id'        => $data['selectedRombelId'],
                    'mapel_id'         => $data['selectedMapelId'],
                    'academic_year_id' => $data['tahunId'],
                    'bulan'            => $bulanAkhirSemester,
                    'nilai_angka'      => $gabunganVal,
                    'created_at'       => date('Y-m-d H:i:s')
                ]);
            }

            $savedCount++;
        }

        if ($savedCount === 0 && $deletedCount === 0) {
            throw new \DomainException('Tidak ada perubahan data nilai.');
        }

        $db->transCommit();
    } catch (\Throwable $e) {
        $db->transRollback();
        return $kembali->with('error', $e instanceof \DomainException ? $e->getMessage() : 'Penyimpanan gagal. Silakan coba kembali.');
    }

    $pesan = [];
    if ($savedCount > 0) $pesan[] = "$savedCount nilai ASAS berhasil disimpan/diperbarui";
    if ($deletedCount > 0) $pesan[] = "$deletedCount nilai ASAS berhasil dihapus";
    $pesanStr = implode(' dan ', $pesan) . " (sinkron ke nilai sumatif bulan ke-$bulanAkhirSemester).";

    return $kembali->with('success', $pesanStr);
}
}