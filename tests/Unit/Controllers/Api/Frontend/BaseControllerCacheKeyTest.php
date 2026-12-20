<?php

use App\Http\Controllers\Api\Frontend\BaseController;

/*
|--------------------------------------------------------------------------
| Normalisasi kunci cache API
|--------------------------------------------------------------------------
|
| Parameter yang setara (urutan berbeda) harus menghasilkan kunci cache
| yang sama. Nilai parameter sengaja tidak di-trim atau dibuang di sini,
| karena query builder bisa memperlakukannya berbeda dari nilai kosong.
|
*/

function cacheKeyProbe(): object
{
    return new class extends BaseController
    {
        protected $prefix = 'artikel:api';

        public function key(string $method, array $params): string
        {
            return $this->getCacheKey($method, $params);
        }
    };
}

it('menghasilkan kunci yang sama untuk parameter dengan urutan berbeda', function () {
    $probe = cacheKeyProbe();

    $a = $probe->key('index', ['page' => 1, 'per_page' => 15, 'sort' => 'judul']);
    $b = $probe->key('index', ['sort' => 'judul', 'per_page' => 15, 'page' => 1]);

    expect($a)->toBe($b);
});

it('tetap membedakan kunci untuk nilai parameter yang berbeda', function () {
    $probe = cacheKeyProbe();

    expect($probe->key('index', ['search' => 'desa']))
        ->not->toBe($probe->key('index', ['search' => 'kota']));
});

it('mempertahankan format kunci lama tanpa parameter', function () {
    $probe = cacheKeyProbe();

    expect($probe->key('index', []))->toBe('artikel:api:index');
});
