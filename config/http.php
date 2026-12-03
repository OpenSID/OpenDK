<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Outbound HTTP Timeouts
    |--------------------------------------------------------------------------
    |
    | Batas waktu terpusat untuk setiap pemanggilan HTTP keluar (API pihak
    | ketiga, Telegram, server pantau, dll). Digunakan oleh App\Support\OutboundHttp.
    |
    */

    'timeout' => (int) env('HTTP_TIMEOUT', 10),

    'connect_timeout' => (int) env('HTTP_CONNECT_TIMEOUT', 5),

    // Server TTE dapat lambat, sehingga memakai batas waktu yang lebih panjang.
    'tte_timeout' => (int) env('HTTP_TTE_TIMEOUT', 60),

    /*
    |--------------------------------------------------------------------------
    | Cache Statistik API Database Gabungan
    |--------------------------------------------------------------------------
    |
    | TTL (detik) untuk hasil statistik dari api.datataka. Tahun berjalan memakai
    | 'api_gabungan_cache_ttl', tahun lampau (tidak berubah) memakai yang historis.
    |
    */

    'api_gabungan_cache_ttl' => (int) env('API_GABUNGAN_CACHE_TTL', 3600),

    'api_gabungan_cache_ttl_historis' => (int) env('API_GABUNGAN_CACHE_TTL_HISTORIS', 86400),

    // Jumlah request statistik yang berjalan bersamaan (batas kuota API bersama).
    'api_gabungan_konkurensi' => (int) env('API_GABUNGAN_KONKURENSI', 5),

    // Berapa lama (ms) menunggu permintaan lain yang sedang mengambil data yang sama.
    'api_gabungan_tunggu_ms' => (int) env('API_GABUNGAN_TUNGGU_MS', 5000),

];
