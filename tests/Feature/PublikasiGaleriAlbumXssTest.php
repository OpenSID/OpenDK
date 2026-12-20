<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

/*
|--------------------------------------------------------------------------
| Galeri album publik: slug dari URL tidak boleh masuk ke JavaScript mentah
|--------------------------------------------------------------------------
|
| Issue #1862. Rute galeri/{slug} mencetak slug mentah ke string JavaScript.
|
*/

uses(DatabaseTransactions::class);

it('does not print the raw slug from the galeri album url into javascript', function () {
    $payload = "x';alert(1);y";

    $response = $this->get('/publikasi/galeri/'.rawurlencode($payload));

    $response->assertStatus(200);
    $response->assertDontSee($payload, false);
});
