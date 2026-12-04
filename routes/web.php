<?php

use App\Http\Controllers\ActiveFactoryController;
use App\Http\Controllers\Cmms\MobileAssetScannerController;
use App\Http\Controllers\PanelSwitchController;
use App\Http\Middleware\ApplyInterfaceLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/interface-language', function (Request $request) {
    $data = $request->validate(['locale' => ['required', Rule::in(ApplyInterfaceLocale::SUPPORTED)]]);
    $request->session()->put('interface_locale', $data['locale']);

    return back();
})->name('interface.locale');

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
