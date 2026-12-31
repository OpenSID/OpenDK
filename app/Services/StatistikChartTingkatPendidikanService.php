<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package    OpenDK
 * @author     Tim Pengembang OpenDesa
 * @copyright  Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

namespace App\Services;

use App\Enums\LabelStatistik;
use App\Models\DataDesa;
use Illuminate\Support\Facades\DB;

class StatistikChartTingkatPendidikanService extends BaseApiService
{
    public function chart($did, $year)
    {
        if ($this->useDatabaseGabungan()) {
            $data = [
                'grafik' => $this->dataGabungan($did, $year),
                'tabel' => [],
            ];

            return $data;
        }
        return $this->localChart($did, $year);
    }

    /**
     * Mengelompokkan respons group_by=desa menjadi satu baris per desa.
     * Respons kosong dianggap gagal diambil, sehingga tidak ditampilkan sebagai nol.
     */
    public function kelompokPerDesa(array $items, iterable $desaAll): array
    {
        if ($items === []) {
            return [];
        }

        $perDesa = $this->kelompokPerAtribut($items, 'kode_desa');

        $dataPendidikan = [];
        foreach ($desaAll as $desa) {
            if (! $perDesa->has($desa->kode_desa)) {
                continue;
            }
            $dataPendidikan[] = $this->mappingDataPendidikan($perDesa->get($desa->kode_desa), $desa->nama);
        }

        return $dataPendidikan;
    }

    /**
     * Mengubah respons group_by=tahun menjadi satu baris per tahun, dalam urutan $years.
     * Respons kosong dianggap gagal diambil dan tidak ditampilkan sebagai nol.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int|string>  $years
     *
     * @return array<int, array<string, mixed>>
     */
    public function kelompokPerTahun(array $items, array $years): array
    {
        if ($items === []) {
            return [];
        }

        $perTahun = $this->kelompokPerAtribut($items, 'tahun');

        $dataPendidikan = [];
        foreach ($years as $tahun) {
            $tahun = (int) $tahun;
            $dataPendidikan[] = $this->mappingDataPendidikan($perTahun->get($tahun, collect()), $tahun);
        }

        return $dataPendidikan;
    }

    private function dataGabungan($did, $year)
    {
        $dataPendidikan = [];
        if ($year == 'Semua' && $did == 'Semua') {
            $dataPendidikan = $this->dataGabunganSemua();
        } elseif ($year != 'Semua' && $did == 'Semua') {
            $dataPendidikan = $this->dataGabunganSemuaDesa($year);
        } elseif ($year != 'Semua' && $did != 'Semua') {
            $dataPendidikan = $this->dataGabunganSpesifik($did, $year);
        } elseif ($year == 'Semua' && $did != 'Semua') {
            $dataPendidikan = $this->dataGabunganSemuaTahun($did);
        }

        return $dataPendidikan;
    }

    private function dataGabunganSemua(): array
    {
        $dataPendidikan = [];

        try {
            $items = $this->apiCached('/api/v1/statistik-web/penduduk', [
                'filter[id]' => 'pendidikan-dalam-kk',
                'filter[tahun]' => implode(',', years_list()),
                'filter[kode_kecamatan]' => config('profil.kecamatan_id'),
                'filter[group_by]' => 'tahun',
            ]);
            $dataPendidikan = $this->kelompokPerTahun($items, years_list());
        } catch (\Exception $e) {
            \Log::error('Failed get data in '.__FILE__.' function '.__METHOD__. $e->getMessage());
        }

        return $dataPendidikan;
    }

    private function dataGabunganSemuaDesa($year)
    {
        $dataPendidikan = [];
        $desaAll = (new DesaService)->listDesa();

        try {
            // Satu request untuk semua desa dalam kecamatan; pengelompokan per desa dilakukan di sini.
            $items = $this->apiCached('/api/v1/statistik-web/penduduk', $this->paramsPendidikanPerDesa($year));
            $dataPendidikan = $this->kelompokPerDesa($items, $desaAll);
        } catch (\Exception $e) {
            \Log::error('Failed get data in '.__FILE__.' function '.__METHOD__. $e->getMessage());
        }
        return $dataPendidikan;
    }

