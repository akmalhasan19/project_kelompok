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

];
