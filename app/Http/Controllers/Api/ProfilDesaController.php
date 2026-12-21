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

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfilDesaRequest;
use App\Models\DataDesa;
use App\Services\ApiCacheInvalidator;

class ProfilDesaController extends Controller
{
    /**
     * Sinkronisasi identitas desa dari OpenSID.
     *
     * @group OpenSID Integration
     *
     * @bodyParam kode_desa string required Kode desa. Example: 3201012001
     * @bodyParam website string URL website desa. Example: https://desa.example.com
     * @bodyParam sebutan_desa string Sebutan desa. Example: Kampung
     * @bodyParam path string Path menu profil. Example: profil/desa
     * @response {
     *   "status": "success",
     *   "message": "Proses sinkronisasi identitas desa sudah selesai"
     * }
     */
    public function store(ProfilDesaRequest $request)
    {
        DataDesa::where('desa_id', $request->kode_desa)->update([
            'website' => $request->website,
            'sebutan_desa' => $request->sebutan_desa,
            'path' => $request->path,
        ]);

        // Update lewat query tidak memicu event model, jadi cache API desa dibersihkan di sini.
        app(ApiCacheInvalidator::class)->bersihkan(DataDesa::class);

        return response()->json([
            'status' => 'success',
            'message' => 'Proses sinkronisasi identitas desa sudah selesai',
        ]);
    }
}
