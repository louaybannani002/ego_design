<?php

use Illuminate\Support\Facades\Route;

// The Vue single-page app handles all front-end routing.
Route::view('/{any?}', 'app')
    ->where('any', '^(?!api|storage|up).*$');
