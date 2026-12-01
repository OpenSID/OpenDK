<?php

use App\Http\Controllers\Setting\TipeRegulasiController;

test('modal tambah jenis penyakit menggunakan judul yang sesuai', function () {
    $html = view('setting.jenis_penyakit.modal-form')->render();

    expect($html)
        ->toContain('Tambah Jenis Penyakit')
        ->not->toContain('Tambah Kategori Komplain');
});

test('halaman tipe regulasi menampilkan subjudul dengan ejaan yang benar', function () {
    $view = (new TipeRegulasiController)->index();

    expect($view->getData()['page_description'])
        ->toBe('Daftar Tipe Regulasi');
});

test('tabel tipe regulasi memakai judul kolom Nama Tipe', function () {
    $source = file_get_contents(resource_path('views/setting/tipe_regulasi/index.blade.php'));

    expect($source)
        ->toContain('<th>Nama Tipe</th>')
        ->not->toContain('<th>Nama Kategori</th>');
});

test('judul modal tipe regulasi tetap memakai kata Tipe', function () {
    $html = view('setting.tipe_regulasi.modal-form')->render();

    expect($html)->toContain('Tambah Tipe Regulasi');
});
