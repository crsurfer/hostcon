<?php

use App\Http\Controllers\HostingController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/acceso/{ticket}', [HostingController::class, 'open'])->where('ticket', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('hosting.open');
Route::get('/activacion', [HostingController::class, 'show'])->name('hosting.show');
Route::post('/activacion', [HostingController::class, 'checkout'])->middleware('throttle:10,1')->name('hosting.checkout');
Route::post('/gestionar', [HostingController::class, 'manage'])->middleware('throttle:10,1')->name('hosting.manage');
