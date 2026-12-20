<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;

/*
|--------------------------------------------------------------------------
| Halaman potensi publik: id dari URL tidak boleh masuk ke JavaScript mentah
|--------------------------------------------------------------------------
|
| Issue #1863. Rute potensi/{kategori}/{id} mencetak id mentah ke string
| JavaScript pada potensi/show.blade.php.
|
*/

uses(DatabaseTransactions::class);

it('does not print the raw id from the potensi url into javascript', function () {
    $payload = "x';alert(1);y";

    $response = $this->get('/potensi/kategori-uji/'.rawurlencode($payload));

    $response->assertStatus(200);
    $response->assertDontSee($payload, false);
});
