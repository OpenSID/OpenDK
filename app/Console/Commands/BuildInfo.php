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
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BuildInfo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'opendk:build-info
                            {--commit= : SHA commit rilis (7-40 karakter heksadesimal); bila kosong dibaca dari .git}
                            {--hapus : Hapus berkas identitas build}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Catat identitas build (versi, commit, waktu build) untuk ditampilkan di Info Sistem; jalankan setiap deploy';

    /**
     * Execute the console command.
     */
    public function handle(BuildInfoService $buildInfo): int
    {
        $path = $buildInfo->buildFilePath();

        if ($this->option('hapus')) {
            File::delete($path);
            $this->info('Berkas identitas build dihapus.');

            return self::SUCCESS;
        }

        $commit = $this->option('commit');

        if ($commit !== null) {
            $commit = strtolower(trim($commit));

            if (! BuildInfoService::isValidCommit($commit)) {
                $this->error('Nilai --commit harus berupa SHA heksadesimal 7-40 karakter.');

                return self::INVALID;
            }
        } else {
            $commit = $buildInfo->gitCommit();

            if ($commit === null) {
                $this->warn('Commit tidak ditemukan di .git; gunakan --commit=<sha>. Berkas tetap ditulis tanpa commit.');
            }
        }

        $data = [
            'version' => (string) config('app.version'),
            'commit' => $commit,
            'built_at' => now()->toIso8601String(),
        ];

        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);

        $this->info("Identitas build ditulis: {$data['version']} ({$this->tampilkan($commit)}) pada {$data['built_at']}");

        return self::SUCCESS;
    }

    protected function tampilkan(?string $commit): string
    {
        return $commit ? substr($commit, 0, 7) : 'commit tidak diketahui';
    }
}
