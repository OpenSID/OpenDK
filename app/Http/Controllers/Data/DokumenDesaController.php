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

namespace App\Http\Controllers\Data;

use App\Http\Controllers\Controller;
use App\Models\DokumenDesa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\DataTables;

class DokumenDesaController extends Controller
{
    public function index()
    {
        $page_title = 'Dokumen Desa';
        $page_description = 'Dokumen Kiriman Desa';

        return view('data.dokumen-desa.index', [
            'page_title'       => $page_title,
            'page_description' => $page_description,
            'jenis'            => DokumenDesa::JENIS,
            'tahun'            => DokumenDesa::whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun'),
        ]);
    }

    public function getData(Request $request)
    {
        $query = DB::table('das_dokumen_desa')
            ->leftJoin('das_data_desa', 'das_dokumen_desa.desa_id', '=', 'das_data_desa.desa_id')
            ->select([
                'das_dokumen_desa.id',
                'das_data_desa.nama as nama_desa',
                'das_dokumen_desa.judul',
                'das_dokumen_desa.jenis',
                'das_dokumen_desa.tahun',
                'das_dokumen_desa.ukuran',
                'das_dokumen_desa.imported_at',
            ])
            ->when($request->input('desa') && $request->input('desa') !== 'Semua', function ($query) use ($request) {
                return $query->where('das_dokumen_desa.desa_id', $request->input('desa'));
            })
            ->when($request->input('jenis'), function ($query) use ($request) {
                return $query->where('das_dokumen_desa.jenis', $request->input('jenis'));
            })
            ->when($request->input('tahun'), function ($query) use ($request) {
                return $query->where('das_dokumen_desa.tahun', $request->input('tahun'));
            });

        return DataTables::of($query)
            ->editColumn('jenis', fn ($row) => DokumenDesa::JENIS[$row->jenis] ?? $row->jenis)
            ->editColumn('ukuran', fn ($row) => number_format($row->ukuran / 1024, 1, ',', '.') . ' KB')
            ->addColumn('aksi', function ($row) {
                $data['delete_url'] = auth()->user()->can('access.data.dokumen_desa.delete')
                    ? route('data.dokumen-desa.destroy', $row->id)
                    : null;
                $data['download_url'] = route('data.dokumen-desa.download', $row->id);

                return view('forms.aksi', $data);
            })
            ->rawColumns(['aksi'])
            ->make();
    }

    /**
     * Unduh file dokumen dari disk private; hanya lewat route berpermission ini.
     */
    public function download($id)
    {
        $dokumen = DokumenDesa::findOrFail($id);
        $path = 'dokumen_desa/' . $dokumen->desa_id . '/' . $dokumen->nama_file;

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $dokumen->nama_file_asli);
    }

    public function destroy($id)
    {
        try {
            $dokumen = DokumenDesa::findOrFail($id);

            Storage::disk('local')->delete('dokumen_desa/' . $dokumen->desa_id . '/' . $dokumen->nama_file);
            $dokumen->delete();
        } catch (\Exception $e) {
            Log::error('Dokumen Desa deletion failed', [
                'error'      => $e->getMessage(),
                'user_id'    => auth()->id(),
                'dokumen_id' => $id,
            ]);

            return redirect()->route('data.dokumen-desa.index')->with('error', 'Data gagal dihapus!');
        }

        return redirect()->route('data.dokumen-desa.index')->with('success', 'Data sukses dihapus!');
    }
}
