<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Thông tin liên hệ của chủ shop
    |--------------------------------------------------------------------------
    |
    | Hiển thị ở trang Liên hệ (/lien-he) và chân trang. Điền trong .env:
    | CONTACT_ZALO là số điện thoại đăng ký Zalo của chủ shop,
    | CONTACT_FACEBOOK là đường dẫn trang Facebook (fanpage hoặc cá nhân),
    | CONTACT_EMAIL là Gmail của chủ shop.
    |
    */

    'zalo' => env('CONTACT_ZALO', ''),
    'facebook' => env('CONTACT_FACEBOOK', ''),
    'email' => env('CONTACT_EMAIL', 'tvduy21112005@gmail.com'),
    'hotline' => env('CONTACT_HOTLINE', '0909 123 456'),
];
