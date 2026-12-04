<?php

namespace App\Filament\Maintenance;

use emmanpbarrameda\FilamentTakePictureField\Forms\Components\TakePicture;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MaintenanceUpload
{
    public static function make(string $name, string $label, string $directory): FileUpload
    {
        return FileUpload::make($name)->label($label)
            ->disk('local')->visibility('private')
            ->directory(fn (): string => 'maintenance/'.Filament::getTenant()->getKey().'/'.$directory)
            ->preventFilePathTampering()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
            ->maxSize(10240)
            ->downloadable()
            ->columnSpanFull()
            ->multiple()->maxFiles(10);
    }

    public static function camera(): TakePicture
    {
        return TakePicture::make('camera_photo')->label('عکس گرفتن با دوربین')
            ->disk('local')->visibility('private')
            ->directory('maintenance/'.Filament::getTenant()->getKey().'/work-orders')
            ->useModal()->captureMaxWidth(1920)->captureMaxHeight(1920)
            ->columnSpanFull()
            ->helperText('برای باز کردن دوربین در گوشی، پنل را با HTTPS باز کنید.')
            ->clearAfterStateUpdatedHooks()
            ->dehydrateStateUsing(function (TakePicture $component, mixed $state): ?string {
                if ($state === null || $state === '') {
                    return null;
                }

                if (TakePicture::isBase64Image($state) && strlen($state) <= 14_000_000) {
                    $path = $component->saveBase64Image($state);
                    if ($path !== null && Storage::disk('local')->exists($path)) {
                        return $path;
                    }
                }

                throw ValidationException::withMessages([
                    $component->getStatePath() => 'عکس معتبر نیست یا ذخیره نشد. دوباره عکس بگیرید.',
                ]);
            });
    }
}
