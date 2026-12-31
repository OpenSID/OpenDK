<?php

use App\Models\Themes;

test('scan_themes tidak menghapus nilai options yang sudah tersimpan', function () {
    scan_themes();

    $tema = Themes::where('vendor', 'opendk')->where('name', 'default')->firstOrFail();
    $nilai = ['warna_utama' => '#ff0000'];
    $tema->options = $nilai;
    $tema->save();

    scan_themes();

    expect($tema->fresh()->options)->toBe($nilai);
});
