<?php

use App\Http\Controllers\HostingController;
use Illuminate\Support\Facades\Route;

Route::post('/mysite/handoffs', [HostingController::class, 'handoff'])->middleware('throttle:60,1');
Route::post('/stripe/webhook', [HostingController::class, 'stripe']);
