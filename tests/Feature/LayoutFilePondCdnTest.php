<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2025 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * @package    OpenDK
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

// Issue #1825: library FilePond dari unpkg harus memakai versi terkunci.
// Tanpa versi, unpkg mengarahkan ke rilis terbaru yang bisa tidak kompatibel
// (filepond@5 tidak punya dist/filepond.js), sehingga komponen unggah tidak terbentuk.
//
// Layout dibaca dari berkasnya, bukan dirender, karena merendernya membutuhkan
// banyak data global (profil, sidebar, dll) yang tidak relevan untuk tes ini.

beforeEach(function () {
    $this->layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
});

test('layout memuat FilePond dengan versi terkunci dari unpkg', function () {
    expect($this->layout)
        ->toContain('https://unpkg.com/filepond@4.32.14/dist/filepond.js')
        ->toContain('https://unpkg.com/filepond@4.32.14/dist/filepond.css');
})->group('feature', 'layout', 'issue-1825');

test('layout tidak memuat aset FilePond dari unpkg tanpa versi', function () {
    expect($this->layout)
        ->not->toMatch('#unpkg\.com/filepond(-plugin-[a-z-]+)?/#');
})->group('feature', 'layout', 'issue-1825');

test('layout memuat plugin FilePond dengan versi terkunci', function () {
    expect($this->layout)
        ->toContain('https://unpkg.com/filepond-plugin-file-validate-type@1.2.9/')
        ->toContain('https://unpkg.com/filepond-plugin-file-validate-size@2.2.8/')
        ->toContain('https://unpkg.com/filepond-plugin-image-preview@4.6.12/');
})->group('feature', 'layout', 'issue-1825');
