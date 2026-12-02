<?php

use App\Http\Controllers\Api\V1\Pengaturan\AdminMenuController;
use Illuminate\Support\Facades\Route;

Route::get('v1/admin/menus', [AdminMenuController::class, 'index'])
    ->middleware('auth:sanctum');
