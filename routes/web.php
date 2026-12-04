<?php

use App\Http\Controllers\ActiveFactoryController;
use App\Http\Controllers\Cmms\MobileAssetScannerController;
use App\Http\Controllers\PanelSwitchController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/panel-switch', PanelSwitchController::class)
    ->middleware('auth')
    ->name('panel-switch');

Route::post('/admin/active-factory/{factory:slug}', ActiveFactoryController::class)
    ->middleware('auth')
    ->name('admin.active-factory');

// QR Code scanner — اسکن QR کد دستگاه → هدایت به فرم ثبت درخواست تعمیر
// این route عمداً بدون auth است (Filament authentication را enforce می‌کند)
Route::get('/cmms/scan/{code}', [MobileAssetScannerController::class, 'handleScan'])
    ->name('cmms.mobile.scan');
