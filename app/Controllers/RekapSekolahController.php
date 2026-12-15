<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use Config\Database;

class RekapSekolahController extends BaseController
{
    public function index()
    {
        $data = $this->getRekapData();
        return view('admin/rekap_sekolah/index', $data);
    }

    public function presentasi()
    {
        $data = $this->getRekapData();
        return view('admin/rekap_sekolah/presentasi', $data);
    }

    private function getRekapData()
    {
        $db      = Database::connect();
        $request = \Config\Services::request();

        // =========================================================
        // 1. AMBIL FILTER DARI URL (GET) & TENTUKAN TAHUN AJARAN
        // =========================================================
        $tipe_filter = $request->getGet('tipe_filter') ?? 'bulan';
        $bulan       = $request->getGet('bulan') ?? date('m');
        $semester    = $request->getGet('semester') ?? 'ganjil';
        $tahun       = (int)($request->getGet('tahun') ?? date('Y'));

        $namaBulan = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];

        if ($tipe_filter === 'semester') {
            if ($semester === 'ganjil') {
                $bulan_array    = ['07', '08', '09', '10', '11', '12'];
                $semesterDb     = 'Ganjil';
                $tahunAjaranStr = $tahun . '/' . ($tahun + 1);
            } else {
                $bulan_array    = ['01', '02', '03', '04', '05', '06'];
                $semesterDb     = 'Genap';
                $tahunAjaranStr = ($tahun - 1) . '/' . $tahun;
            }
            $cekHari = $db->table('hari_efektif')
                          ->whereIn('bulan', $bulan_array)
                          ->where('tahun', $tahun)
                          ->selectSum('jumlah_hari')
                          ->get()->getRowArray();
            $hariEfektif = $cekHari['jumlah_hari'] ? (int) $cekHari['jumlah_hari'] : 0;
            $periodeTeks = 'Semester ' . ucfirst($semester) . ' Tahun ' . $tahun;
        } else {
            $bulan_array    = [$bulan];
            $isGanjil       = in_array($bulan, ['07', '08', '09', '10', '11', '12']);
            $semesterDb     = $isGanjil ? 'Ganjil' : 'Genap';
            $tahunAjaranStr = $isGanjil ? $tahun . '/' . ($tahun + 1) : ($tahun - 1) . '/' . $tahun;

            $cekHari = $db->table('hari_efektif')
                          ->where('bulan', $bulan)
                          ->where('tahun', $tahun)
                          ->get()->getRowArray();
            $hariEfektif = $cekHari ? (int) $cekHari['jumlah_hari'] : 0;
            $periodeTeks = 'Bulan ' . ($namaBulan[$bulan] ?? '') . ' ' . $tahun;
        }

        // Cari ID Tahun Ajaran yang cocok dengan periode filter
        $cekTahunAjaran = $db->table('academic_years')
                             ->where('academic_year', $tahunAjaranStr)
                             ->where('semester', $semesterDb)
                             ->get()->getRowArray();

        if (!$cekTahunAjaran) {
            $cekTahunAjaran = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();
        }
        $idTahunAjaran = $cekTahunAjaran ? (int)$cekTahunAjaran['id'] : 0;

        // =========================================================
        // 2. LOGIKA REKAP ABSENSI
        // =========================================================
        $daftarRombel = $db->table('class_rombel')
                           ->where('academic_year_id', $idTahunAjaran)
                           ->orderBy('rombel_name', 'ASC')
                           ->get()->getResultArray();

        // Hitung Jumlah Siswa Laki-laki, Perempuan, & Total pada Tahun Ajaran terpilih
        $totalSiswaL = 0;
        $totalSiswaP = 0;
        $totalSiswa  = 0;

        $rombelIdsAwal = array_column($daftarRombel, 'id');
        if (!empty($rombelIdsAwal)) {
            $listSiswaRombel = $db->table('class_rombel_students crs')
                                  ->select('DISTINCT(crs.student_id) as student_id, sp.gender')
                                  ->join('student_profiles sp', 'sp.user_id = crs.student_id', 'left')
                                  ->whereIn('crs.rombel_id', $rombelIdsAwal)
                                  ->get()->getResultArray();

            foreach ($listSiswaRombel as $sw) {
                $jk = strtoupper(trim((string)($sw['gender'] ?? '')));
                if ($jk === 'L') {
                    $totalSiswaL++;
                } elseif ($jk === 'P') {
                    $totalSiswaP++;
                }
                $totalSiswa++;
            }
        }

        $rekapAbsensi  = [];
        $tingkatCounts = [];
        $rekapTingkat  = [];

        $totalTargetSekolah = 0;
        $totalSemuaH = 0; $totalSemuaS = 0; $totalSemuaI = 0; $totalSemuaA = 0; $totalSemuaT = 0;

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            preg_match('/\d+/', $rombel['rombel_name'], $matches);
            $tingkat = $matches[0] ?? 'Lainnya';

            $jumlahSiswa = $db->table('class_rombel_students')->where('rombel_id', $rombel_id)->countAllResults();
            $targetKehadiran = $jumlahSiswa * $hariEfektif;
            $totalTargetSekolah += $targetKehadiran;

            $absen = $db->table('absensi a')
                        ->join('absensi_details ad', 'a.id = ad.absensi_id')
                        ->select('
                            SUM(CASE WHEN ad.status = "H" THEN 1 ELSE 0 END) as total_h,
                            SUM(CASE WHEN ad.status = "S" THEN 1 ELSE 0 END) as total_s,
                            SUM(CASE WHEN ad.status = "I" THEN 1 ELSE 0 END) as total_i,
                            SUM(CASE WHEN ad.status = "A" THEN 1 ELSE 0 END) as total_a,
                            SUM(CASE WHEN ad.keterlambatan_menit > 0 THEN 1 ELSE 0 END) as total_t
                        ')
                        ->where('a.rombel_id', $rombel_id)
                        ->whereIn('MONTH(a.tanggal)', $bulan_array)
                        ->where('YEAR(a.tanggal)', $tahun)
                        ->get()->getRowArray();

            $h = (int)($absen['total_h'] ?? 0);
            $s = (int)($absen['total_s'] ?? 0);
            $i = (int)($absen['total_i'] ?? 0);
            $a = (int)($absen['total_a'] ?? 0);
            $t = (int)($absen['total_t'] ?? 0);

            $totalSemuaH += $h; $totalSemuaS += $s; $totalSemuaI += $i; $totalSemuaA += $a; $totalSemuaT += $t;

            $rekapAbsensi[] = [
                'rombel_name' => $rombel['rombel_name'],
                'tingkat'     => $tingkat,
                'persen_h'    => $targetKehadiran > 0 ? ($h / $targetKehadiran) * 100 : 0,
                'persen_s'    => $targetKehadiran > 0 ? ($s / $targetKehadiran) * 100 : 0,
                'jumlah_s'    => $s,
                'persen_i'    => $targetKehadiran > 0 ? ($i / $targetKehadiran) * 100 : 0,
                'jumlah_i'    => $i,
                'persen_a'    => $targetKehadiran > 0 ? ($a / $targetKehadiran) * 100 : 0,
                'jumlah_a'    => $a,
                'persen_t'    => $targetKehadiran > 0 ? ($t / $targetKehadiran) * 100 : 0,
            ];

            if (!isset($tingkatCounts[$tingkat])) {
                $tingkatCounts[$tingkat] = 0;
                $rekapTingkat[$tingkat] = ['h' => 0, 'target' => 0];
            }
            $tingkatCounts[$tingkat]++;
            $rekapTingkat[$tingkat]['h'] += $h;
            $rekapTingkat[$tingkat]['target'] += $targetKehadiran;
        }

        $allHariEfektif = $db->table('hari_efektif')->where('tahun', $tahun)->get()->getResultArray();
        $hariEfektifList = [];
        foreach ($allHariEfektif as $h) {
            $hariEfektifList[$h['bulan']] = $h['jumlah_hari'];
        }

