<?php

use Tests\BrowserTestCase;

uses(BrowserTestCase::class);

test('should show placeholder instead of null when visi and misi are empty', function () {
    \App\Models\Profil::query()->update(['visi' => null, 'misi' => null]);
    \Illuminate\Support\Facades\Cache::forget('profil');

    visit('/profil/visi-misi')
        ->assertSee('Visi belum tersedia.')
        ->assertSee('Misi belum tersedia.')
        ->assertScript("document.querySelector('#visimisi-container').innerText.includes('null')", false);
})->group('browser', 'profil', 'visi-misi');

test('should show visi and misi text when they are filled', function () {
    \App\Models\Profil::query()->update(['visi' => 'Visi uji coba', 'misi' => 'Misi uji coba']);
    \Illuminate\Support\Facades\Cache::forget('profil');

    visit('/profil/visi-misi')
        ->assertSee('Visi uji coba')
        ->assertSee('Misi uji coba');
})->group('browser', 'profil', 'visi-misi');