    /**
     * Parameter request per desa untuk satu tahun. Dipakai juga untuk membaca cache tampilan "Semua desa".
     *
     * @return array<string, mixed>
     */
    private function paramsPendidikanPerDesa($year): array
    {
        return [
            'filter[id]' => 'pendidikan-dalam-kk',
            'filter[tahun]' => $year,
            'filter[kode_kecamatan]' => config('profil.kecamatan_id'),
            'filter[group_by]' => 'desa',
        ];
    }

    private function dataGabunganSpesifik($did, $year)
    {
        $dataPendidikan = [];
        $filters = [
            'filter[id]' => 'pendidikan-dalam-kk',
            'filter[tahun]' => $year,
            'filter[desa]' => $did,
            'filter[kode_kecamatan]' => config('profil.kecamatan_id'),
        ];

        try {
            // Bila tampilan "Semua desa" untuk tahun ini sudah ada di cache, ambil baris desa dari sana.
            $perDesa = $this->kelompokPerAtribut(
                $this->ambilCacheStatistik('/api/v1/statistik-web/penduduk', $this->paramsPendidikanPerDesa($year)) ?? [],
                'kode_desa'
            );
            if ($perDesa->has($did)) {
                return [$this->mappingDataPendidikan($perDesa->get($did), $year)];
            }

            $json = $this->apiCached('/api/v1/statistik-web/penduduk', $filters);
            $dataPendidikan[] = $this->mappingDataPendidikan($json, $year);
        } catch (\Exception $e) {
            \Log::error('Failed get data in '.__FILE__.' function '.__METHOD__. $e->getMessage());
        }
        return $dataPendidikan;
    }

    private function dataGabunganSemuaTahun($did): array
    {
        $dataPendidikan = [];

        try {
            $items = $this->apiCached('/api/v1/statistik-web/penduduk', [
                'filter[id]' => 'pendidikan-dalam-kk',
                'filter[tahun]' => implode(',', years_list()),
                'filter[desa]' => $did,
                'filter[kode_kecamatan]' => config('profil.kecamatan_id'),
                'filter[group_by]' => 'tahun',
            ]);
            $dataPendidikan = $this->kelompokPerTahun($items, years_list());
        } catch (\Exception $e) {
            \Log::error('Failed get data in '.__FILE__.' function '.__METHOD__. $e->getMessage());
        }

        return $dataPendidikan;
    }

    private function mappingDataPendidikan($response, $year){
        $dataFilter = collect($response)->filter(function ($item) {
            return !in_array($item['id'], [LabelStatistik::Total, LabelStatistik::Jumlah, LabelStatistik::BelumMengisi]);
        })->mapWithKeys(function ($item) {
            return [$item['attributes']['nama'] => $item['attributes']['jumlah']];
        })->toArray();

        return [
            'year' => $year,
            'tidak_tamat_sekolah' => ($dataFilter['TIDAK / BELUM SEKOLAH'] ?? 0) + ($dataFilter['BELUM TAMAT SD/SEDERAJAT'] ?? 0),
            'tamat_sd' => $dataFilter['TAMAT SD / SEDERAJAT'] ?? 0,
            'tamat_smp' => $dataFilter['SLTP/SEDERAJAT'] ?? 0,
            'tamat_sma' => $dataFilter['SLTA / SEDERAJAT'] ?? 0,
            'tamat_diploma_sederajat' => ($dataFilter['DIPLOMA I / II'] ?? 0) + ($dataFilter['AKADEMI/ DIPLOMA III/S. MUDA'] ?? 0),
        ];
    }

