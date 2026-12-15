<?php

use App\Models\KategoriKomplain;
use App\Models\Komplain;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/*
|--------------------------------------------------------------------------
| Daftar komplain publik: isi laporan tidak boleh dicetak sebagai HTML
|--------------------------------------------------------------------------
|
| Issue #1864. Laporan dikirim oleh publik dan disetujui admin, lalu
| ditampilkan di daftar publik. Isinya harus diperlakukan sebagai teks.
|
*/

uses(DatabaseTransactions::class);

it('escapes the laporan text shown in the public complaint list', function () {
    $payload = 'Jalan rusak <img src=x onerror=alert(1)>';

    // Daftar publik menampilkan semua komplain yang lolos filter status. Data
    // lama di database tes dapat memuat baris tanpa kategori, jadi dikosongkan
    // di dalam transaksi yang di-rollback.
    Komplain::query()->delete();

    $kategori = KategoriKomplain::factory()->create();

    Komplain::factory()->create([
        'kategori' => $kategori->id,
        'status' => 'Selesai',
        'laporan' => $payload,
    ]);

    $response = $this->get(route('sistem-komplain.index'));

    $response->assertStatus(200);
    $response->assertDontSee('<img src=x onerror=alert(1)>', false);
    $response->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
});
