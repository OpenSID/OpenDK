<?php

/*
|--------------------------------------------------------------------------
| bersihkan_xss(): iframe hanya untuk embed dari host terpercaya
|--------------------------------------------------------------------------
|
| Issue #1866. Editor admin (TinyMCE, plugin media) menyisipkan iframe untuk
| embed YouTube dan Vimeo, sehingga iframe tidak boleh dibuang seluruhnya.
| Iframe dari host lain tetap harus dibuang.
|
*/

it('keeps iframe embeds from trusted video hosts', function () {
    $hasil = bersihkan_xss('<p>Video</p><iframe src="https://www.youtube.com/embed/abc123" width="560" height="315"></iframe>');

    expect($hasil)->toContain('<iframe')
        ->and($hasil)->toContain('https://www.youtube.com/embed/abc123')
        ->and($hasil)->toContain('<p>Video</p>');
});

it('removes iframes from other hosts', function () {
    $hasil = bersihkan_xss('<p>Teks aman</p><iframe src="https://contoh.test/halaman"></iframe>');

    expect($hasil)->not->toContain('<iframe')
        ->and($hasil)->not->toContain('contoh.test')
        ->and($hasil)->toContain('<p>Teks aman</p>');
});

it('removes lookalike hosts and non https iframes', function () {
    $mirip = bersihkan_xss('<iframe src="https://www.youtube.com.contoh.test/embed/x"></iframe>');
    $http = bersihkan_xss('<iframe src="http://www.youtube.com/embed/x"></iframe>');

    expect($mirip)->not->toContain('<iframe')
        ->and($http)->not->toContain('<iframe');
});

it('still strips scripts and event handlers around an allowed embed', function () {
    $hasil = bersihkan_xss('<script>alert(1)</script><iframe src="https://www.youtube.com/embed/abc123" onload="alert(2)"></iframe>');

    expect($hasil)->not->toContain('<script')
        ->and($hasil)->not->toContain('onload')
        ->and($hasil)->toContain('https://www.youtube.com/embed/abc123');
});
