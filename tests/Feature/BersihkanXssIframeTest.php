<?php

/*
|--------------------------------------------------------------------------
| bersihkan_xss() harus membuang iframe
|--------------------------------------------------------------------------
|
| Issue #1866. Helper memanggil removeEvilHtmlTags(['iframe']), padahal
| metode itu mengeluarkan tag dari daftar tag berbahaya. Iframe akhirnya
| lolos dari sanitasi.
|
*/

it('removes iframe tags while keeping safe html', function () {
    $hasil = bersihkan_xss('<p>Teks aman</p><iframe src="https://contoh.test"></iframe>');

    expect($hasil)->not->toContain('<iframe')
        ->and($hasil)->toContain('<p>Teks aman</p>');
});
