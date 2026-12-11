<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class RekapYaumiyahController extends BaseController
{
    public function index()
    {
        if (!auth()->loggedIn()) return redirect()->to('login');

        $db = \Config\Database::connect();
        $taAktif = $db->table('academic_years')->where('is_active', 1)->get()->getRowArray();
        
        if (!$taAktif) {
            return redirect()->to(base_url('home'))->with('error', 'Tidak ada tahun ajaran aktif.');
        }

        $daftarRombel = $db->table('class_rombel')
                           ->where('academic_year_id', $taAktif['id'])
                           ->orderBy('rombel_name', 'ASC')
                           ->get()->getResultArray();

        $data = [
            'title'        => 'Pilih Kelas Jurnal Yaumiyah',
            'daftarRombel' => $daftarRombel
        ];

        return view('guru/yaumiyah/index', $data);
    }

    public function rekapKelas($rombel_id)
    {
        if (!auth()->loggedIn()) return redirect()->to('login');

        $db = \Config\Database::connect();
        $rombel = $db->table('class_rombel')->where('id', $rombel_id)->get()->getRowArray();
        if (!$rombel) return redirect()->to('guru/yaumiyah')->with('error', 'Rombel tidak ditemukan.');

        // Ambil filter dari URL (GET)
        $tipe_filter = $this->request->getGet('tipe_filter') ?? 'bulan';
        $bulan       = sprintf('%02d', $this->request->getGet('bulan') ?? date('m'));
        $semester    = $this->request->getGet('semester') ?? 'ganjil';
        $tahun       = $this->request->getGet('tahun') ?? date('Y');

        if ($tipe_filter === 'semester') {
            $bulan_array = ($semester === 'ganjil')
                ? ['07', '08', '09', '10', '11', '12']
                : ['01', '02', '03', '04', '05', '06'];

            $cekHari = $db->table('hari_efektif')
                          ->whereIn('bulan', $bulan_array)
                          ->where('tahun', $tahun)
                          ->selectSum('jumlah_hari')
                          ->get()->getRowArray();

            // Jika belum disetting di database, default 20 hari x 6 bulan = 120 hari
            $hariEfektif = ($cekHari && (int)$cekHari['jumlah_hari'] > 0)
                ? (int)$cekHari['jumlah_hari']
                : 120;
        } else {
            $bulan_array = [$bulan];

            $cekHari = $db->table('hari_efektif')
                          ->where('bulan', $bulan)
                          ->where('tahun', $tahun)
                          ->get()->getRowArray();

            // Jika belum disetting di database, default 20 hari
            $hariEfektif = ($cekHari && (int)$cekHari['jumlah_hari'] > 0)
                ? (int)$cekHari['jumlah_hari']
                : 20;
        }

        // 2. Tentukan Target Dinamis
        $targetHarian   = $hariEfektif;
        $targetMingguan = ceil($hariEfektif / 5); // 1x per 5 hari

        // Target Shaum dinamis (menyesuaikan bulanan atau semesteran)
        $jumlahBulanAktif = count($bulan_array);
        $targetShaum      = $jumlahBulanAktif * 2;
        if ($jumlahBulanAktif == 1 && $hariEfektif <= 15) {
            $targetShaum = 1;
        }

        $daftarSiswa = $db->table('class_rombel_students crs')
                          ->select('u.id as student_id, u.username')
                          ->join('users u', 'u.id = crs.student_id')
                          ->where('crs.rombel_id', $rombel_id)
                          ->orderBy('u.username', 'ASC')
                          ->get()->getResultArray();

        $rekapData = [];

        // Fungsi helper untuk menghitung persentase maksimal 100%
        $calcPercent = function ($total, $target) {
            if ($target == 0) return 0;
            $percent = ($total / $target) * 100;
            return $percent > 100 ? 100 : $percent;
        };

        foreach ($daftarSiswa as $siswa) {
            $sId = $siswa['student_id'];

            // Sabtu dan Minggu tidak dihitung (DAYOFWEEK != 1 Minggu dan != 7 Sabtu)
            $hitung = $db->table('yaumiyah')
                         ->select('
                            SUM(dzuhur) as total_dzuhur, SUM(ashar) as total_ashar,
                            SUM(bakdiah_dzuhur) as total_bakdiah, SUM(duha) as total_duha,
                            SUM(tahajud) as total_tahajud, SUM(tilawah) as total_tilawah,
                            SUM(infaq) as total_infaq, SUM(shaum) as total_shaum,
                            SUM(literasi) as total_literasi
                         ')
                         ->where('student_id', $sId)
                         ->whereIn('MONTH(tanggal)', $bulan_array)
                         ->where('YEAR(tanggal)', $tahun)
                         ->where('DAYOFWEEK(tanggal) !=', 1)
                         ->where('DAYOFWEEK(tanggal) !=', 7)
                         ->get()->getRowArray();

            $pDzuhur   = $calcPercent($hitung['total_dzuhur'] ?? 0, $targetHarian);
            $pAshar    = $calcPercent($hitung['total_ashar'] ?? 0, $targetHarian);
            $pBakdiah  = $calcPercent($hitung['total_bakdiah'] ?? 0, $targetHarian);
            $pDuha     = $calcPercent($hitung['total_duha'] ?? 0, $targetHarian);
            $pTahajud  = $calcPercent($hitung['total_tahajud'] ?? 0, $targetMingguan);
            $pTilawah  = $calcPercent($hitung['total_tilawah'] ?? 0, $targetHarian);
            $pInfaq    = $calcPercent($hitung['total_infaq'] ?? 0, $targetMingguan);
            $pShaum    = $calcPercent($hitung['total_shaum'] ?? 0, $targetShaum);
            $pLiterasi = $calcPercent($hitung['total_literasi'] ?? 0, $targetHarian);

            // Hitung rata-rata dari 9 aspek
            $rataRata = ($pDzuhur + $pAshar + $pBakdiah + $pDuha + $pTahajud + $pTilawah + $pInfaq + $pShaum + $pLiterasi) / 9;

            $rekapData[] = [
                'username'   => $siswa['username'],
                'p_dzuhur'   => $pDzuhur,
                'p_ashar'    => $pAshar,
                'p_bakdiah'  => $pBakdiah,
                'p_duha'     => $pDuha,
                'p_tahajud'  => $pTahajud,
                'p_tilawah'  => $pTilawah,
                'p_infaq'    => $pInfaq,
                'p_shaum'    => $pShaum,
                'p_literasi' => $pLiterasi,
                'rata_rata'  => $rataRata,
                'ranking'    => 0,
            ];
        }

        // Hitung Ranking berdasarkan nilai rata-rata tertinggi (mendukung nilai kembar)
        if (!empty($rekapData)) {
            $skorList = array_map(fn($r) => round($r['rata_rata'], 2), $rekapData);
            rsort($skorList);

            foreach ($rekapData as &$row) {
                $skorSiswa      = round($row['rata_rata'], 2);
                $posisi         = array_search($skorSiswa, $skorList);
                $row['ranking'] = ($posisi !== false) ? ($posisi + 1) : '-';
            }
            unset($row);
        }

        $data = [
            'title'       => 'Rekap Jurnal Yaumiyah - Kelas ' . $rombel['rombel_name'],
            'rombel'      => $rombel,
            'tipe_filter' => $tipe_filter,
            'bulan'       => $bulan,
            'semester'    => $semester,
            'tahun'       => $tahun,
            'hariEfektif' => $hariEfektif,
            'rekapData'   => $rekapData
        ];

        return view('guru/yaumiyah/rekap_kelas', $data);
    }

    // Fungsi Monitoring Bulanan (Senin - Jumat)
    public function monitoringBulanan($rombel_id)
    {
        if (!auth()->loggedIn()) return redirect()->to('login');

        $db = \Config\Database::connect();
        $rombel = $db->table('class_rombel')->where('id', $rombel_id)->get()->getRowArray();
        if (!$rombel) return redirect()->to('guru/yaumiyah')->with('error', 'Rombel tidak ditemukan.');

        $bulan = $this->request->getGet('bulan') ?? date('m');
        $tahun = $this->request->getGet('tahun') ?? date('Y');
        $jumlahHari = date('t', strtotime("$tahun-$bulan-01"));

        $hariAktif = [];
        for ($i = 1; $i <= $jumlahHari; $i++) {
            $tglFull = sprintf('%04d-%02d-%02d', $tahun, $bulan, $i);
            $dayOfWeek = date('N', strtotime($tglFull));
            if ($dayOfWeek <= 5) {
                $hariAktif[] = $i;
            }
        }

        $daftarSiswa = $db->table('class_rombel_students crs')
                          ->select('u.id as student_id, u.username')
                          ->join('users u', 'u.id = crs.student_id')
                          ->where('crs.rombel_id', $rombel_id)
                          ->orderBy('u.username', 'ASC')
                          ->get()->getResultArray();

        $siswaIds = array_column($daftarSiswa, 'student_id');
        $yaumiyahBulanIni = [];
        
        if (!empty($siswaIds)) {
            $yaumiyahBulanIni = $db->table('yaumiyah')
                                   ->whereIn('student_id', $siswaIds)
                                   ->where('MONTH(tanggal)', $bulan)
                                   ->where('YEAR(tanggal)', $tahun)
                                   ->get()->getResultArray();
        }

        $yaumiyahData = [];
        $totalPerSiswa = [];
        
        foreach ($daftarSiswa as $siswa) {
            $totalPerSiswa[$siswa['student_id']] = array_fill(1, 9, 0);
        }

        foreach ($yaumiyahBulanIni as $row) {
            $tgl = (int)date('j', strtotime($row['tanggal']));
            $sId = $row['student_id'];
            
            $yaumiyahData[$sId][$tgl] = [
                1 => $row['dzuhur'],
                2 => $row['ashar'],
                3 => $row['bakdiah_dzuhur'],
                4 => $row['duha'],
                5 => $row['tahajud'],
                6 => $row['tilawah'],
                7 => $row['infaq'],
                8 => $row['shaum'],
                9 => $row['literasi']
            ];

            if (in_array($tgl, $hariAktif) && isset($totalPerSiswa[$sId])) {
                $totalPerSiswa[$sId][1] += $row['dzuhur'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][2] += $row['ashar'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][3] += $row['bakdiah_dzuhur'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][4] += $row['duha'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][5] += $row['tahajud'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][6] += $row['tilawah'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][7] += $row['infaq'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][8] += $row['shaum'] == 1 ? 1 : 0;
                $totalPerSiswa[$sId][9] += $row['literasi'] == 1 ? 1 : 0;
            }
        }

        $data = [
            'title'         => 'Monitoring Yaumiyah - Kelas ' . $rombel['rombel_name'],
            'rombel'        => $rombel,
            'bulan'         => $bulan,
            'tahun'         => $tahun,
            'hariAktif'     => $hariAktif,
            'daftarSiswa'   => $daftarSiswa,
            'yaumiyahData'  => $yaumiyahData,
            'totalPerSiswa' => $totalPerSiswa
        ];

        return view('guru/yaumiyah/monitoring', $data);
    }
}