        // =========================================================
        // 3. LOGIKA REKAP KEPATUHAN
        // =========================================================
        $total_sekolah_seragam = 0; $total_sekolah_atribut = 0;
        $total_sekolah_bersih  = 0; $total_sekolah_lambat  = 0;
        $total_sekolah_aturan  = 0; $total_sekolah_masjid  = 0;
        $rekapKepatuhan = [];

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $kepatuhan = $db->table('kepatuhan')
                            ->select('
                                SUM(seragam) as seragam,
                                SUM(atribut) as atribut,
                                SUM(bersih_diri) as bersih_diri,
                                SUM(terlambat) as terlambat,
                                SUM(aturan_kelas) as aturan_kelas,
                                SUM(masjid) as masjid,
                                GROUP_CONCAT(keterangan SEPARATOR ", ") as keterangan
                            ')
                            ->where('rombel_id', $rombel_id)
                            ->whereIn('MONTH(tanggal)', $bulan_array)
                            ->where('YEAR(tanggal)', $tahun)
                            ->get()->getRowArray();

            $s  = (int)($kepatuhan['seragam'] ?? 0);
            $a  = (int)($kepatuhan['atribut'] ?? 0);
            $b  = (int)($kepatuhan['bersih_diri'] ?? 0);
            $t  = (int)($kepatuhan['terlambat'] ?? 0);
            $ak = (int)($kepatuhan['aturan_kelas'] ?? 0);
            $m  = (int)($kepatuhan['masjid'] ?? 0);
            $ket = $kepatuhan['keterangan'] ?? '';

            $total_sekolah_seragam += $s;
            $total_sekolah_atribut += $a;
            $total_sekolah_bersih  += $b;
            $total_sekolah_lambat  += $t;
            $total_sekolah_aturan  += $ak;
            $total_sekolah_masjid  += $m;

            $rekapKepatuhan[] = [
                'rombel_name'  => $rombel['rombel_name'],
                'seragam'      => $s,
                'atribut'      => $a,
                'bersih_diri'  => $b,
                'terlambat'    => $t,
                'aturan_kelas' => $ak,
                'masjid'       => $m,
                'keterangan'   => $ket
            ];
        }

        $grand_total_kasus = $total_sekolah_seragam + $total_sekolah_atribut + $total_sekolah_bersih + $total_sekolah_lambat + $total_sekolah_aturan + $total_sekolah_masjid;

        // =========================================================
        // 3B. LOGIKA REKAP YAUMIYAH
        // =========================================================
        $rekapYaumiyah = [];
        $targetHarian   = $hariEfektif;
        $targetMingguan = ceil($hariEfektif / 5);

        $jumlahBulanAktif = count($bulan_array);
        $targetShaum = $jumlahBulanAktif * 2;
        if ($jumlahBulanAktif == 1 && $hariEfektif <= 15) {
            $targetShaum = 1;
        }

        $sum_kelas_p = [
            'dzuhur' => 0, 'ashar' => 0, 'bakdiah' => 0, 'duha' => 0,
            'tahajud' => 0, 'tilawah' => 0, 'infaq' => 0, 'shaum' => 0, 'literasi' => 0
        ];
        $jumlahKelasAktif = 0;

        $calcP = function ($total, $target) {
            if ($target == 0) return 0;
            $p = ($total / $target) * 100;
            return $p > 100 ? 100 : $p;
        };

        foreach ($daftarRombel as $rombel) {
            $rombel_id   = $rombel['id'];
            $jumlahSiswa = $db->table('class_rombel_students')->where('rombel_id', $rombel_id)->countAllResults();

            $sum_siswa_p = [
                'dz' => 0, 'as' => 0, 'bd' => 0, 'dh' => 0,
                'th' => 0, 'tl' => 0, 'if' => 0, 'sh' => 0, 'lt' => 0
            ];

            if ($jumlahSiswa > 0) {
                $yDataSiswa = $db->table('yaumiyah y')
                            ->join('class_rombel_students crs', 'crs.student_id = y.student_id')
                            ->select('
                                y.student_id,
                                SUM(y.dzuhur) as t_dz, SUM(y.ashar) as t_as, SUM(y.bakdiah_dzuhur) as t_bd,
                                SUM(y.duha) as t_dh, SUM(y.tahajud) as t_th, SUM(y.tilawah) as t_tl,
                                SUM(y.infaq) as t_if, SUM(y.shaum) as t_sh, SUM(y.literasi) as t_lt
                            ')
                            ->where('crs.rombel_id', $rombel_id)
                            ->whereIn('MONTH(y.tanggal)', $bulan_array)
                            ->where('YEAR(y.tanggal)', $tahun)
                            ->where('DAYOFWEEK(y.tanggal) !=', 1)
                            ->where('DAYOFWEEK(y.tanggal) !=', 7)
                            ->groupBy('y.student_id')
                            ->get()->getResultArray();

                foreach ($yDataSiswa as $siswa) {
                    $sum_siswa_p['dz'] += $calcP((int)($siswa['t_dz'] ?? 0), $targetHarian);
                    $sum_siswa_p['as'] += $calcP((int)($siswa['t_as'] ?? 0), $targetHarian);
                    $sum_siswa_p['bd'] += $calcP((int)($siswa['t_bd'] ?? 0), $targetHarian);
                    $sum_siswa_p['dh'] += $calcP((int)($siswa['t_dh'] ?? 0), $targetHarian);
                    $sum_siswa_p['th'] += $calcP((int)($siswa['t_th'] ?? 0), $targetMingguan);
                    $sum_siswa_p['tl'] += $calcP((int)($siswa['t_tl'] ?? 0), $targetHarian);
                    $sum_siswa_p['if'] += $calcP((int)($siswa['t_if'] ?? 0), $targetMingguan);
                    $sum_siswa_p['sh'] += $calcP((int)($siswa['t_sh'] ?? 0), $targetShaum);
                    $sum_siswa_p['lt'] += $calcP((int)($siswa['t_lt'] ?? 0), $targetHarian);
                }

                $jumlahKelasAktif++;
            }

            $rata_kls_dz = $jumlahSiswa > 0 ? ($sum_siswa_p['dz'] / $jumlahSiswa) : 0;
            $rata_kls_as = $jumlahSiswa > 0 ? ($sum_siswa_p['as'] / $jumlahSiswa) : 0;
            $rata_kls_bd = $jumlahSiswa > 0 ? ($sum_siswa_p['bd'] / $jumlahSiswa) : 0;
            $rata_kls_dh = $jumlahSiswa > 0 ? ($sum_siswa_p['dh'] / $jumlahSiswa) : 0;
            $rata_kls_th = $jumlahSiswa > 0 ? ($sum_siswa_p['th'] / $jumlahSiswa) : 0;
            $rata_kls_tl = $jumlahSiswa > 0 ? ($sum_siswa_p['tl'] / $jumlahSiswa) : 0;
            $rata_kls_if = $jumlahSiswa > 0 ? ($sum_siswa_p['if'] / $jumlahSiswa) : 0;
            $rata_kls_sh = $jumlahSiswa > 0 ? ($sum_siswa_p['sh'] / $jumlahSiswa) : 0;
            $rata_kls_lt = $jumlahSiswa > 0 ? ($sum_siswa_p['lt'] / $jumlahSiswa) : 0;

            $rekapYaumiyah[] = [
                'rombel_name' => $rombel['rombel_name'],
                'p_dzuhur'    => $rata_kls_dz,
                'p_ashar'     => $rata_kls_as,
                'p_bakdiah'   => $rata_kls_bd,
                'p_duha'      => $rata_kls_dh,
                'p_tahajud'   => $rata_kls_th,
                'p_tilawah'   => $rata_kls_tl,
                'p_infaq'     => $rata_kls_if,
                'p_shaum'     => $rata_kls_sh,
                'p_literasi'  => $rata_kls_lt,
            ];

            if ($jumlahSiswa > 0) {
                $sum_kelas_p['dzuhur']   += $rata_kls_dz;
                $sum_kelas_p['ashar']    += $rata_kls_as;
                $sum_kelas_p['bakdiah']  += $rata_kls_bd;
                $sum_kelas_p['duha']     += $rata_kls_dh;
                $sum_kelas_p['tahajud']  += $rata_kls_th;
                $sum_kelas_p['tilawah']  += $rata_kls_tl;
                $sum_kelas_p['infaq']    += $rata_kls_if;
                $sum_kelas_p['shaum']    += $rata_kls_sh;
                $sum_kelas_p['literasi'] += $rata_kls_lt;
            }
        }

        $rata_yaumiyah = [
            'dzuhur'   => $jumlahKelasAktif > 0 ? ($sum_kelas_p['dzuhur'] / $jumlahKelasAktif) : 0,
            'ashar'    => $jumlahKelasAktif > 0 ? ($sum_kelas_p['ashar'] / $jumlahKelasAktif) : 0,
            'bakdiah'  => $jumlahKelasAktif > 0 ? ($sum_kelas_p['bakdiah'] / $jumlahKelasAktif) : 0,
            'duha'     => $jumlahKelasAktif > 0 ? ($sum_kelas_p['duha'] / $jumlahKelasAktif) : 0,
            'tahajud'  => $jumlahKelasAktif > 0 ? ($sum_kelas_p['tahajud'] / $jumlahKelasAktif) : 0,
            'tilawah'  => $jumlahKelasAktif > 0 ? ($sum_kelas_p['tilawah'] / $jumlahKelasAktif) : 0,
            'infaq'    => $jumlahKelasAktif > 0 ? ($sum_kelas_p['infaq'] / $jumlahKelasAktif) : 0,
            'shaum'    => $jumlahKelasAktif > 0 ? ($sum_kelas_p['shaum'] / $jumlahKelasAktif) : 0,
            'literasi' => $jumlahKelasAktif > 0 ? ($sum_kelas_p['literasi'] / $jumlahKelasAktif) : 0,
        ];

        // =========================================================
        // 3C. LOGIKA REKAP AL-QUR'AN
        // =========================================================
        $rekapQuran = [];
        $tot_tahsin_sek = 0; $tot_tahfidz_sek = 0; $tot_kitabah_sek = 0;
        $count_tahsin_sek = 0; $count_tahfidz_sek = 0; $count_kitabah_sek = 0;

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $qData = $db->table('quran_penilaian qp')
                        ->join('class_rombel_students crs', 'crs.student_id = qp.student_id')
                        ->select('qp.tahsin_nilai, qp.tahfidz_nilai, qp.kitabah_nilai')
                        ->where('crs.rombel_id', $rombel_id)
                        ->whereIn('qp.bulan', $bulan_array)
                        ->where('qp.tahun', $tahun)
                        ->get()->getResultArray();

            $tahsin_sum = 0; $tahfidz_sum = 0; $kitabah_sum = 0;
            $tahsin_count = 0; $tahfidz_count = 0; $kitabah_count = 0;

            foreach ($qData as $qd) {
                if (!empty(trim($qd['tahsin_nilai']))) {
                    $tahsin_sum += (float)str_replace(',', '.', $qd['tahsin_nilai']);
                    $tahsin_count++;
                }
                if (!empty(trim($qd['tahfidz_nilai']))) {
                    $tahfidz_sum += (float)str_replace(',', '.', $qd['tahfidz_nilai']);
                    $tahfidz_count++;
                }
                if (!empty(trim($qd['kitabah_nilai']))) {
                    $kitabah_sum += (float)str_replace(',', '.', $qd['kitabah_nilai']);
                    $kitabah_count++;
                }
            }

            $avg_tahsin_kls  = $tahsin_count > 0 ? ($tahsin_sum / $tahsin_count) : 0;
            $avg_tahfidz_kls = $tahfidz_count > 0 ? ($tahfidz_sum / $tahfidz_count) : 0;
            $avg_kitabah_kls = $kitabah_count > 0 ? ($kitabah_sum / $kitabah_count) : 0;

            $tot_tahsin_sek += $tahsin_sum; $count_tahsin_sek += $tahsin_count;
            $tot_tahfidz_sek += $tahfidz_sum; $count_tahfidz_sek += $tahfidz_count;
            $tot_kitabah_sek += $kitabah_sum; $count_kitabah_sek += $kitabah_count;

            $rekapQuran[] = [
                'rombel_name' => $rombel['rombel_name'],
                'avg_tahsin'  => $avg_tahsin_kls,
                'avg_tahfidz' => $avg_tahfidz_kls,
                'avg_kitabah' => $avg_kitabah_kls,
            ];
        }

