<?php

namespace App\Filament\Maintenance\Resources\Equipment\Actions;

use App\Models\Equipment;
use Filament\Actions\Action;
use Filament\Schemas\Components\RawHtmlContent;
use LaraZeus\Qr\Facades\Qr;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

class PrintAssetQrCardAction
{
    public static function make(): Action
    {
        return Action::make('printQrCard')
            ->label('QR کارت')
            ->icon('heroicon-o-qr-code')
            ->color('info')
            ->modalHeading(fn (Equipment $record): string => "کارت شناسنامه تجهیز: {$record->code}")
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('بستن')
            ->modalContent(function (Equipment $record) {
                $scanUrl = route('cmms.mobile.scan', ['code' => $record->code]);

                // استفاده از Qr::output برای تولید تصویر QR کد
                $qrHtml = Qr::output(
                    data: $scanUrl,
                    options: Qr::getDefaultOptions(['size' => '250'])
                );

                $equipmentCode = e($record->code ?? '—');
                $equipmentName = e($record->name);
                $location = e($record->location?->name ?? '—');
                $family = e($record->equipmentFamily?->name ?? '—');
                $serial = e($record->serial_number ?? '—');
                $installDate = $record->installation_date
                    ? CalendarUtils::convertNumbers(Jalalian::fromDateTime($record->installation_date)->format('Y/m/d'))
                    : '—';

                $html = <<<HTML
                    <div class="qr-card text-center space-y-4 p-4" id="qr-print-area">
                        <div class="flex justify-center">
                            {$qrHtml}
                        </div>
                        <table class="w-full text-sm border border-gray-200 rounded" dir="rtl">
                            <tr class="border-b">
                                <td class="font-bold p-2 bg-gray-50 w-1/3">کد دستگاه</td>
                                <td class="p-2">{$equipmentCode}</td>
                            </tr>
                            <tr class="border-b">
                                <td class="font-bold p-2 bg-gray-50">نام دستگاه</td>
                                <td class="p-2">{$equipmentName}</td>
                            </tr>
                            <tr class="border-b">
                                <td class="font-bold p-2 bg-gray-50">خانواده تجهیز</td>
                                <td class="p-2">{$family}</td>
                            </tr>
                            <tr class="border-b">
                                <td class="font-bold p-2 bg-gray-50">محل استقرار</td>
                                <td class="p-2">{$location}</td>
                            </tr>
                            <tr class="border-b">
                                <td class="font-bold p-2 bg-gray-50">شماره سریال</td>
                                <td class="p-2">{$serial}</td>
                            </tr>
                            <tr>
                                <td class="font-bold p-2 bg-gray-50">تاریخ نصب</td>
                                <td class="p-2">{$installDate}</td>
                            </tr>
                        </table>
                        <p class="text-xs text-gray-400">با اسکن QR مستقیماً درخواست تعمیر ثبت کنید</p>
                        <button
                            onclick="window.print()"
                            class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 text-white rounded text-sm"
                        >
                            🖨️ چاپ کارت
                        </button>
                    </div>
                    <style>
                        @media print {
                            body > * { display: none !important; }
                            #qr-print-area { display: block !important; }
                        }
                    </style>
                HTML;

                return new RawHtmlContent($html);
            });
    }
}
