<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return 'Admin-V2-API';
});

Route::get('/status', function () {
    return 'OK';
});
