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

namespace App\Http\Controllers\Data;

use App\Support\OutboundHttp;
use App\Exports\ExportDataDesa;
use App\Http\Controllers\Controller;
use App\Http\Requests\DesaRequest;
use App\Models\DataDesa;
use App\Services\ApiCacheInvalidator;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\DataTables;

class DataDesaController extends Controller
{
    protected $client;

    public function __construct()
    {
        parent::__construct();
        $this->client = new Client(OutboundHttp::guzzleOptions());
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $page_title = config('setting.sebutan_desa');
        $page_description = 'Daftar ' . config('setting.sebutan_desa');
        $view = $this->isDatabaseGabungan() ? 'data.data_desa.gabungan.index' : 'data.data_desa.index';
        return view($view, compact('page_title', 'page_description'));
    }

    public function getDataDesa()
    {
        return DataTables::of(DataDesa::get())
            ->addColumn('aksi', function ($row) {
                if ($this->profil->kecamatan_id) {
                    $data['edit_url'] = auth()->user()->can('access.data.data_desa.edit') ? route('data.data-desa.edit', $row->id) : null;
                }
                $data['peta'] = route('data.data-desa.peta', $row->id);
                $data['delete_url'] = auth()->user()->can('access.data.data_desa.delete') ? route('data.data-desa.destroy', $row->id) : null;

                return view('forms.aksi', $data);
            })
            ->editColumn('website', function ($row) {
                return '<a href="' . htmlentities($row->website) . '" target="_blank">' . htmlentities($row->website) . '</a>';
            })
            ->rawColumns(['website', 'aksi'])->make();
    }

