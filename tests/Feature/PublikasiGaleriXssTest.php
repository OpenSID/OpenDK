<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

/*
|--------------------------------------------------------------------------
| Galeri publik: slug dari URL tidak boleh masuk ke JavaScript mentah
|--------------------------------------------------------------------------
|
| Issue #1861. Nilai slug berasal dari path URL dan dicetak ke dalam string
| JavaScript. Tanpa encoding, tanda kutip di slug menutup string dan
| menjalankan skrip di origin situs.
|
*/

uses(DatabaseTransactions::class);

it('does not print the raw slug from the galeri detail url into javascript', function () {
    $payload = "x';alert(1);y";

    $response = $this->get('/publikasi/galeri/detail/'.rawurlencode($payload));

    $response->assertStatus(200);
    $response->assertDontSee($payload, false);
});
