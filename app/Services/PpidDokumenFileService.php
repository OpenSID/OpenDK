<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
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
 * @copyright  Hak Cipta 2017 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Mengelola berkas fisik dokumen PPID.
 *
 * Berkas disimpan di storage/app/public/ppid/dokumen dan path tersimpan di database
 * berbentuk "storage/ppid/dokumen/{nama}". Semua operasi disk dibatasi ke direktori tersebut.
 */
class PpidDokumenFileService
{
    public const DIRECTORY = 'ppid/dokumen';

    /**
     * Ubah path tersimpan menjadi path absolut di disk storage.
     * Mengembalikan null bila path kosong, bukan milik direktori dokumen PPID, atau tidak ada.
     */
    public function resolve(?string $filePath): ?string
    {
        if (empty($filePath) || ! Str::startsWith($filePath, 'storage/')) {
            return null;
        }

        $baseDirectory = realpath(storage_path('app/public/'.self::DIRECTORY));
        if ($baseDirectory === false) {
            return null;
        }

        $candidate = realpath(storage_path('app/public/'.Str::after($filePath, 'storage/')));
        if ($candidate === false || ! Str::startsWith($candidate, $baseDirectory.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $candidate;
    }

    /**
     * Hapus berkas fisik bila ada dan berada di direktori dokumen PPID.
     */
    public function delete(?string $filePath): void
    {
        $resolved = $this->resolve($filePath);

        if ($resolved !== null && File::exists($resolved)) {
            File::delete($resolved);
        }
    }
}
