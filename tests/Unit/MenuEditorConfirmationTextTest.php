<?php

$menuEditorScript = dirname(__DIR__, 2) . '/public/bower_components/menu-editor/jquery-menu-editor.js';

test('teks konfirmasi aktifkan menu memakai kalimat yang benar', function () use ($menuEditorScript) {
    $script = file_get_contents($menuEditorScript);

    expect($script)
        ->toContain('textConfirmShow: "Item ini akan diaktifkan, apakah Anda yakin?"')
        ->not->toContain('Item ini akan aktifkan, apakah anda yakin ?');
});

test('konfirmasi menu memakai SweetAlert, bukan dialog bawaan browser', function () use ($menuEditorScript) {
    $script = file_get_contents($menuEditorScript);

    expect($script)
        ->toContain('Swal.fire(')
        ->not->toMatch('/[^.\w]confirm\(/');
});

test('teks konfirmasi nonaktifkan menu memakai kalimat yang benar', function () use ($menuEditorScript) {
    $script = file_get_contents($menuEditorScript);

    expect($script)
        ->toContain('textConfirmUnshow: "Item ini akan dinonaktifkan, apakah Anda yakin?"')
        ->not->toContain('Item ini akan nonaktifkan, apakah anda yakin ?');
});
