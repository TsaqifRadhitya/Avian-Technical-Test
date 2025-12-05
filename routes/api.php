<?php

use App\Http\Controllers\dashboardController;
use App\Http\Controllers\sparePartsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post("/spare-parts/usege/record",[sparePartsController::class,"store"]);
Route::get('/dashboard/data',[dashboardController::class,"indexData"]);
