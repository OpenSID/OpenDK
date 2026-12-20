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

use App\Models\Komplain;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('kepuasan dapat diberikan untuk komplain berstatus SELESAI', function () {
    $komplain = Komplain::factory()->create(['status' => 'SELESAI']);

    $response = $this->post(route('sistem-komplain.kepuasan', $komplain->slug), [
        'nilai_kepuasan' => 5,
    ]);

    $response->assertSessionHas('success', 'Terima kasih atas penilaian kepuasan Anda.');
    $this->assertDatabaseHas('das_komplain', [
        'id' => $komplain->id,
        'nilai_kepuasan' => 5,
    ]);
});

test('kepuasan ditolak untuk komplain yang belum SELESAI', function () {
    $komplain = Komplain::factory()->create(['status' => 'PROSES']);

    $response = $this->post(route('sistem-komplain.kepuasan', $komplain->slug), [
        'nilai_kepuasan' => 4,
    ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseHas('das_komplain', [
        'id' => $komplain->id,
        'nilai_kepuasan' => null,
    ]);
});

test('kepuasan hanya boleh sekali dan bernilai 1 sampai 5', function () {
    $komplain = Komplain::factory()->create([
        'status' => 'SELESAI',
        'nilai_kepuasan' => 3,
    ]);

    $response = $this->post(route('sistem-komplain.kepuasan', $komplain->slug), [
        'nilai_kepuasan' => 5,
    ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseHas('das_komplain', [
        'id' => $komplain->id,
        'nilai_kepuasan' => 3,
    ]);

    $belumDinilai = Komplain::factory()->create(['status' => 'SELESAI']);

    $this->post(route('sistem-komplain.kepuasan', $belumDinilai->slug), [
        'nilai_kepuasan' => 9,
    ])->assertSessionHasErrors('nilai_kepuasan');
});