        $rata_quran_sekolah = [
            'tahsin'  => $count_tahsin_sek > 0 ? ($tot_tahsin_sek / $count_tahsin_sek) : 0,
            'tahfidz' => $count_tahfidz_sek > 0 ? ($tot_tahfidz_sek / $count_tahfidz_sek) : 0,
            'kitabah' => $count_kitabah_sek > 0 ? ($tot_kitabah_sek / $count_kitabah_sek) : 0,
        ];

        // =========================================================
        // 3D. LOGIKA REKAP SPIRITUAL
        // =========================================================
        $total_sekolah_berdoa     = 0; $total_sekolah_kalimat = 0;
        $total_sekolah_shalat     = 0; $total_sekolah_salam   = 0;
        $total_sekolah_syukur     = 0; $total_sekolah_lingkungan = 0;
        $total_sekolah_toleransi  = 0;
        $rekapSpiritual = [];

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $spiritual = $db->table('aspek_spiritual')
                            ->select('
                                SUM(berdoa) as berdoa,
                                SUM(kalimat_thoyibah) as kalimat_thoyibah,
                                SUM(shalat) as shalat,
                                SUM(salam) as salam,
                                SUM(syukur) as syukur,
                                SUM(lingkungan) as lingkungan,
                                SUM(toleransi) as toleransi,
                                GROUP_CONCAT(keterangan SEPARATOR ", ") as keterangan
                            ')
                            ->where('rombel_id', $rombel_id)
                            ->whereIn('MONTH(tanggal)', $bulan_array)
                            ->where('YEAR(tanggal)', $tahun)
                            ->get()->getRowArray();

            $b  = (int)($spiritual['berdoa'] ?? 0);
            $kt = (int)($spiritual['kalimat_thoyibah'] ?? 0);
            $sh = (int)($spiritual['shalat'] ?? 0);
            $sl = (int)($spiritual['salam'] ?? 0);
            $sy = (int)($spiritual['syukur'] ?? 0);
            $l  = (int)($spiritual['lingkungan'] ?? 0);
            $t  = (int)($spiritual['toleransi'] ?? 0);
            $ket = $spiritual['keterangan'] ?? '';

            $total_sekolah_berdoa     += $b;
            $total_sekolah_kalimat    += $kt;
            $total_sekolah_shalat     += $sh;
            $total_sekolah_salam      += $sl;
            $total_sekolah_syukur     += $sy;
            $total_sekolah_lingkungan += $l;
            $total_sekolah_toleransi  += $t;

            $rekapSpiritual[] = [
                'rombel_name'      => $rombel['rombel_name'],
                'berdoa'           => $b,
                'kalimat_thoyibah' => $kt,
                'shalat'           => $sh,
                'salam'            => $sl,
                'syukur'           => $sy,
                'lingkungan'       => $l,
                'toleransi'        => $t,
                'keterangan'       => $ket
            ];
        }

        $grand_total_spiritual = $total_sekolah_berdoa + $total_sekolah_kalimat + $total_sekolah_shalat + $total_sekolah_salam + $total_sekolah_syukur + $total_sekolah_lingkungan + $total_sekolah_toleransi;

        // =========================================================
        // 3E. LOGIKA REKAP SOSIAL
        // =========================================================
        $total_sekolah_disiplin     = 0; $total_sekolah_jujur  = 0;
        $total_sekolah_percaya_diri = 0; $total_sekolah_santun = 0;
        $total_sekolah_kerjasama    = 0; $total_sekolah_tj     = 0;
        $total_sekolah_adil         = 0;
        $rekapSosial = [];

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $sosial = $db->table('aspek_sosial')
                            ->select('
                                SUM(disiplin) as disiplin,
                                SUM(jujur) as jujur,
                                SUM(percaya_diri) as percaya_diri,
                                SUM(santun) as santun,
                                SUM(kerjasama) as kerjasama,
                                SUM(tanggung_jawab) as tanggung_jawab,
                                SUM(adil) as adil,
                                GROUP_CONCAT(NULLIF(keterangan, "") SEPARATOR ", ") as keterangan
                            ')
                            ->where('rombel_id', $rombel_id)
                            ->whereIn('MONTH(tanggal)', $bulan_array)
                            ->where('YEAR(tanggal)', $tahun)
                            ->get()->getRowArray();

            $ds  = (int)($sosial['disiplin'] ?? 0);
            $jj  = (int)($sosial['jujur'] ?? 0);
            $pd  = (int)($sosial['percaya_diri'] ?? 0);
            $st  = (int)($sosial['santun'] ?? 0);
            $kj  = (int)($sosial['kerjasama'] ?? 0);
            $tj  = (int)($sosial['tanggung_jawab'] ?? 0);
            $ad  = (int)($sosial['adil'] ?? 0);
            $ket = $sosial['keterangan'] ?? '';

            $total_sekolah_disiplin     += $ds;
            $total_sekolah_jujur        += $jj;
            $total_sekolah_percaya_diri += $pd;
            $total_sekolah_santun       += $st;
            $total_sekolah_kerjasama    += $kj;
            $total_sekolah_tj           += $tj;
            $total_sekolah_adil         += $ad;

            $rekapSosial[] = [
                'rombel_name'    => $rombel['rombel_name'],
                'disiplin'       => $ds,
                'jujur'          => $jj,
                'percaya_diri'   => $pd,
                'santun'         => $st,
                'kerjasama'      => $kj,
                'tanggung_jawab' => $tj,
                'adil'           => $ad,
                'keterangan'     => $ket
            ];
        }

