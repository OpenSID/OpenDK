<?php

use Tests\BrowserTestCase;

uses(BrowserTestCase::class);

beforeEach(function () {
    $this->user = \Tests\Browser\SessionState::loginAdminUser();
});

// Menu "Proses" pada baris data tidak boleh terpotong oleh tabel (issue #1849):
// setiap item, termasuk "Hapus", harus benar-benar bisa diklik.
it('menu Proses di Media Terkait menampilkan semua pilihan tanpa terpotong tabel', function () {
    \App\Models\MediaTerkait::where('nama', 'Test Media')->delete();
    \App\Models\MediaTerkait::create(['nama' => 'Test Media', 'url' => 'http://test.com', 'logo' => 'test.png', 'status' => 1]);

    $this->page = \Tests\Browser\SessionState::loginAndNavigate($this->user, '/informasi/media-terkait');
    $this->page->assertPathIs('/informasi/media-terkait');
    $this->page->waitForText('Test Media');

    $this->page->click('.btn-group .dropdown-toggle');

    // Elemen "Hapus" harus menjadi elemen teratas di titik tengahnya; jika terpotong, titik itu jatuh ke elemen lain.
    $this->page->assertScript(
        "(() => {
            const el = document.querySelector('a[title^=\"Hapus:\"]');
            if (!el) return false;
            const r = el.getBoundingClientRect();
            const hit = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
            return !!hit && el.contains(hit);
        })()",
        true
    );
})->group('browser', 'smoke-informasi', 'media-terkait-dropdown');
