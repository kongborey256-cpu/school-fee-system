<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home', ['name' => 'Sokha']);
});

require __DIR__.'/auth.php';
