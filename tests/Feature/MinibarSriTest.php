<?php

/*
|--------------------------------------------------------------------------
| Minibar: versi dipin dan SRI pada aset CDN
|--------------------------------------------------------------------------
|
| Issue #1868. minibarjs dimuat dari unpkg dengan versi @latest dan tanpa
| integrity, sehingga perubahan paket atau CDN langsung berjalan di situs.
|
*/

it('loads minibar from a pinned version with subresource integrity', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertDontSee('minibarjs@latest', false);
    $response->assertSee('minibarjs@0.5.1/dist/minibar.min.js"', false);
    $response->assertSee('integrity="sha384-E+ZSe81s4wwnGQB+frLw2xQlDmiX/kx9GWGHMVtuWN/DUf4znj1kct9E2kw4PEw+"', false);
    $response->assertSee('integrity="sha384-nikmIvtmeizD+MqoJnW9bOoDihnirNwvPAlvtx2LB/JpzAECU0dyA4PfmEkaJFqu"', false);
});
