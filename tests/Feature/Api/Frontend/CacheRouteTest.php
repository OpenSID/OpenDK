<?php

/*
|--------------------------------------------------------------------------
| Cache Frontend API
|--------------------------------------------------------------------------
|
| Menghapus cache adalah aksi tulis. Endpoint hapus cache tidak boleh
| tersedia untuk publik tanpa login; invalidasi cache ditangani
| observer/listener dan tombol admin di Pengaturan Tema.
|
*/

it('menolak hapus cache artikel tanpa login', function () {
    $this->deleteJson('/api/frontend/v1/artikel/cache')
        ->assertStatus(404);
});

it('menolak hapus cache artikel dengan prefix tanpa login', function () {
    $this->deleteJson('/api/frontend/v1/artikel/cache/artikel')
        ->assertStatus(404);
});
