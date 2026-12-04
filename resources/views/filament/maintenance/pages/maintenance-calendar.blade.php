<x-filament-panels::page>
    <x-filament::section>
        <x-filament::button wire:click="moveWeek(-1)">هفتهٔ قبل</x-filament::button>
        <x-filament::button wire:click="goToCurrentWeek">هفتهٔ جاری</x-filament::button>
        <x-filament::button wire:click="moveWeek(1)">هفتهٔ بعد</x-filament::button>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="sectionId" aria-label="بخش">
                <option value="">همهٔ بخش‌ها</option>
                @foreach ($sections as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="assigneeId" aria-label="مسئول">
                <option value="">همهٔ مسئولان</option>
                @foreach ($assignees as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </x-filament::section>

    <x-filament::section heading="دستورکارهای بدون زمان">
        @forelse ($unscheduledOrders as $title)
            <p>{{ $title }}</p>
        @empty
            <p>دستور کار بدون زمان در صف نیست.</p>
        @endforelse
    </x-filament::section>

    @foreach ($days as $day)
        <x-filament::section :heading="\Morilog\Jalali\CalendarUtils::convertNumbers(\Morilog\Jalali\Jalalian::fromDateTime($day)->format('l Y/m/d'))">
            @forelse ($events->get($day->toDateString(), []) as $event)
                <p>
                    <time datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->format('H:i') }}</time>
                    @if ($event['url'])
                        <x-filament::link :href="$event['url']">{{ $event['title'] }}</x-filament::link>
                    @else
                        {{ $event['title'] }}
                    @endif
                    {{ $event['details'] }}
                </p>
            @empty
                <p>کاری برنامه‌ریزی نشده است.</p>
            @endforelse
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
