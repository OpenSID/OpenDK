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

namespace App\Console\Commands;

use App\Services\BuildInfoService;
use App\Services\CacheDiagnosisService;
use Illuminate\Console\Command;

class DiagnosaCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'opendk:diagnosa-cache
                            {--berkas : Hitung juga jumlah berkas di store cache file (bisa lambat)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tampilkan identitas build dan status cache (driver, cache framework, OPcache, cache_keys)';

    /**
     * Execute the console command.
     */
    public function handle(BuildInfoService $buildInfo, CacheDiagnosisService $diagnosis): int
    {
        $build = $buildInfo->get();
        $cache = $diagnosis->get();

        $this->info('Identitas build');
        $this->table(['Item', 'Nilai'], [
            ['Versi', $build['version']],
            ['Commit', $build['commit'] ?? 'tidak diketahui'],
            ['Waktu build', $this->tanggal($build['built_at'])],
            ['Sumber', BuildInfoService::LABEL_SUMBER[$build['source']] ?? 'tidak diketahui'],
            ['Aset admin', $this->aset($build['assets']['admin'])],
            ['Aset tema default', $this->aset($build['assets']['tema'])],
        ]);

        $this->info('Status cache');
        $baris = [
            ['Store / driver', $cache['driver']['store'] . ' / ' . ($cache['driver']['driver'] ?? '-')],
            ['Config cache', $this->status($cache['framework']['config'])],
            ['Route cache', $this->status($cache['framework']['route'])],
            ['Event cache', $this->status($cache['framework']['event'])],
            ['OPcache', $this->opcache($cache['opcache'])],
            ['Baris cache_keys', (string) $cache['cache_keys']['total']],
            ['cache_keys tertua', $this->tanggal($cache['cache_keys']['tertua'])],
            ['cache_keys terbaru', $this->tanggal($cache['cache_keys']['terbaru'])],
        ];

        if ($this->option('berkas')) {
            $jumlah = $diagnosis->jumlahBerkasCache();
            $baris[] = ['Berkas cache', $jumlah === null ? 'bukan driver file' : (string) $jumlah];
        }

        $this->table(['Item', 'Nilai'], $baris);

        if ($cache['cache_keys']['per_prefix'] !== []) {
            $this->info('Sebaran cache_keys per prefix');
            $this->table(['Prefix', 'Jumlah', 'Tertua', 'Terbaru'], array_map(fn ($item) => [
                $item['nama'] ?? '(kosong)',
                $item['jumlah'],
                $this->tanggal($item['tertua']),
                $this->tanggal($item['terbaru']),
            ], $cache['cache_keys']['per_prefix']));
        }

        return self::SUCCESS;
    }

    protected function tanggal($tanggal): string
    {
        return $tanggal ? $tanggal->format('Y-m-d H:i:s T') : 'tidak diketahui';
    }

    protected function status(bool $aktif): string
    {
        return $aktif ? 'aktif' : 'tidak aktif';
    }

    protected function aset(?array $aset): string
    {
        return $aset ? "{$aset['hash']} ({$this->tanggal($aset['updated_at'])})" : 'manifest tidak ditemukan';
    }

    protected function opcache(array $opcache): string
    {
        if (! $opcache['tersedia']) {
            return 'tidak tersedia';
        }

        if (! $opcache['aktif']) {
            return 'tidak aktif';
        }

        return "aktif ({$opcache['skrip']} skrip, {$opcache['hits']} hit, {$opcache['misses']} miss)";
    }
}
