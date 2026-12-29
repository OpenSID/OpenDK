<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('API_CACHE_ENABLED', true),
        'duration' => env('API_CACHE_DURATION', 3600), // dalam detik (1 jam)
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limit Settings
    |--------------------------------------------------------------------------
    */
    'rate_limit' => [
        'per_minute' => env('API_RATE_LIMIT_PER_MINUTE', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Display Data Settings
    |--------------------------------------------------------------------------
    */
    'display' => [
        'allowed_fields' => [
            'nama', 'email', 'status', // contoh
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Artikel API Settings
    |--------------------------------------------------------------------------
    */
    'artikel' => [
        'default_per_page' => env('ARTIKEL_API_DEFAULT_PER_PAGE', 15),
        'max_per_page' => env('ARTIKEL_API_MAX_PER_PAGE', 100),
        'cache_prefix' => env('ARTIKEL_API_CACHE_PREFIX', 'artikel:api'),
        'allowed_sort_fields' => [
            'created_at', 'updated_at', 'judul', 'id'
        ],
        'allowed_filters' => [
            'kategori', 'search', 'status'
        ],
        'default_sort' => 'created_at',
        'default_order' => 'desc',
    ],

    /*
    |--------------------------------------------------------------------------
    | Profil API Settings
    |--------------------------------------------------------------------------
    */
    'profil' => [
        'default_per_page' => env('PROFIL_API_DEFAULT_PER_PAGE', 15),
        'max_per_page' => env('PROFIL_API_MAX_PER_PAGE', 100),
        'cache_prefix' => env('PROFIL_API_CACHE_PREFIX', 'profil:api'),
        'allowed_sort_fields' => [
            'nama_kecamatan', 'nama_kabupaten', 'nama_provinsi', 'created_at', 'updated_at', 'id'
        ],
        'allowed_filters' => [
            'nama_kecamatan', 'nama_kabupaten', 'nama_provinsi', 'kecamatan_id', 'kabupaten_id', 'provinsi_id', 'search'
        ],
        'default_sort' => 'nama_kecamatan',
        'default_order' => 'asc',
    ],

    /*
    |--------------------------------------------------------------------------
    | Form Dokumen API Settings
    |--------------------------------------------------------------------------
    */
    'form_dokumen' => [
        'cache_prefix' => env('FORM_DOKUMEN_API_CACHE_PREFIX', 'form_dokumen:api'),
    ],

    'desa' => [
        'default_per_page' => env('DESA_API_DEFAULT_PER_PAGE', 15),
        'max_per_page' => env('DESA_API_MAX_PER_PAGE', 100),
        'cache_prefix' => env('DESA_API_CACHE_PREFIX', 'desa:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Galeri API Settings
    |--------------------------------------------------------------------------
    */
    'galeri' => [
        'default_per_page' => env('GALERI_API_DEFAULT_PER_PAGE', 15),
        'max_per_page' => env('GALERI_API_MAX_PER_PAGE', 100),
        'cache_prefix' => env('GALERI_API_CACHE_PREFIX', 'galeri:api'),
        'allowed_sort_fields' => [
            'judul', 'created_at', 'updated_at', 'id'
        ],
        'allowed_filters' => [
            'status', 'album_id', 'judul'
        ],
        'default_sort' => 'created_at',
        'default_order' => 'desc',
    ],

    /*
    |--------------------------------------------------------------------------
    | Album API Settings
    |--------------------------------------------------------------------------
    */
    'album' => [
        'cache_prefix' => env('ALBUM_API_CACHE_PREFIX', 'album:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Potensi API Settings
    |--------------------------------------------------------------------------
    */
    'potensi' => [
        'cache_prefix' => env('POTENSI_API_CACHE_PREFIX', 'potensi:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Regulasi API Settings
    |--------------------------------------------------------------------------
    */
    'regulasi' => [
        'cache_prefix' => env('REGULASI_API_CACHE_PREFIX', 'regulasi:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Komplain API Settings
    |--------------------------------------------------------------------------
    */
    'komplain' => [
        'cache_prefix' => env('KOMPLAIN_API_CACHE_PREFIX', 'komplain:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Website API Settings
    |--------------------------------------------------------------------------
    */
    'website' => [
        'cache_prefix' => env('WEBSITE_API_CACHE_PREFIX', 'website:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | FAQ, Kategori, dan Statistik Penduduk API Settings
    |--------------------------------------------------------------------------
    */
    'faq' => [
        'cache_prefix' => env('FAQ_API_CACHE_PREFIX', 'faq:api'),
    ],

    'kategori' => [
        'cache_prefix' => env('KATEGORI_API_CACHE_PREFIX', 'kategori:api'),
    ],

    'statistikPenduduk' => [
        'cache_prefix' => env('STATISTIK_PENDUDUK_API_CACHE_PREFIX', 'statistikPenduduk:api'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Invalidasi Cache API
    |--------------------------------------------------------------------------
    |
    | Model => prefix cache API (dan kunci cache lain) yang harus dibersihkan
    | saat data model berubah. Dipakai ApiCacheObserver (event Eloquent) dan
    | ApiCacheInvalidator (jalur tulis massal seperti sinkronisasi/impor).
    | Model yang sudah punya listener/observer sendiri (artikel, album, galeri,
    | potensi, prosedur, regulasi, form dokumen, profil, website) tidak dicantumkan.
    |
    */
    'invalidasi' => [
        App\Models\Faq::class => [
            'prefix' => ['faq'],
        ],
        // Respons artikel memuat data kategori.
        App\Models\ArtikelKategori::class => [
            'prefix' => ['kategori', 'artikel'],
        ],
        // Profil memuat daftar desa; statistik penduduk dihitung per desa.
        App\Models\DataDesa::class => [
            'prefix' => ['desa', 'statistikPenduduk', 'profil'],
        ],
        // Tahun awal statistik (yearList:lokal) dihitung dari data penduduk.
        App\Models\Penduduk::class => [
            'prefix' => ['statistikPenduduk'],
            'kunci' => ['yearList:lokal'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme and Endpoint Settings
    |--------------------------------------------------------------------------
    */
    'theme' => [
        'active_custom' => env('API_ACTIVE_CUSTOM_THEME', 'modern'),
        'use_custom_endpoint' => env('API_USE_CUSTOM_ENDPOINT_THEME', true),
    ],

];
