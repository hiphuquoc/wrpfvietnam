<?php

return [
    'default_image' => env('SHARE_DEFAULT_IMAGE', 'https://storage.googleapis.com/wrpfvietnam-new/storage/images/469951924-18431102386079996-3588802101494871374-n.webp'),
    'public_origin' => env('SHARE_PUBLIC_ORIGIN', ''),
    'quality' => 82,
    'allowed_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('SHARE_ALLOWED_HOSTS', ''))))),
];
