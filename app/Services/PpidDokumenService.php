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

use App\Enums\PpidTipeDokumenEnum;
use App\Http\Requests\PpidDokumenRequest;
use App\Models\PpidDokumen;
use Illuminate\Http\UploadedFile;

/**
 * Logika penyimpanan dokumen PPID (tipe file atau URL), termasuk pergantian berkas.
 */
class PpidDokumenService
{
    public function __construct(private PpidDokumenFileService $files)
    {
    }

    /**
     * Buat dokumen baru dari input yang sudah divalidasi.
     */
    public function create(array $input, PpidDokumenRequest $request): PpidDokumen
    {
        return PpidDokumen::create($this->prepare($input, $request, null));
    }

    /**
     * Perbarui dokumen. Berkas lama dihapus hanya bila diganti atau tipe berubah ke URL.
     */
    public function update(PpidDokumen $dokumen, array $input, PpidDokumenRequest $request): PpidDokumen
    {
        $dokumen->update($this->prepare($input, $request, $dokumen));

        return $dokumen;
    }

    /**
     * Sesuaikan input dengan tipe dokumen: URL tidak menyimpan berkas, file tidak menyimpan URL.
     */
    protected function prepare(array $input, PpidDokumenRequest $request, ?PpidDokumen $existing): array
    {
        if ($input['tipe_dokumen'] === PpidTipeDokumenEnum::Url) {
            if ($existing && $existing->tipe_dokumen === PpidTipeDokumenEnum::File) {
                $this->files->delete($existing->file_path);
            }

            $input['file_path'] = null;

            return $input;
        }

        $input['url'] = null;

        if ($request->hasFile('file_path')) {
            if ($existing) {
                $this->files->delete($existing->file_path);
            }

            $input['file_path'] = $this->storeUploadedFile($request->file('file_path'));
        } elseif ($existing && ! empty($existing->file_path)) {
            $input['file_path'] = $existing->file_path;
        }

        return $input;
    }

    /**
     * Simpan berkas ke storage/app/public/ppid/dokumen dan kembalikan path "storage/...".
     */
    protected function storeUploadedFile(UploadedFile $file): string
    {
        $path = $file->storeAs('public/'.PpidDokumenFileService::DIRECTORY, $file->hashName());

        return str_replace('public/', 'storage/', $path);
    }
}
