<?php

namespace App\Http\Controllers\Cmms;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;

class MobileAssetScannerController extends Controller
{
    /**
     * وقتی اپراتور QR Code دستگاه را با موبایل اسکن می‌کند،
     * مستقیماً به فرم ثبت درخواست تعمیر همان دستگاه در پنل هدایت می‌شود.
     * این route نیازی به احراز هویت ندارد — پنل فیلامنت auth را enforce می‌کند.
     */
    public function handleScan(string $code): RedirectResponse
    {
        $equipment = Equipment::where('code', $code)->firstOrFail();
        $factory = $equipment->owningFactory;

        return redirect()->route(
            'filament.maintenance.resources.work-requests.create',
            [
                'tenant' => $factory->slug,
                'equipment_id' => $equipment->id,
            ]
        );
    }
}
