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

namespace App\Http\Controllers\Surat;

use App\Http\Controllers\Controller;
use App\Models\RegistrasiSurat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\DataTables;

class RegistrasiSuratController extends Controller
{
    public function index()
    {
        $page_title       = 'Registrasi Surat';
        $page_description = 'Permintaan Nomor Registrasi Surat dari Desa';

        return view('surat.registrasi.index', [
            'page_title'       => $page_title,
            'page_description' => $page_description,
            'status'           => RegistrasiSurat::STATUS,
            'tahun'            => RegistrasiSurat::whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun'),
        ]);
    }

    public function getData(Request $request)
    {
        $query = DB::table('das_registrasi_surat')
            ->leftJoin('das_data_desa', 'das_registrasi_surat.desa_id', '=', 'das_data_desa.desa_id')
            ->select([
                'das_registrasi_surat.id',
                'das_data_desa.nama as nama_desa',
                'das_registrasi_surat.judul',
                'das_registrasi_surat.jenis_surat',
                'das_registrasi_surat.tanggal_surat',
                'das_registrasi_surat.status',
                'das_registrasi_surat.nomor_registrasi',
                'das_registrasi_surat.created_at',
            ])
            ->when($request->input('desa') && $request->input('desa') !== 'Semua', function ($query) use ($request) {
                return $query->where('das_registrasi_surat.desa_id', $request->input('desa'));
            })
            ->when($request->input('status'), function ($query) use ($request) {
                return $query->where('das_registrasi_surat.status', $request->input('status'));
            })
            ->when($request->input('tahun'), function ($query) use ($request) {
                return $query->where('das_registrasi_surat.tahun', $request->input('tahun'));
            });

        return DataTables::of($query)
            ->editColumn('tanggal_surat', fn ($row) => format_date($row->tanggal_surat))
            ->editColumn('status', function ($row) {
                $label = RegistrasiSurat::STATUS[$row->status] ?? $row->status;
                $warna = match ($row->status) {
                    RegistrasiSurat::STATUS_DISETUJUI => 'success',
                    RegistrasiSurat::STATUS_DITOLAK   => 'danger',
                    default                           => 'warning',
                };

                return "<span class='label label-{$warna}'>{$label}</span>";
            })
            ->editColumn('created_at', fn ($row) => format_date($row->created_at))
            ->addColumn('aksi', function ($row) {
                $data['detail_url'] = route('surat.registrasi.show', $row->id);

                return view('forms.aksi', $data);
            })
            ->rawColumns(['aksi', 'status'])
            ->make();
    }

    public function show($id)
    {
        $registrasi = RegistrasiSurat::with('desa')->findOrFail($id);

        return view('surat.registrasi.show', [
            'page_title'       => 'Registrasi Surat',
            'page_description' => 'Detail Permintaan Nomor Registrasi',
            'registrasi'       => $registrasi,
        ]);
    }

    /**
     * Unduh draft surat dari disk private; hanya lewat route berpermission ini.
     */
    public function berkas($id)
    {
        $registrasi = RegistrasiSurat::findOrFail($id);

        abort_unless($registrasi->nama_file, 404);

        $path = 'registrasi_surat/' . $registrasi->desa_id . '/' . $registrasi->nama_file;

        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $registrasi->nama_file_asli);
    }

    public function setujui($id)
    {
        $registrasi = RegistrasiSurat::findOrFail($id);

        try {
            $nomor = $registrasi->setujuiOleh(auth()->id());
        } catch (\DomainException $e) {
            return redirect()->route('surat.registrasi.show', $registrasi->id)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('surat.registrasi.show', $registrasi->id)
            ->with('success', "Permintaan disetujui dengan nomor registrasi {$nomor}");
    }

    public function tolak(Request $request, $id)
    {
        $registrasi = RegistrasiSurat::findOrFail($id);

        $request->validate([
            'alasan_tolak' => 'required|string|max:1000',
        ], [
            'alasan_tolak.required' => 'Alasan penolakan wajib diisi',
        ]);

        try {
            $registrasi->tolakOleh(auth()->id(), $request->input('alasan_tolak'));
        } catch (\DomainException $e) {
            return redirect()->route('surat.registrasi.show', $registrasi->id)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('surat.registrasi.show', $registrasi->id)
            ->with('success', 'Permintaan nomor registrasi ditolak');
    }
}
