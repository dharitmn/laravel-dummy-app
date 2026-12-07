<?php

return [

    /*
    | Product images and brand logos. The disk must be publicly readable
    | (run `php artisan storage:link` for the local "public" disk).
    */
    'image_disk' => env('CATALOG_IMAGE_DISK', 'public'),

    // Largest accepted upload, in kilobytes.
    'image_max_kb' => (int) env('CATALOG_IMAGE_MAX_KB', 4096),

    'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],

];