    public function getDataDesaAjax(Request $request)
    {
        if ($request->ajax()) {
            return response()->json(['data' => DataDesa::get()]);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        if (!$this->profil->kecamatan_id) {
            return redirect()->route('data.data-desa.index');
        }

        $page_title = config('setting.sebutan_desa');
        ;
        $page_description = 'Tambah Desa';
        $profil = $this->profil;
        $status_pantau = checkWebsiteAccessibility(config('app.server_pantau')) ? 1 : 0;

        return view('data.data_desa.create', compact('page_title', 'page_description', 'profil', 'status_pantau'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(DesaRequest $request)
    {
        try {
            $desa = new DataDesa();
            $desa->fill($request->all());
            $desa->profil_id = $this->profil->id;
            $desa->save();
        } catch (\Exception $e) {
            Log::error('Data Desa creation failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'input' => $request->all(),
            ]);

            return back()->withInput()->with('error', 'Data Desa gagal disimpan!');
        }

        return redirect()->route('data.data-desa.index')->with('success', 'Data Desa berhasil disimpan!');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        if (!$this->profil->kecamatan_id) {
            return redirect()->route('data.data-desa.index');
        }

        $desa = DataDesa::findOrFail($id);
        $page_title = config('setting.sebutan_desa');
        ;
        $page_description = 'Ubah Desa : ' . $desa->nama;
        $profil = $this->profil;
        $status_pantau = checkWebsiteAccessibility(config('app.server_pantau')) ? 1 : 0;

        return view('data.data_desa.edit', compact('page_title', 'page_description', 'desa', 'profil', 'status_pantau'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function update(DesaRequest $request, $id)
    {
        try {
            $desa = DataDesa::findOrFail($id);
            $desa->fill($request->all());
            $desa->profil_id = $this->profil->id;
            $desa->save();
        } catch (\Exception $e) {
            Log::error('Data Desa update failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'desa_id' => $id,
            ]);

            return back()->withInput()->with('error', 'Data Desa gagal disimpan!');
        }

        return redirect()->route('data.data-desa.index')->with('success', 'Data Desa berhasil disimpan!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        // periksa sebelum menghapus apakah data desa sudah dipakai di modul lain atau belum
        $cek = DataDesa::where('id', $id)
            ->where(function ($query) {
                $query->whereHas('imunisasi')
                    ->orWhereHas('akiakb')
                    ->orWhereHas('anggarandesa')
                    ->orWhereHas('epidemipenyakit')
                    ->orWhereHas('fasilitasPAUD')
                    ->orWhereHas('laporanapbdes')
                    ->orWhereHas('laporanpenduduk')
                    ->orWhereHas('putussekolah')
                    ->orWhereHas('tingkatpendidikan')
                    ->orWhereHas('toiletsanitasi')
                    ->orWhereHas('keluarga');
            })
            ->count();
        if ($cek > 0) {
            return redirect()->route('data.data-desa.index')->with('error', 'Data Desa gagal dihapus!. Data Desa sedang dipakai dimodul lainnya. silakan hapus terlebih dahulu');
        }

        try {
            DataDesa::findOrFail($id)->delete();
        } catch (\Exception $e) {
            Log::error('Data Desa deletion failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'desa_id' => $id,
            ]);

            return redirect()->route('data.data-desa.index')->with('error', 'Data Desa gagal dihapus!');
        }

        return redirect()->route('data.data-desa.index')->with('success', 'Data Desa sukses dihapus!');
    }

    public function getDesaKecamatan()
    {
        if (app()->environment('testing') && config('app.host_pantau') === 'mock') {
            $daftar_desa = [
                'results' => [
                    [
                        'kode_desa' => '32.01.01.2005',
                        'nama_desa' => 'Desa Sync Test 1',
                    ],
                    [
                        'kode_desa' => '32.01.01.2006',
                        'nama_desa' => 'Desa Sync Test 2',
                    ],
                ]
            ];
        } else {
            $host = config('app.host_pantau');
            $token = config('app.token_pantau');

            try {
                $response = $this->client->get("{$host}wilayah/list_wilayah", [
                    'query' => [
                        'token' => $token,
                        'kode' => $this->profil->kecamatan_id,
                    ],
                    'verify' => false,
                ]);

                if ($response->getStatusCode() === 200) {
                    $daftar_desa = json_decode($response->getBody(), true);
                } else {
                    return redirect()->route('data.data-desa.index')->with('error', 'Data Desa gagal ditambahkan.');
                }
            } catch (\Exception $e) {
                Log::error('Data Desa sync from kecamatan failed', [
                    'error' => $e->getMessage(),
                    'user_id' => auth()->id(),
                ]);

                return redirect()->route('data.data-desa.index')->with('error', 'Data Desa gagal ditambahkan.');
            }
        }

        try {
            if (isset($daftar_desa['results'])) {
                foreach ($daftar_desa['results'] as $value) {
                    $insert = [
                        'profil_id' => $this->profil->id,
                        'desa_id' => $value['kode_desa'],
                        'nama' => $value['nama_desa'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    DataDesa::query()->updateOrInsert([
                        'desa_id' => $value['kode_desa'],
                    ], $insert);
                }

                // updateOrInsert tidak memicu event model, jadi cache API desa dibersihkan di sini.
                app(ApiCacheInvalidator::class)->bersihkan(DataDesa::class);
            }
        } catch (\Exception $e) {
            Log::error('Data Desa sync from kecamatan failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('data.data-desa.index')->with('error', 'Data Desa gagal ditambahkan.');
        }

        return redirect()->route('data.data-desa.index')->with('success', 'Data Desa berhasil ditambahkan');
    }

    public function peta($id)
    {
        if ($this->isDatabaseGabungan()) {
            return view('data.data_desa.gabungan.peta', compact('id'));
        }
        $desa = DataDesa::findOrFail($id);
        $page_title = config('setting.sebutan_desa');
        ;
        $page_description = 'Peta Desa : ' . $desa->nama;

        return view('data.data_desa.peta', compact('page_title', 'page_description', 'desa'));
    }

    public function getAjaxPetaDesa(Request $request)
    {
        if (request()->ajax()) {
            $data = DataDesa::all();

            return response()->json([
                'status' => 'success',
                'message' => 'Proses sinkronisasi identitas desa sudah selesai',
                'data' => $data,
            ]);
        }
    }

    /**
     * Export data desa ke Excel
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportExcel(Request $request)
    {
        $params = $request->all();
        $fileName = 'data-desa-' . date('Y-m-d-H-i-s') . '.xlsx';

        try {
            if ($this->isDatabaseGabungan()) {
                return Excel::download(new ExportDataDesa(true, $params), $fileName);
            } else {
                return Excel::download(new ExportDataDesa(false, $params), $fileName);
            }
        } catch (\Exception $e) {
            Log::error('Data Desa export failed', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return back()->with('error', 'Ekspor data gagal. ' . $e->getMessage());
        }
    }
}