    private function localChart($did, $year)
    {
        // Grafik Data TIngkat Pendidikan
        $dataPendidikan = [];
        if ($year == 'Semua' && $did == 'Semua') {
            foreach (years_list() as $yearl) {
                // SD
                $queryPendidikan = DB::table('das_tingkat_pendidikan')
                    ->where('tahun', '=', $yearl);

                $dataPendidikan[] = [
                    'year' => $yearl,
                    'tidak_tamat_sekolah' => $queryPendidikan->sum('tidak_tamat_sekolah'),
                    'tamat_sd' => $queryPendidikan->sum('tamat_sd'),
                    'tamat_smp' => $queryPendidikan->sum('tamat_smp'),
                    'tamat_sma' => $queryPendidikan->sum('tamat_sma'),
                    'tamat_diploma_sederajat' => $queryPendidikan->sum('tamat_diploma_sederajat'),
                ];
            }
        } elseif ($year != 'Semua' && $did == 'Semua') {
            $dataTabel = [];
            // Quartal
            $desa = DataDesa::all();
            foreach ($desa as $value) {
                $queryPendidikan = DB::table('das_tingkat_pendidikan')
                    ->select(
                        DB::raw('sum(tidak_tamat_sekolah) as tidak_tamat_sekolah'),
                        DB::raw('sum(tamat_sd) as tamat_sd'),
                        DB::raw('sum(tamat_smp) as tamat_smp'),
                        DB::raw('sum(tamat_sma) as tamat_sma'),
                        DB::raw('sum(tamat_diploma_sederajat) as tamat_diploma_sederajat')
                    )
                    ->where('tahun', $year)
                    ->where('desa_id', '=', $value->desa_id)
                    ->get()->first();

                $dataTabel[] = [
                    'year' => $value->nama,
                    'tidak_tamat_sekolah' => intval($queryPendidikan->tidak_tamat_sekolah),
                    'tamat_sd' => intval($queryPendidikan->tamat_sd),
                    'tamat_smp' => intval($queryPendidikan->tamat_smp),
                    'tamat_sma' => intval($queryPendidikan->tamat_sma),
                    'tamat_diploma_sederajat' => intval($queryPendidikan->tamat_diploma_sederajat),
                ];
            }

            $dataPendidikan = $dataTabel;
        } elseif ($year != 'Semua' && $did != 'Semua') {
            $dataTabel = [];
            // Quartal
            foreach (semester() as $key => $value) {
                $queryPendidikan = DB::table('das_tingkat_pendidikan')
                    ->select(
                        DB::raw('sum(tidak_tamat_sekolah) as tidak_tamat_sekolah'),
                        DB::raw('sum(tamat_sd) as tamat_sd'),
                        DB::raw('sum(tamat_smp) as tamat_smp'),
                        DB::raw('sum(tamat_sma) as tamat_sma'),
                        DB::raw('sum(tamat_diploma_sederajat) as tamat_diploma_sederajat')
                    )
                    ->where('tahun', $year)
                    ->where('desa_id', '=', $did)
                    ->get()->first();

                // return $queryPendidikan;
                $dataTabel[] = [
                    'year' => 'Semester '.$key,
                    'tidak_tamat_sekolah' => intval($queryPendidikan->tidak_tamat_sekolah),
                    'tamat_sd' => intval($queryPendidikan->tamat_sd),
                    'tamat_smp' => intval($queryPendidikan->tamat_smp),
                    'tamat_sma' => intval($queryPendidikan->tamat_sma),
                    'tamat_diploma_sederajat' => intval($queryPendidikan->tamat_diploma_sederajat),
                ];
            }

            $dataPendidikan = $dataTabel;
        } elseif ($year == 'Semua' && $did != 'Semua') {
            foreach (years_list() as $yearl) {
                // SD
                $queryPendidikan = DB::table('das_tingkat_pendidikan')
                    ->where('tahun', '=', $yearl)
                    ->where('desa_id', $did);

                $dataPendidikan[] = [
                    'year' => $yearl,
                    'tidak_tamat_sekolah' => $queryPendidikan->sum('tidak_tamat_sekolah'),
                    'tamat_sd' => $queryPendidikan->sum('tamat_sd'),
                    'tamat_smp' => $queryPendidikan->sum('tamat_smp'),
                    'tamat_sma' => $queryPendidikan->sum('tamat_sma'),
                    'tamat_diploma_sederajat' => $queryPendidikan->sum('tamat_diploma_sederajat'),
                ];
            }
        }

        // Data Tabel AKI & AKB
        $tabelKesehatan = [];

        return [
            'grafik' => $dataPendidikan,
            'tabel' => $tabelKesehatan,
        ];
    }
}
