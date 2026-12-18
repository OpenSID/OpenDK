<?php

/*
 * Issue #1880: beranda tema default memuat CSS/JS website dari build-web, tanpa
 * error JavaScript. Module Vite dijalankan setelah parsing; tes ini memastikan
 * skrip inline dan fungsi global tidak rusak karenanya.
 */

use Tests\BrowserTestCase;

uses(BrowserTestCase::class);

test('beranda memuat CSS website dari build-web', function () {
    visit('/')
        ->assertScript("!!document.querySelector('link[href*=\"/build-web/assets/custom-\"]')", true);
})->group('browser', 'homepage', 'issue-1880');

test('beranda memuat JS website dari build-web', function () {
    visit('/')
        ->assertScript("!!document.querySelector('script[src*=\"/build-web/assets/custom-\"]')", true);
})->group('browser', 'homepage', 'issue-1880');

test('beranda tidak menampilkan error JavaScript setelah aset Vite dimuat', function () {
    visit('/')
        ->assertNoJavaScriptErrors();
})->group('browser', 'homepage', 'issue-1880');
