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

use App\Models\Penduduk;
use Illuminate\Support\Facades\Log;

class StatistikChartPendudukService extends BaseApiService
{
    /**
     * @param  mixed  $did  kode desa, atau 'Semua'. Tidak diberi tipe string karena berasal dari query string.
     * @param  array<int, int|string>  $listYears
     * @return array<int, array{year: int, value_lk: int, value_pr: int}>
     */
    public function chart($did, array $listYears): array
    {
        if ($this->useDatabaseGabungan()) {
            $data = [];
            try {
                // Satu request per 30 tahun (batas API), bukan satu request per tahun.
                foreach ($this->daftarTahunPerPermintaan($listYears) as $potonganTahun) {
                    $items = $this->apiCached('/api/v1/statistik-web/penduduk', array_filter([
                        'filter[id]' => 'jenis-kelamin',
                        'filter[kode_kecamatan]' => $this->kodeKecamatan,
                        'filter[desa]' => $did !== 'Semua' ? $did : null,
                        'filter[tahun]' => implode(',', $potonganTahun),
                        'filter[group_by]' => 'tahun',
                    ]));
                    $data = array_merge($data, $this->ringkasPerTahun($items, $potonganTahun));
                }
            } catch (\Exception $e) {
                Log::error('Failed get data in '.__FILE__.' function chart()'. $e->getMessage());
            }

            return $data;
        }

        return $this->localChart($did, $listYears);
    }

    /**
     * Memecah daftar tahun menjadi potongan maksimal 30 tahun, sesuai batas filter[tahun] API.
     *
     * @param  array<int, int|string>  $listYears
     *
     * @return array<int, array<int, int>>
     */
    public function daftarTahunPerPermintaan(array $listYears): array
    {
        $tahun = array_values(array_unique(array_map('intval', $listYears)));
        sort($tahun);

        return array_chunk($tahun, 30);
    }

    /**
     * Mengubah respons group_by=tahun menjadi satu baris per tahun, dalam urutan $listYears.
     * Respons kosong dianggap gagal diambil dan tidak ditampilkan sebagai nol.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, int|string>  $listYears
     *
     * @return array<int, array{year: int, value_lk: int, value_pr: int}>
     */
    public function ringkasPerTahun(array $items, array $listYears): array
    {
        if ($items === []) {
            return [];
        }

        $perTahun = $this->kelompokPerAtribut($items, 'tahun');

        $data = [];
        foreach ($listYears as $tahun) {
            $tahun = (int) $tahun;
            $json = $perTahun->get($tahun, collect())->keyBy('id');
            $data[] = [
                'year' => $tahun,
                'value_lk' => (int) ($json->get(1)['attributes']['jumlah'] ?? 0),
                'value_pr' => (int) ($json->get(2)['attributes']['jumlah'] ?? 0),
            ];
        }

        return $data;
    }

    private function localChart($did, $listYears){
        // Data Grafik Pertumbuhan
        $penduduk = new Penduduk();
        $data = [];
        foreach ($listYears as $yearls) {
            $query = $penduduk->getPendudukAktif($did, $yearls);
            $queryResultLaki = (clone $query)->where('sex', 1)->count();
            $queryResultPerempuan = (clone $query)->where('sex', 2)->count();

            $data[] = ['year' => $yearls, 'value_lk' => $queryResultLaki, 'value_pr' => $queryResultPerempuan];
        }
        return $data;
    }
}
