<?php

use App\Models\Artikel;
use App\Models\Event;
use Illuminate\Foundation\Testing\DatabaseTransactions;

/*
|--------------------------------------------------------------------------
| Konten admin: HTML dibersihkan sebelum dicetak
|--------------------------------------------------------------------------
|
| Issue #1865. Artikel dan event memuat HTML dari editor admin dan harus
| tetap tampil dengan format aman, tetapi skrip tidak boleh lolos.
|
*/

uses(DatabaseTransactions::class);

const KONTEN_BERBAHAYA = '<p>Teks aman <strong>tebal</strong></p><script>alert(1)</script>';

it('sanitizes article html but keeps safe formatting', function () {
    Artikel::factory()->create([
        'slug' => 'artikel-uji-sanitasi',
        'isi' => KONTEN_BERBAHAYA,
    ]);

    $response = $this->get(route('berita.detail', 'artikel-uji-sanitasi'));

    $response->assertStatus(200);
    $response->assertDontSee('<script>alert(1)</script>', false);
    $response->assertSee('<strong>tebal</strong>', false);
});

it('sanitizes event html but keeps safe formatting', function () {
    Event::factory()->create([
        'slug' => 'event-uji-sanitasi',
        'description' => KONTEN_BERBAHAYA,
    ]);

    $response = $this->get(route('event.detail', 'event-uji-sanitasi'));

    $response->assertStatus(200);
    $response->assertDontSee('<script>alert(1)</script>', false);
    $response->assertSee('<strong>tebal</strong>', false);
});
