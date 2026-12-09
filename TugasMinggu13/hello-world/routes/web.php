<?php

use App\Http\Controllers\HelloController;
use Illuminate\Support\Facades\Route;

// Halaman bawaan Laravel (bukti instalasi berhasil)
Route::get('/', function () {
    return view('welcome');
});

// 1. Hello World paling sederhana: route closure langsung mengembalikan teks
Route::get('/hello', function () {
    return 'Hello World';
});

// 2. Hello World lewat Controller + View (Blade)
Route::get('/hello-world', [HelloController::class, 'index'])->name('hello.index');

// 3. Hello {nama}: route parameter dikirim ke method controller
Route::get('/hello/{nama}', [HelloController::class, 'sapa'])->name('hello.sapa');
