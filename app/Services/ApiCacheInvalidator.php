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

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Membersihkan cache API frontend yang bergantung pada suatu model,
 * berdasarkan peta `theme-api.invalidasi`.
 *
 * Dipanggil oleh ApiCacheObserver (event Eloquent) dan langsung oleh jalur tulis
 * massal (updateOrInsert, query update/delete) yang tidak memicu event model.
 */
class ApiCacheInvalidator
{
    public function __construct(protected CacheService $cacheService)
    {
    }

    /**
     * Bersihkan cache yang bergantung pada model. Bila dipanggil di dalam transaksi,
     * pembersihan ditunda sampai commit agar request lain tidak sempat menyimpan ulang data lama.
     *
     * @param  class-string  $model
     */
    public function bersihkan(string $model): void
    {
        $aturan = config("theme-api.invalidasi.{$model}");

        if (! is_array($aturan)) {
            return;
        }

        DB::afterCommit(fn () => $this->hapus($model, $aturan));
    }

    /**
     * Prefix cache API yang dibersihkan untuk model, sesuai konfigurasi theme-api.<nama>.cache_prefix.
     *
     * @param  class-string  $model
     *
     * @return array<int, string>
     */
    public function prefixes(string $model): array
    {
        return collect(config("theme-api.invalidasi.{$model}.prefix", []))
            ->map(fn (string $nama) => config("theme-api.{$nama}.cache_prefix"))
            ->filter()
            ->values()
            ->all();
    }

    protected function hapus(string $model, array $aturan): void
    {
        try {
            foreach ($this->prefixes($model) as $prefix) {
                $this->cacheService->removeCachePrefix($prefix);
            }

            foreach ($aturan['kunci'] ?? [] as $kunci) {
                Cache::forget($kunci);
            }
        } catch (Throwable $e) {
            // Kegagalan cache tidak boleh menggagalkan penyimpanan data.
            Log::error('Gagal membersihkan cache API', ['model' => $model, 'message' => $e->getMessage()]);
        }
    }
}
