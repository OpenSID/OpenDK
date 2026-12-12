<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang menggunakan
 * source code ini dengan ketentuan yang tertera di bawah.
 *
 * Source code ini bebas untuk digunakan, dan disebarluaskan ulang
 * dengan ketentuan menyertakan keterangan hak cipta berikut dan
 * mematuhi ketentuan lisensi GPL V3.
 *
 * Rilis source code ini tanpa jaminan apapun, termasuk jaminan
 * dapat diperdagangkan dan sesuai untuk tujuan tertentu. Lihat
 * ketentuan lisensi GPL V3 untuk lebih jelasnya.
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * @package    OpenDK
 * @author     Tim Pengembang OpenDesa
 * @copyright  Hak Cipta 2017 - 2026 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CompleteProfile;
use App\Http\Middleware\GlobalShareMiddleware;
use App\Models\Potensi;
use App\Models\TipePotensi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->withViewErrors([]);
    $this->withoutMiddleware([
        Authenticate::class,
        RoleMiddleware::class,
        PermissionMiddleware::class,
        CompleteProfile::class,
        GlobalShareMiddleware::class,
    ]);

    $this->tipePotensi = TipePotensi::firstOrCreate(
        ['slug' => 'uji-potensi-1834'],
        ['nama_kategori' => 'Uji Potensi 1834']
    );
});

test('destroy potensi dengan berkas hilang tetap berhasil dan kembali ke daftar potensi', function () {
    $potensi = Potensi::create([
        'kategori_id' => $this->tipePotensi->id,
        'nama_potensi' => 'Potensi berkas hilang 1834',
        'deskripsi' => 'Regresi issue 1834',
        'lokasi' => 'Kecamatan Contoh',
        'file_gambar' => 'storage/potensi_kecamatan/tidak-ada-1834.jpg',
    ]);

    $response = $this->delete(route('informasi.potensi.destroy', $potensi->id));

    $response->assertRedirect(route('informasi.potensi.index'));
    $response->assertSessionHas('success', 'Potensi berhasil dihapus!');
    $response->assertSessionMissing('error');
    $this->assertDatabaseMissing('das_potensi', ['id' => $potensi->id]);
});

test('destroy potensi menghapus berkas gambar yang ada', function () {
    $namaBerkas = 'uji-potensi-1834-'.uniqid().'.jpg';
    $pathBerkas = public_path('storage/potensi_kecamatan/'.$namaBerkas);
    @mkdir(dirname($pathBerkas), 0777, true);
    file_put_contents($pathBerkas, 'uji');

    try {
        $potensi = Potensi::create([
            'kategori_id' => $this->tipePotensi->id,
            'nama_potensi' => 'Potensi berkas ada 1834',
            'deskripsi' => 'Regresi issue 1834',
            'lokasi' => 'Kecamatan Contoh',
            'file_gambar' => 'storage/potensi_kecamatan/'.$namaBerkas,
        ]);

        $response = $this->delete(route('informasi.potensi.destroy', $potensi->id));

        $response->assertRedirect(route('informasi.potensi.index'));
        $response->assertSessionHas('success', 'Potensi berhasil dihapus!');
        $this->assertDatabaseMissing('das_potensi', ['id' => $potensi->id]);
        $this->assertFileDoesNotExist($pathBerkas);
    } finally {
        if (is_file($pathBerkas)) {
            unlink($pathBerkas);
        }
    }
});