        $grand_total_sosial = $total_sekolah_disiplin + $total_sekolah_jujur + $total_sekolah_percaya_diri + $total_sekolah_santun + $total_sekolah_kerjasama + $total_sekolah_tj + $total_sekolah_adil;

        // =========================================================
        // 3F. LOGIKA REKAP PEMINATAN & PRAMUKA
        // =========================================================
        $rekapPemPra = [];
        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $pemData = $db->table('peminatan_grades')
                            ->select('AVG(nilai) as rata_peminatan')
                            ->where('rombel_id', $rombel_id)
                            ->whereIn('bulan', $bulan_array)
                            ->where('tahun_ajaran', $tahunAjaranStr)
                            ->where('semester', $semesterDb)
                            ->get()->getRowArray();

            $praData = $db->table('pramuka_grades')
                            ->select('AVG(nilai) as rata_pramuka')
                            ->where('rombel_id', $rombel_id)
                            ->whereIn('bulan', $bulan_array)
                            ->where('tahun_ajaran', $tahunAjaranStr)
                            ->where('semester', $semesterDb)
                            ->get()->getRowArray();

            $rekapPemPra[] = [
                'rombel_name' => $rombel['rombel_name'],
                'peminatan'   => round((float)($pemData['rata_peminatan'] ?? 0), 2),
                'pramuka'     => round((float)($praData['rata_pramuka'] ?? 0), 2)
            ];
        }

        // =========================================================
        // 3G. LOGIKA REKAP ESKUL
        // =========================================================
        $rekapEskul = [];
        if ($db->tableExists('eskul_groups')) {
            $daftarKelompok = $db->table('eskul_groups')->orderBy('nama_kelompok', 'ASC')->get()->getResultArray();

            foreach ($daftarKelompok as $kelompok) {
                $kelompok_id = $kelompok['id'];

                $eskulData = $db->table('eskul_grades')
                                ->select('AVG(nilai) as rata_nilai')
                                ->where('group_id', $kelompok_id)
                                ->whereIn('bulan', $bulan_array)
                                ->where('tahun_ajaran', $tahunAjaranStr)
                                ->where('semester', $semesterDb)
                                ->get()->getRowArray();

                $rekapEskul[] = [
                    'nama_kelompok' => $kelompok['nama_kelompok'],
                    'nilai'         => round((float)($eskulData['rata_nilai'] ?? 0), 2)
                ];
            }
        }

        // =========================================================
        // 3H. LOGIKA REKAP NILAI SUMATIF & ASAS
        // =========================================================
        $singkatMapel = function ($nama) {
            $mapSingkatan = [
                'pendidikan jasmani, olahraga dan kesehatan' => 'PJOK',
                'ilmu pengetahuan alam'                      => 'IPA',
                'ilmu pengetahuan sosial'                    => 'IPS',
                'pendidikan pancasila'                       => 'PPKn',
                'pendidikan kewarganegaraan'                 => 'PPKn',
                'pendidikan agama islam'                     => 'PAI',
                'bahasa indonesia'                           => 'B. Indo',
                'bahasa inggris'                             => 'B. Ing',
                'bahasa arab'                                => 'B. Arab',
                'bahasa sunda'                               => 'B. Sunda',
                'matematika'                                 => 'MTK',
                'informatika'                                => 'Inf',
                'seni budaya'                                => 'Seni',
                'bimbingan tik'                              => 'TIK',
            ];

            $lower = strtolower(trim($nama));
            if (isset($mapSingkatan[$lower])) {
                return $mapSingkatan[$lower];
            }
            if (strlen($nama) > 10 && str_word_count($nama) > 1) {
                $words = explode(' ', $nama);
                $inisial = '';
                foreach ($words as $w) {
                    if (!empty($w)) $inisial .= strtoupper($w[0]);
                }
                return $inisial;
            }
            return $nama;
        };

        $daftarMapel      = [];
        $mapelDitemukan   = [];
        $tabelMapel       = $db->tableExists('master_subjects') ? 'master_subjects' : ($db->tableExists('subjects') ? 'subjects' : 'mata_pelajaran');
        $mapelFields      = $db->getFieldNames($tabelMapel);
        $kolomNamaMapel   = in_array('subject_name', $mapelFields) ? 'subject_name' : (in_array('nama_mapel', $mapelFields) ? 'nama_mapel' : 'name');
        $hasCombinedTable = $db->tableExists('schedule_combined_subjects');

        $jadwalAktif = $db->tableExists('schedule_versions')
            ? $db->table('schedule_versions')->where('academic_year_id', $idTahunAjaran)->where('is_active', 1)->get()->getRowArray()
            : null;

        if (!$jadwalAktif && $db->tableExists('schedule_versions')) {
            $jadwalAktif = $db->table('schedule_versions')->where('is_active', 1)->get()->getRowArray();
        }

        if ($jadwalAktif) {
            $jadwalAktifId   = $jadwalAktif['id'];
            $csFields        = $db->getFieldNames('class_schedules');
            $kolomSubjectId  = in_array('subject_id', $csFields) ? 'subject_id' : 'mapel_id';
            $kolomCombinedId = in_array('combined_subject_id', $csFields) ? 'combined_subject_id' : null;

            if ($kolomCombinedId && $hasCombinedTable) {
                $mapelGabungan = $db->table('class_schedules cs')
                             ->select("cs.{$kolomCombinedId} as combined_id, c.combined_name")
                             ->join("schedule_combined_subjects c", "c.id = cs.{$kolomCombinedId}", 'left')
                             ->where('cs.version_id', $jadwalAktifId)
                             ->where("cs.{$kolomCombinedId} IS NOT NULL")
                             ->where("cs.{$kolomCombinedId} !=", 0)
                             ->groupBy("cs.{$kolomCombinedId}")
                             ->get()->getResultArray();

                foreach ($mapelGabungan as $mg) {
                    $namaMapel = trim($mg['combined_name'] ?? '');
                    if (empty($namaMapel) || stripos($namaMapel, 'Bimbingan Konseling') !== false || strtoupper($namaMapel) === 'BK') {
                        continue;
                    }
                    $cId = 'C_' . $mg['combined_id'];
                    if (!in_array($cId, $mapelDitemukan)) {
                        $daftarMapel[] = [
                            'id'           => $cId,
                            'nama_mapel'   => $namaMapel,
                            'nama_singkat' => $singkatMapel($namaMapel)
                        ];
                        $mapelDitemukan[] = $cId;
                    }
                }
            }

            $queryReguler = $db->table('class_schedules cs')
                          ->select("cs.{$kolomSubjectId} as id, s.{$kolomNamaMapel} as subject_name")
                          ->join("{$tabelMapel} s", "s.id = cs.{$kolomSubjectId}", 'left')
                          ->where('cs.version_id', $jadwalAktifId)
                          ->where("cs.{$kolomSubjectId} IS NOT NULL")
                          ->where("cs.{$kolomSubjectId} !=", 0);

            if ($kolomCombinedId) {
                $queryReguler->groupStart()
                             ->where("cs.{$kolomCombinedId} IS NULL")
                             ->orWhere("cs.{$kolomCombinedId}", 0)
                             ->groupEnd();
            }

            $mapelReguler = $queryReguler->groupBy("cs.{$kolomSubjectId}")->get()->getResultArray();

            foreach ($mapelReguler as $m) {
                $namaMapel = trim($m['subject_name'] ?? '');
                if (empty($namaMapel) || stripos($namaMapel, 'Bimbingan Konseling') !== false || strtoupper($namaMapel) === 'BK') {
                    continue;
                }
                $mId = 'S_' . $m['id'];
                if (!in_array($mId, $mapelDitemukan)) {
                    $daftarMapel[] = [
                        'id'           => $mId,
                        'nama_mapel'   => $namaMapel,
                        'nama_singkat' => $singkatMapel($namaMapel)
                    ];
                    $mapelDitemukan[] = $mId;
                }
            }
        }

        usort($daftarMapel, function ($a, $b) {
            return strcmp($a['nama_singkat'], $b['nama_singkat']);
        });

        // 3H-1. PERHITUNGAN NILAI SUMATIF
        $bulanValidSumatif = ['01', '02', '03', '04', '05', '07', '08', '09', '10', '11'];
        $bulanSumatif      = array_values(array_intersect($bulan_array, $bulanValidSumatif));

        $rekapSumatif     = [];
        $rataSumatifMapel = [];
        $statSumatifMapel = [];
        $rombelIds        = array_column($daftarRombel, 'id');
        $mapelIds         = array_column($daftarMapel, 'id');

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];
            $rowNilai  = ['rombel_name' => $rombel['rombel_name']];

            foreach ($daftarMapel as $mapel) {
                $mapel_id = $mapel['id'];

                if (!empty($bulanSumatif)) {
                    $sd = $db->table('nilai_sumatif')
                             ->select('
                                 AVG(nilai_angka) as rata_nilai,
                                 COUNT(id) as total_data,
                                 SUM(CASE WHEN nilai_angka >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                                 MIN(nilai_angka) as nilai_min,
                                 MAX(nilai_angka) as nilai_max
                             ')
                             ->where('rombel_id', $rombel_id)
                             ->where('mapel_id', $mapel_id)
                             ->where('academic_year_id', $idTahunAjaran)
                             ->where('nilai_angka >', 0)
                             ->whereIn('bulan', $bulanSumatif)
                             ->get()->getRowArray();

                    $totalData = (int)($sd['total_data'] ?? 0);
                    $tuntas    = (int)($sd['total_tuntas'] ?? 0);
                    $nilaiAvg  = $totalData > 0 ? round((float)$sd['rata_nilai']) : 0;

                    $rowNilai['mapel_' . $mapel_id] = [
                        'avg'    => $nilaiAvg,
                        'tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                        'min'    => $totalData > 0 ? round((float)$sd['nilai_min']) : 0,
                        'max'    => $totalData > 0 ? round((float)$sd['nilai_max']) : 0,
                    ];
                } else {
                    $nilaiAvg = 0;
                    $rowNilai['mapel_' . $mapel_id] = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                }

                if (!isset($rataSumatifMapel[$mapel_id])) {
                    $rataSumatifMapel[$mapel_id] = ['total' => 0, 'count' => 0];
                }
                if ($nilaiAvg > 0) {
                    $rataSumatifMapel[$mapel_id]['total'] += $nilaiAvg;
                    $rataSumatifMapel[$mapel_id]['count']++;
                }
            }

            if (!empty($mapelIds) && !empty($bulanSumatif)) {
                $am = $db->table('nilai_sumatif')
                         ->select('
                             AVG(nilai_angka) as rata_nilai,
                             COUNT(id) as total_data,
                             SUM(CASE WHEN nilai_angka >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                             MIN(nilai_angka) as nilai_min,
                             MAX(nilai_angka) as nilai_max
                         ')
                         ->where('rombel_id', $rombel_id)
                         ->whereIn('mapel_id', $mapelIds)
                         ->where('academic_year_id', $idTahunAjaran)
                         ->where('nilai_angka >', 0)
                         ->whereIn('bulan', $bulanSumatif)
                         ->get()->getRowArray();

                $totalData = (int)($am['total_data'] ?? 0);
                $tuntas    = (int)($am['total_tuntas'] ?? 0);

                $rowNilai['all_mapel'] = [
                    'avg'    => $totalData > 0 ? round((float)$am['rata_nilai']) : 0,
                    'tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                    'min'    => $totalData > 0 ? round((float)$am['nilai_min']) : 0,
                    'max'    => $totalData > 0 ? round((float)$am['nilai_max']) : 0,
                ];
            } else {
                $rowNilai['all_mapel'] = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
            }

            $rekapSumatif[] = $rowNilai;
        }

        foreach ($daftarMapel as $mapel) {
            $mapel_id = $mapel['id'];
            if (!empty($rombelIds) && !empty($bulanSumatif)) {
                $statData = $db->table('nilai_sumatif')
                               ->select('
                                   COUNT(id) as total_data,
                                   SUM(CASE WHEN nilai_angka >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                                   MIN(nilai_angka) as nilai_min,
                                   MAX(nilai_angka) as nilai_max
                               ')
                               ->whereIn('rombel_id', $rombelIds)
                               ->where('mapel_id', $mapel_id)
                               ->where('academic_year_id', $idTahunAjaran)
                               ->where('nilai_angka >', 0)
                               ->whereIn('bulan', $bulanSumatif)
                               ->get()->getRowArray();

                $totalData = (int)($statData['total_data'] ?? 0);
                $tuntas    = (int)($statData['total_tuntas'] ?? 0);

                $statSumatifMapel[$mapel_id] = [
                    'persen_tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                    'min'           => $totalData > 0 ? round((float)$statData['nilai_min']) : 0,
                    'max'           => $totalData > 0 ? round((float)$statData['nilai_max']) : 0,
                ];
            } else {
                $statSumatifMapel[$mapel_id] = ['persen_tuntas' => 0, 'min' => 0, 'max' => 0];
            }
        }

        $statAllMapelSekolah = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
        if (!empty($rombelIds) && !empty($mapelIds) && !empty($bulanSumatif)) {
            $asData = $db->table('nilai_sumatif')
                         ->select('
                             AVG(nilai_angka) as rata_nilai,
                             COUNT(id) as total_data,
                             SUM(CASE WHEN nilai_angka >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                             MIN(nilai_angka) as nilai_min,
                             MAX(nilai_angka) as nilai_max
                         ')
                         ->whereIn('rombel_id', $rombelIds)
                         ->whereIn('mapel_id', $mapelIds)
                         ->where('academic_year_id', $idTahunAjaran)
                         ->where('nilai_angka >', 0)
                         ->whereIn('bulan', $bulanSumatif)
                         ->get()->getRowArray();

            $totalData = (int)($asData['total_data'] ?? 0);
            $tuntas    = (int)($asData['total_tuntas'] ?? 0);

            $statAllMapelSekolah = [
                'avg'    => $totalData > 0 ? round((float)$asData['rata_nilai']) : 0,
                'tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                'min'    => $totalData > 0 ? round((float)$asData['nilai_min']) : 0,
                'max'    => $totalData > 0 ? round((float)$asData['nilai_max']) : 0,
            ];
        }

        // 3H-2. PERHITUNGAN NILAI ASAS
        $tampilkanAsas      = ($tipe_filter === 'semester') || in_array($bulan, ['06', '12']);
        $rekapAsas          = [];
        $rataAsasMapel      = [];
        $statAsasMapel      = [];
        $statAllAsasSekolah = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];

        if ($tampilkanAsas) {
            foreach ($daftarRombel as $rombel) {
                $rombel_id = $rombel['id'];
                $rowAsas   = ['rombel_name' => $rombel['rombel_name']];

                foreach ($daftarMapel as $mapel) {
                    $mapel_id = $mapel['id'];

                    $ad = $db->table('nilai_asas')
                             ->select('
                                 AVG(gabungan) as rata_nilai,
                                 COUNT(id) as total_data,
                                 SUM(CASE WHEN gabungan >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                                 MIN(gabungan) as nilai_min,
                                 MAX(gabungan) as nilai_max
                             ')
                             ->where('rombel_id', $rombel_id)
                             ->where('mapel_id', $mapel_id)
                             ->where('academic_year_id', $idTahunAjaran)
                             ->where('semester', $semesterDb)
                             ->where('student_id !=', 0)
                             ->where('gabungan >', 0)
                             ->get()->getRowArray();

                    $totalData = (int)($ad['total_data'] ?? 0);
                    $tuntas    = (int)($ad['total_tuntas'] ?? 0);
                    $nilaiAvg  = $totalData > 0 ? round((float)$ad['rata_nilai']) : 0;

                    $rowAsas['mapel_' . $mapel_id] = [
                        'avg'    => $nilaiAvg,
                        'tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                        'min'    => $totalData > 0 ? round((float)$ad['nilai_min']) : 0,
                        'max'    => $totalData > 0 ? round((float)$ad['nilai_max']) : 0,
                    ];

                    if (!isset($rataAsasMapel[$mapel_id])) {
                        $rataAsasMapel[$mapel_id] = ['total' => 0, 'count' => 0];
                    }
                    if ($nilaiAvg > 0) {
                        $rataAsasMapel[$mapel_id]['total'] += $nilaiAvg;
                        $rataAsasMapel[$mapel_id]['count']++;
                    }
                }

                if (!empty($mapelIds)) {
                    $amAsas = $db->table('nilai_asas')
                                 ->select('
                                     AVG(gabungan) as rata_nilai,
                                     COUNT(id) as total_data,
                                     SUM(CASE WHEN gabungan >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                                     MIN(gabungan) as nilai_min,
                                     MAX(gabungan) as nilai_max
                                 ')
                                 ->where('rombel_id', $rombel_id)
                                 ->whereIn('mapel_id', $mapelIds)
                                 ->where('academic_year_id', $idTahunAjaran)
                                 ->where('semester', $semesterDb)
                                 ->where('student_id !=', 0)
                                 ->where('gabungan >', 0)
                                 ->get()->getRowArray();

                    $totalData = (int)($amAsas['total_data'] ?? 0);
                    $tuntas    = (int)($amAsas['total_tuntas'] ?? 0);

                    $rowAsas['all_mapel'] = [
                        'avg'    => $totalData > 0 ? round((float)$amAsas['rata_nilai']) : 0,
                        'tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                        'min'    => $totalData > 0 ? round((float)$amAsas['nilai_min']) : 0,
                        'max'    => $totalData > 0 ? round((float)$amAsas['nilai_max']) : 0,
                    ];
                } else {
                    $rowAsas['all_mapel'] = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                }

                $rekapAsas[] = $rowAsas;
            }

            foreach ($daftarMapel as $mapel) {
                $mapel_id = $mapel['id'];
                if (!empty($rombelIds)) {
                    $statData = $db->table('nilai_asas')
                                   ->select('
                                       COUNT(id) as total_data,
                                       SUM(CASE WHEN gabungan >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                                       MIN(gabungan) as nilai_min,
                                       MAX(gabungan) as nilai_max
                                   ')
                                   ->whereIn('rombel_id', $rombelIds)
                                   ->where('mapel_id', $mapel_id)
                                   ->where('academic_year_id', $idTahunAjaran)
                                   ->where('semester', $semesterDb)
                                   ->where('student_id !=', 0)
                                   ->where('gabungan >', 0)
                                   ->get()->getRowArray();

                    $totalData = (int)($statData['total_data'] ?? 0);
                    $tuntas    = (int)($statData['total_tuntas'] ?? 0);

                    $statAsasMapel[$mapel_id] = [
                        'persen_tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                        'min'           => $totalData > 0 ? round((float)$statData['nilai_min']) : 0,
                        'max'           => $totalData > 0 ? round((float)$statData['nilai_max']) : 0,
                    ];
                } else {
                    $statAsasMapel[$mapel_id] = ['persen_tuntas' => 0, 'min' => 0, 'max' => 0];
                }
            }

            if (!empty($rombelIds) && !empty($mapelIds)) {
                $asData = $db->table('nilai_asas')
                             ->select('
                                 AVG(gabungan) as rata_nilai,
                                 COUNT(id) as total_data,
                                 SUM(CASE WHEN gabungan >= 70 THEN 1 ELSE 0 END) as total_tuntas,
                                 MIN(gabungan) as nilai_min,
                                 MAX(gabungan) as nilai_max
                             ')
                             ->whereIn('rombel_id', $rombelIds)
                             ->whereIn('mapel_id', $mapelIds)
                             ->where('academic_year_id', $idTahunAjaran)
                             ->where('semester', $semesterDb)
                             ->where('student_id !=', 0)
                             ->where('gabungan >', 0)
                             ->get()->getRowArray();

                $totalData = (int)($asData['total_data'] ?? 0);
                $tuntas    = (int)($asData['total_tuntas'] ?? 0);

                $statAllAsasSekolah = [
                    'avg'    => $totalData > 0 ? round((float)$asData['rata_nilai']) : 0,
                    'tuntas' => $totalData > 0 ? round(($tuntas / $totalData) * 100) : 0,
                    'min'    => $totalData > 0 ? round((float)$asData['nilai_min']) : 0,
                    'max'    => $totalData > 0 ? round((float)$asData['nilai_max']) : 0,
                ];
            }
        }

        // ---------------------------------------------------------
        // 3H-3. PERHITUNGAN NILAI RAPOR (70% Sumatif + 30% ASAS)
        // ---------------------------------------------------------
        $rekapRapor          = [];
        $rataRaporMapel      = [];
        $statRaporMapel      = [];
        $statAllRaporSekolah = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];

        if ($tampilkanAsas) {
            // Tentukan bulan sumatif 1 semester penuh sesuai semester aktif
            $bulanSumatifSemester = ($semesterDb === 'Ganjil')
                ? ['07', '08', '09', '10', '11']
                : ['01', '02', '03', '04', '05'];

            // 1. Ambil rata-rata nilai sumatif per siswa per rombel per mapel
            $sumatifSiswaMap = [];
            if (!empty($rombelIds) && !empty($mapelIds)) {
                $rawSumatif = $db->table('nilai_sumatif')
                                 ->select('rombel_id, student_id, mapel_id, AVG(nilai_angka) as avg_sumatif')
                                 ->whereIn('rombel_id', $rombelIds)
                                 ->whereIn('mapel_id', $mapelIds)
                                 ->where('academic_year_id', $idTahunAjaran)
                                 ->where('nilai_angka >', 0)
                                 ->whereIn('bulan', $bulanSumatifSemester)
                                 ->groupBy('rombel_id, student_id, mapel_id')
                                 ->get()->getResultArray();

                foreach ($rawSumatif as $rsItem) {
                    $key = $rsItem['rombel_id'] . '_' . $rsItem['student_id'] . '_' . $rsItem['mapel_id'];
                    $sumatifSiswaMap[$key] = (float)$rsItem['avg_sumatif'];
                }
            }

            // 2. Ambil nilai ASAS per siswa per rombel per mapel
            $asasSiswaMap = [];
            if (!empty($rombelIds) && !empty($mapelIds)) {
                $rawAsas = $db->table('nilai_asas')
                              ->select('rombel_id, student_id, mapel_id, AVG(gabungan) as avg_asas')
                              ->whereIn('rombel_id', $rombelIds)
                              ->whereIn('mapel_id', $mapelIds)
                              ->where('academic_year_id', $idTahunAjaran)
                              ->where('semester', $semesterDb)
                              ->where('student_id !=', 0)
                              ->where('gabungan >', 0)
                              ->groupBy('rombel_id, student_id, mapel_id')
                              ->get()->getResultArray();

                foreach ($rawAsas as $raItem) {
                    $key = $raItem['rombel_id'] . '_' . $raItem['student_id'] . '_' . $raItem['mapel_id'];
                    $asasSiswaMap[$key] = (float)$raItem['avg_asas'];
                }
            }

            // 3. Gabungkan bobot (70% Sumatif + 30% ASAS) per siswa
            $raporData = []; // [rombel_id][mapel_id][] = nilai_rapor
            $allKeys   = array_unique(array_merge(array_keys($sumatifSiswaMap), array_keys($asasSiswaMap)));

            foreach ($allKeys as $key) {
                [$rId, $sId, $mId] = explode('_', $key, 3);
                $nSumatif = $sumatifSiswaMap[$key] ?? 0;
                $nAsas    = $asasSiswaMap[$key] ?? 0;

                if ($nSumatif > 0 || $nAsas > 0) {
                    $nilaiRapor = ($nSumatif * 0.7) + ($nAsas * 0.3);
                    $raporData[$rId][$mId][] = $nilaiRapor;
                }
            }

            // 4. Susun statistik per kelas & per mapel
            $sekolahPerMapelVals = [];
            $sekolahAllVals      = [];

            foreach ($daftarRombel as $rombel) {
                $rombel_id = (string)$rombel['id'];
                $rowRapor  = ['rombel_name' => $rombel['rombel_name']];
                $kelasAllVals = [];

                foreach ($daftarMapel as $mapel) {
                    $mapel_id = $mapel['id'];
                    $vals     = $raporData[$rombel_id][$mapel_id] ?? [];
                    $cnt      = count($vals);

                    if ($cnt > 0) {
                        $tuntasCnt = count(array_filter($vals, fn($v) => round($v) >= 70));
                        $avgVal    = round(array_sum($vals) / $cnt);
                        $minVal    = round(min($vals));
                        $maxVal    = round(max($vals));

                        $rowRapor['mapel_' . $mapel_id] = [
                            'avg'    => $avgVal,
                            'tuntas' => round(($tuntasCnt / $cnt) * 100),
                            'min'    => $minVal,
                            'max'    => $maxVal,
                        ];

                        if (!isset($rataRaporMapel[$mapel_id])) {
                            $rataRaporMapel[$mapel_id] = ['total' => 0, 'count' => 0];
                        }
                        if ($avgVal > 0) {
                            $rataRaporMapel[$mapel_id]['total'] += $avgVal;
                            $rataRaporMapel[$mapel_id]['count']++;
                        }

                        foreach ($vals as $v) {
                            $sekolahPerMapelVals[$mapel_id][] = $v;
                            $sekolahAllVals[] = $v;
                            $kelasAllVals[]   = $v;
                        }
                    } else {
                        $rowRapor['mapel_' . $mapel_id] = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                    }
                }

                // All Mapel Rapor per Kelas
                $cntAllKelas = count($kelasAllVals);
                if ($cntAllKelas > 0) {
                    $tuntasAllKelas = count(array_filter($kelasAllVals, fn($v) => round($v) >= 70));
                    $rowRapor['all_mapel'] = [
                        'avg'    => round(array_sum($kelasAllVals) / $cntAllKelas),
                        'tuntas' => round(($tuntasAllKelas / $cntAllKelas) * 100),
                        'min'    => round(min($kelasAllVals)),
                        'max'    => round(max($kelasAllVals)),
                    ];
                } else {
                    $rowRapor['all_mapel'] = ['avg' => 0, 'tuntas' => 0, 'min' => 0, 'max' => 0];
                }

                $rekapRapor[] = $rowRapor;
            }

            // Statistik Sekolah per Mapel (Rapor)
            foreach ($daftarMapel as $mapel) {
                $mapel_id = $mapel['id'];
                $vals     = $sekolahPerMapelVals[$mapel_id] ?? [];
                $cnt      = count($vals);

                if ($cnt > 0) {
                    $tuntasCnt = count(array_filter($vals, fn($v) => round($v) >= 70));
                    $statRaporMapel[$mapel_id] = [
                        'persen_tuntas' => round(($tuntasCnt / $cnt) * 100),
                        'min'           => round(min($vals)),
                        'max'           => round(max($vals)),
                    ];
                } else {
                    $statRaporMapel[$mapel_id] = ['persen_tuntas' => 0, 'min' => 0, 'max' => 0];
                }
            }

            // Statistik Rekap Sekolah All Mapel (Rapor)
            $cntAllSek = count($sekolahAllVals);
            if ($cntAllSek > 0) {
                $tuntasAllSek = count(array_filter($sekolahAllVals, fn($v) => round($v) >= 70));
                $statAllRaporSekolah = [
                    'avg'    => round(array_sum($sekolahAllVals) / $cntAllSek),
                    'tuntas' => round(($tuntasAllSek / $cntAllSek) * 100),
                    'min'    => round(min($sekolahAllVals)),
                    'max'    => round(max($sekolahAllVals)),
                ];
            }
        }

        // =========================================================
        // 3I. LOGIKA REKAP ANEKDOT
        // =========================================================
        $rekapAnekdot = [];
        $total_sekolah_anekdot = 0;

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $anekdot = $db->table('catatan_anekdot a')
                            ->join('class_rombel_students crs', 'crs.student_id = a.student_id', 'left')
                            ->select('
                                COUNT(a.id) as total_insiden,
                                GROUP_CONCAT(NULLIF(a.kejadian, "") SEPARATOR ", ") as keterangan
                            ')
                            ->where('crs.rombel_id', $rombel_id)
                            ->whereIn('MONTH(a.tanggal)', $bulan_array)
                            ->where('YEAR(a.tanggal)', $tahun)
                            ->get()->getRowArray();

            $tot = (int)($anekdot['total_insiden'] ?? 0);
            $ket = $anekdot['keterangan'] ?? '';

            $total_sekolah_anekdot += $tot;

            $rekapAnekdot[] = [
                'rombel_name' => $rombel['rombel_name'],
                'total'       => $tot,
                'keterangan'  => $ket
            ];
        }

        // =========================================================
        // 3J. LOGIKA REKAP PRESTASI
        // =========================================================
        $rekapPrestasi = [];
        $total_sekolah_prestasi = 0;

        foreach ($daftarRombel as $rombel) {
            $rombel_id = $rombel['id'];

            $prestasi = $db->table('catatan_prestasi p')
                            ->join('class_rombel_students crs', 'crs.student_id = p.student_id', 'left')
                            ->select('
                                COUNT(p.id) as total_prestasi,
                                GROUP_CONCAT(NULLIF(p.nama_prestasi, "") SEPARATOR ", ") as keterangan
                            ')
                            ->where('crs.rombel_id', $rombel_id)
                            ->whereIn('MONTH(p.created_at)', $bulan_array)
                            ->where('YEAR(p.created_at)', $tahun)
                            ->get()->getRowArray();

            $tot = (int)($prestasi['total_prestasi'] ?? 0);
            $ket = $prestasi['keterangan'] ?? '';

            $total_sekolah_prestasi += $tot;

            $rekapPrestasi[] = [
                'rombel_name' => $rombel['rombel_name'],
                'total'       => $tot,
                'keterangan'  => $ket
            ];
        }

        // =========================================================
        // 4. SIAPKAN PAYLOAD JSON GRAFIK UNTUK MODE PRESENTASI
        // =========================================================
        $sumatifMapelAvg    = [];
        $sumatifMapelTuntas = [];
        $asasMapelAvg       = [];
        $asasMapelTuntas    = [];
        $raporMapelAvg      = [];
        $raporMapelTuntas   = [];

        foreach ($daftarMapel as $m) {
            $mid = $m['id'];
            $sumatifMapelAvg[]    = (isset($rataSumatifMapel[$mid]) && $rataSumatifMapel[$mid]['count'] > 0) ? round($rataSumatifMapel[$mid]['total'] / $rataSumatifMapel[$mid]['count']) : 0;
            $sumatifMapelTuntas[] = round($statSumatifMapel[$mid]['persen_tuntas'] ?? 0);
            $asasMapelAvg[]       = (isset($rataAsasMapel[$mid]) && $rataAsasMapel[$mid]['count'] > 0) ? round($rataAsasMapel[$mid]['total'] / $rataAsasMapel[$mid]['count']) : 0;
            $asasMapelTuntas[]    = round($statAsasMapel[$mid]['persen_tuntas'] ?? 0);
            $raporMapelAvg[]      = (isset($rataRaporMapel[$mid]) && $rataRaporMapel[$mid]['count'] > 0) ? round($rataRaporMapel[$mid]['total'] / $rataRaporMapel[$mid]['count']) : 0;
            $raporMapelTuntas[]   = round($statRaporMapel[$mid]['persen_tuntas'] ?? 0);
        }

        $chartPayload = [
            'kelasLabels'         => array_column($rekapAbsensi, 'rombel_name'),
            'absenH'              => array_map(fn($r) => round($r['persen_h']), $rekapAbsensi),
            'absenS'              => array_map(fn($r) => round($r['persen_s']), $rekapAbsensi),
            'absenI'              => array_map(fn($r) => round($r['persen_i']), $rekapAbsensi),
            'absenA'              => array_map(fn($r) => round($r['persen_a']), $rekapAbsensi),
            'absenT'              => array_map(fn($r) => round($r['persen_t']), $rekapAbsensi),
            'kepLabels'           => array_column($rekapKepatuhan, 'rombel_name'),
            'kepTotal'            => array_map(fn($r) => $r['seragam'] + $r['atribut'] + $r['bersih_diri'] + $r['terlambat'] + $r['aturan_kelas'] + $r['masjid'], $rekapKepatuhan),
            'kepIndikator'        => [$total_sekolah_seragam, $total_sekolah_atribut, $total_sekolah_bersih, $total_sekolah_lambat, $total_sekolah_aturan, $total_sekolah_masjid],
            'spiLabels'           => array_column($rekapSpiritual, 'rombel_name'),
            'spiTotal'            => array_map(fn($r) => $r['berdoa'] + $r['kalimat_thoyibah'] + $r['shalat'] + $r['salam'] + $r['syukur'] + $r['lingkungan'] + $r['toleransi'], $rekapSpiritual),
            'sosLabels'           => array_column($rekapSosial, 'rombel_name'),
            'sosTotal'            => array_map(fn($r) => $r['disiplin'] + $r['jujur'] + $r['percaya_diri'] + $r['santun'] + $r['kerjasama'] + $r['tanggung_jawab'] + $r['adil'], $rekapSosial),
            'yaumiyahVals'        => [
                round($rata_yaumiyah['dzuhur']), round($rata_yaumiyah['ashar']), round($rata_yaumiyah['bakdiah']),
                round($rata_yaumiyah['duha']), round($rata_yaumiyah['tahajud']), round($rata_yaumiyah['tilawah']),
                round($rata_yaumiyah['infaq']), round($rata_yaumiyah['shaum']), round($rata_yaumiyah['literasi'])
            ],
            'quranLabels'         => array_column($rekapQuran, 'rombel_name'),
            'quranTahsin'         => array_map(fn($r) => round($r['avg_tahsin']), $rekapQuran),
            'quranTahfidz'        => array_map(fn($r) => round($r['avg_tahfidz']), $rekapQuran),
            'quranKitabah'        => array_map(fn($r) => round($r['avg_kitabah']), $rekapQuran),
            'pemLabels'           => array_column($rekapPemPra, 'rombel_name'),
            'pemVals'             => array_map(fn($r) => round((float)$r['peminatan']), $rekapPemPra),
            'praVals'             => array_map(fn($r) => round((float)$r['pramuka']), $rekapPemPra),
            'eskulLabels'         => array_column($rekapEskul, 'nama_kelompok'),
            'eskulVals'           => array_map(fn($r) => round((float)$r['nilai']), $rekapEskul),
            'mapelLabels'         => array_column($daftarMapel, 'nama_singkat'),
            'sumatifMapelAvg'     => $sumatifMapelAvg,
            'sumatifMapelTuntas'  => $sumatifMapelTuntas,
            'sumatifKelasLabels'  => array_column($rekapSumatif, 'rombel_name'),
            'sumatifKelasAvg'     => array_map(fn($r) => round($r['all_mapel']['avg'] ?? 0), $rekapSumatif),
            'tampilkanAsas'       => $tampilkanAsas,
            'asasMapelAvg'        => $asasMapelAvg,
            'asasMapelTuntas'     => $asasMapelTuntas,
            'asasKelasLabels'     => array_column($rekapAsas, 'rombel_name'),
            'asasKelasAvg'        => array_map(fn($r) => round($r['all_mapel']['avg'] ?? 0), $rekapAsas),
            'raporMapelAvg'       => $raporMapelAvg,
            'raporMapelTuntas'    => $raporMapelTuntas,
            'raporKelasLabels'    => array_column($rekapRapor, 'rombel_name'),
            'raporKelasAvg'       => array_map(fn($r) => round($r['all_mapel']['avg'] ?? 0), $rekapRapor),
            'anekdotTotal'        => array_column($rekapAnekdot, 'total'),
            'prestasiTotal'       => array_column($rekapPrestasi, 'total'),
        ];

        // =========================================================
        // 5. KIRIM SEMUA DATA KE VIEW
        // =========================================================
        return [
            'tipe_filter'      => $tipe_filter,
            'bulan'            => $bulan,
            'semester'         => $semester,
            'tahun'            => $tahun,
            'namaBulan'        => $namaBulan,
            'periodeTeks'      => $periodeTeks,
            'chartPayloadJson' => json_encode($chartPayload),

            // Variabel Jumlah Siswa
            'totalSiswaL'      => $totalSiswaL,
            'totalSiswaP'      => $totalSiswaP,
            'totalSiswa'       => $totalSiswa,

            // Variabel Absensi
            'hariEfektif'     => $hariEfektif,
            'hariEfektifList' => $hariEfektifList,
            'rekapAbsensi'    => $rekapAbsensi,
            'tingkatCounts'   => $tingkatCounts,
            'rekapTingkat'    => $rekapTingkat,
            'avg_h'           => $totalTargetSekolah > 0 ? ($totalSemuaH / $totalTargetSekolah) * 100 : 0,
            'avg_s'           => $totalTargetSekolah > 0 ? ($totalSemuaS / $totalTargetSekolah) * 100 : 0,
            'avg_i'           => $totalTargetSekolah > 0 ? ($totalSemuaI / $totalTargetSekolah) * 100 : 0,
            'avg_a'           => $totalTargetSekolah > 0 ? ($totalSemuaA / $totalTargetSekolah) * 100 : 0,
            'avg_t'           => $totalTargetSekolah > 0 ? ($totalSemuaT / $totalTargetSekolah) * 100 : 0,
            'totalSemuaS'     => $totalSemuaS,
            'totalSemuaI'     => $totalSemuaI,
            'totalSemuaA'     => $totalSemuaA,

            // Variabel Kepatuhan
            'rekapKepatuhan'        => $rekapKepatuhan,
            'total_sekolah_seragam' => $total_sekolah_seragam,
            'total_sekolah_atribut' => $total_sekolah_atribut,
            'total_sekolah_bersih'  => $total_sekolah_bersih,
            'total_sekolah_lambat'  => $total_sekolah_lambat,
            'total_sekolah_aturan'  => $total_sekolah_aturan,
            'total_sekolah_masjid'  => $total_sekolah_masjid,
            'grand_total_kasus'     => $grand_total_kasus,

            // Variabel Yaumiyah
            'rekapYaumiyah' => $rekapYaumiyah,
            'rata_yaumiyah' => $rata_yaumiyah,

            // Variabel Quran
            'rekapQuran'         => $rekapQuran,
            'rata_quran_sekolah' => $rata_quran_sekolah,

            // Variabel Spiritual
            'rekapSpiritual'           => $rekapSpiritual,
            'total_sekolah_berdoa'     => $total_sekolah_berdoa,
            'total_sekolah_kalimat'    => $total_sekolah_kalimat,
            'total_sekolah_shalat'     => $total_sekolah_shalat,
            'total_sekolah_salam'      => $total_sekolah_salam,
            'total_sekolah_syukur'     => $total_sekolah_syukur,
            'total_sekolah_lingkungan' => $total_sekolah_lingkungan,
            'total_sekolah_toleransi'  => $total_sekolah_toleransi,
            'grand_total_spiritual'    => $grand_total_spiritual,

            // Variabel Sosial
            'rekapSosial'                  => $rekapSosial,
            'total_sekolah_disiplin'       => $total_sekolah_disiplin,
            'total_sekolah_jujur'          => $total_sekolah_jujur,
            'total_sekolah_percaya_diri'   => $total_sekolah_percaya_diri,
            'total_sekolah_santun'         => $total_sekolah_santun,
            'total_sekolah_kerjasama'      => $total_sekolah_kerjasama,
            'total_sekolah_tanggung_jawab' => $total_sekolah_tj,
            'total_sekolah_adil'           => $total_sekolah_adil,
            'grand_total_sosial'           => $grand_total_sosial,

            // Variabel Peminatan & Pramuka
            'rekapPemPra' => $rekapPemPra,

            // Variabel Eskul
            'rekapEskul' => $rekapEskul,

            // Variabel Nilai Sumatif & ASAS
            'daftarMapel'         => $daftarMapel,
            'rekapSumatif'        => $rekapSumatif,
            'rataSumatifMapel'    => $rataSumatifMapel,
            'statSumatifMapel'    => $statSumatifMapel,
            'statAllMapelSekolah' => $statAllMapelSekolah,

            'tampilkanAsas'       => $tampilkanAsas,
            'rekapAsas'           => $rekapAsas,
            'rataAsasMapel'       => $rataAsasMapel,
            'statAsasMapel'       => $statAsasMapel,
            'statAllAsasSekolah'  => $statAllAsasSekolah,

            'rekapRapor'          => $rekapRapor,
            'rataRaporMapel'      => $rataRaporMapel,
            'statRaporMapel'      => $statRaporMapel,
            'statAllRaporSekolah' => $statAllRaporSekolah,

            // Variabel Anekdot & Prestasi
            'rekapAnekdot'           => $rekapAnekdot,
            'total_sekolah_anekdot'  => $total_sekolah_anekdot,
            'rekapPrestasi'          => $rekapPrestasi,
            'total_sekolah_prestasi' => $total_sekolah_prestasi,
        ];
    }

    // =========================================================
    // METHOD CRUD HARI EFEKTIF
    // =========================================================
    public function setHari()
    {
        $db    = \Config\Database::connect();
        $bulan = $this->request->getPost('bulan');
        $tahun = $this->request->getPost('tahun');
        $hari  = $this->request->getPost('jumlah_hari');

        $builder = $db->table('hari_efektif');
        $cek = $builder->where(['bulan' => $bulan, 'tahun' => $tahun])->get()->getRow();

        if ($cek) {
            $builder->where('id', $cek->id)->update(['jumlah_hari' => $hari]);
        } else {
            $builder->insert(['bulan' => $bulan, 'tahun' => $tahun, 'jumlah_hari' => $hari]);
        }

        return redirect()->back()->with('success', 'Hari efektif berhasil disimpan.');
    }

    public function getHari()
    {
        $db    = \Config\Database::connect();
        $bulan = $this->request->getGet('bulan');
        $tahun = $this->request->getGet('tahun');

        $cek = $db->table('hari_efektif')
                  ->where(['bulan' => $bulan, 'tahun' => $tahun])
                  ->get()->getRowArray();

        return $this->response->setJSON([
            'jumlah_hari' => $cek ? $cek['jumlah_hari'] : ''
        ]);
    }
}