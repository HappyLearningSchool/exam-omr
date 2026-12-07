<?php

return [
    'url' => env('CUADERNO_API_URL'),
    'token' => env('CUADERNO_OMR_TOKEN'),
    'institution_code' => env('CUADERNO_INSTITUTION_CODE'),
    'connect_timeout' => 3,
    'timeout' => 10,
    'attempts' => 3,
    'max_assignment_pages' => 1000,
];
