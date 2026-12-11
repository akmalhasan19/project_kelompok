<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas request booking per menit
    |--------------------------------------------------------------------------
    |
    | Dapat dinaikkan sementara lewat env saat menjalankan smoke test
    | concurrency lokal tanpa mengubah perilaku produksi.
    |
    */

    'rate_limit' => (int) env('BOOKING_RATE_LIMIT', 10),

    /*
    |--------------------------------------------------------------------------
    | Batas request per menit untuk endpoint sensitif (F11.T02.S02)
    |--------------------------------------------------------------------------
    */

    'rate_limits' => [
        'login' => (int) env('LOGIN_RATE_LIMIT', 10),
        'availability' => (int) env('AVAILABILITY_RATE_LIMIT', 60),
        'bookings' => (int) env('BOOKING_RATE_LIMIT', 10),
        'check_in' => (int) env('CHECK_IN_RATE_LIMIT', 15),
        'canteen_verify' => (int) env('CANTEEN_VERIFY_RATE_LIMIT', 60),
        'facility_search' => (int) env('FACILITY_SEARCH_RATE_LIMIT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | TTL cache katalog & aturan fasilitas (detik)
    |--------------------------------------------------------------------------
    */

    'cache_ttl_seconds' => (int) env('CATALOG_CACHE_TTL', 300),

];
