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
use App\Models\PpidDokumen;
use Illuminate\Http\Request;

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
    public function create(array $input, Request $request): PpidDokumen
    {
        $input = $this->prepare($input, $request, null);

        return PpidDokumen::create($input);
    }

    /**
     * Perbarui dokumen. Berkas lama dihapus hanya setelah pembaruan database berhasil,
     * dan hanya bila berkasnya diganti atau tipenya berubah ke URL.
     */
    public function update(PpidDokumen $dokumen, array $input, Request $request): PpidDokumen
    {
        $obsolete = $this->obsoleteFile($dokumen, $input, $request);

        $dokumen->update($this->prepare($input, $request, $dokumen));

        $this->files->delete($obsolete);

        return $dokumen;
    }

    /**
     * Sesuaikan input dengan tipe dokumen: URL tidak menyimpan berkas, file tidak menyimpan URL.
     */
    protected function prepare(array $input, Request $request, ?PpidDokumen $existing): array
    {
        if ($input['tipe_dokumen'] === PpidTipeDokumenEnum::Url) {
            $input['file_path'] = null;

            return $input;
        }

        $input['url'] = null;

        if ($request->hasFile('file_path')) {
            $input['file_path'] = $this->files->store($request->file('file_path'));
        } elseif ($existing && ! empty($existing->file_path)) {
            $input['file_path'] = $existing->file_path;
        }

        return $input;
    }

    /**
     * Path berkas lama yang harus dihapus setelah update: saat diganti atau pindah ke URL.
     */
    protected function obsoleteFile(PpidDokumen $dokumen, array $input, Request $request): ?string
    {
        if ($dokumen->tipe_dokumen !== PpidTipeDokumenEnum::File || empty($dokumen->file_path)) {
            return null;
        }

        $pindahKeUrl = $input['tipe_dokumen'] === PpidTipeDokumenEnum::Url;
        $gantiBerkas = $request->hasFile('file_path');

        return $pindahKeUrl || $gantiBerkas ? $dokumen->file_path : null;
    }
}
