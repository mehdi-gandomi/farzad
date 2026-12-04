<x-filament-panels::page>
    <x-filament::section>
        <div class="fi-prose">{!! $guide !!}</div>
        @if (\App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource::canCreate())
            <x-filament::button class="mt-4" tag="a" :href="\App\Filament\Maintenance\Resources\WorkRequest\WorkRequestResource::getUrl('create')">
                ثبت گزارش خرابی
            </x-filament::button>
        @endif
    </x-filament::section>
</x-filament-panels::page>
