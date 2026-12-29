<?php

/*
 * Regresi untuk issue #1822: tabel DataTables di halaman publik harus memakai
 * berkas bahasa Indonesia yang benar-benar ada. URL yang tidak ada (404) membuat
 * tabel kembali ke teks bawaan bahasa Inggris.
 */

use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

dataset('halaman_publik_datatables', [
    'faq' => ['/faq'],
    'unduhan prosedur' => ['/unduhan/prosedur'],
    'unduhan regulasi' => ['/unduhan/regulasi'],
]);

it('tidak memuat URL bahasa DataTables yang tidak ada', function (string $uri) {
    $html = $this->get($uri)->assertOk()->getContent();

    expect($html)->not->toContain('plugins/datatables/id.json');
})->with('halaman_publik_datatables');

it('berkas bahasa DataTables yang dirujuk halaman publik tersedia di folder public', function (string $uri) {
    $html = $this->get($uri)->assertOk()->getContent();

    preg_match_all('/url:\s*["\']([^"\']*datatables[^"\']*\.json)["\']/i', $html, $matches);
    expect($matches[1])->not->toBeEmpty();

    $berkasHilang = collect($matches[1])
        ->reject(fn (string $url) => is_file(public_path(ltrim((string) parse_url($url, PHP_URL_PATH), '/'))))
        ->values()
        ->all();

    expect($berkasHilang)->toBe([]);
})->with('halaman_publik_datatables');
