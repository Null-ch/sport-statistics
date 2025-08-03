<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/telegram-test', function () {
    return view('telegram-test');
})->name('telegram.test');

Route::get('/statistics-demo', function () {
    return view('statistics-demo');
})->name('statistics.demo');

