<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::button wire:click="setViewMode('week')" :color="$isMonth ? 'gray' : 'primary'" :aria-pressed="$isMonth ? 'false' : 'true'">
                {{ __('maintenance_calendar.week_view') }}
            </x-filament::button>
            <x-filament::button wire:click="setViewMode('month')" :color="$isMonth ? 'primary' : 'gray'" :aria-pressed="$isMonth ? 'true' : 'false'">
                {{ __('maintenance_calendar.month_view') }}
            </x-filament::button>
            @if ($isMonth)
                <x-filament::button color="gray" wire:click="moveMonth(-1)">{{ __('maintenance_calendar.previous_month') }}</x-filament::button>
                <x-filament::button color="gray" wire:click="goToCurrentMonth">{{ __('maintenance_calendar.current_month') }}</x-filament::button>
                <x-filament::button color="gray" wire:click="moveMonth(1)">{{ __('maintenance_calendar.next_month') }}</x-filament::button>
            @else
                <x-filament::button color="gray" wire:click="moveWeek(-1)">{{ __('maintenance_calendar.previous_week') }}</x-filament::button>
                <x-filament::button color="gray" wire:click="goToCurrentWeek">{{ __('maintenance_calendar.current_week') }}</x-filament::button>
                <x-filament::button color="gray" wire:click="moveWeek(1)">{{ __('maintenance_calendar.next_week') }}</x-filament::button>
            @endif
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="sectionId" :aria-label="__('maintenance_calendar.section')">
                    <option value="">{{ __('maintenance_calendar.all_sections') }}</option>
                    @foreach ($sections as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="assigneeId" :aria-label="__('maintenance_calendar.assignee')">
                    <option value="">{{ __('maintenance_calendar.all_assignees') }}</option>
                    @foreach ($assignees as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('maintenance_calendar.unscheduled_heading')">
        @forelse ($unscheduledOrders as $title)
            <p>{{ $title }}</p>
        @empty
            <p>{{ __('maintenance_calendar.no_unscheduled') }}</p>
        @endforelse
    </x-filament::section>

    @if ($isMonth)
        <x-filament::section :heading="$monthTitle" :description="__('maintenance_calendar.tehran_time')">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[45rem] table-fixed border-collapse text-start" dir="rtl"
                    aria-label="{{ $monthTitle }}" data-calendar-mode="month">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-white/5">
                            @foreach (__('maintenance_calendar.weekdays') as $weekday)
                                <th scope="col" class="border border-gray-200 p-2 text-sm dark:border-white/10">{{ $weekday }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($weekRows as $week)
                            <tr>
                                @foreach ($week as $day)
                                    @if ($day === null)
                                        <td class="border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5"></td>
                                    @else
                                        <td data-date="{{ $day->toDateString() }}" class="h-24 border border-gray-200 p-2 align-top dark:border-white/10">
                                            <time datetime="{{ $day->toDateString() }}"
                                                @if ($day->isSameDay($today)) aria-current="date" @endif
                                                class="mb-1 inline-block rounded-md px-1 text-sm font-semibold aria-[current=date]:bg-primary-100 aria-[current=date]:text-primary-700"
                                                aria-label="{{ \App\Services\Cmms\JalaliCalendarRange::format($day, 'l Y/m/d') }}">
                                                {{ \App\Services\Cmms\JalaliCalendarRange::format($day, 'j') }}
                                            </time>
                                            @foreach ($events->get($day->toDateString(), []) as $event)
                                                @include('filament.maintenance.components.calendar-event', ['event' => $event])
                                            @endforeach
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @else
        <p>{{ __('maintenance_calendar.tehran_time') }}</p>
        @foreach ($days as $day)
            <x-filament::section :heading="\App\Services\Cmms\JalaliCalendarRange::format($day, 'l Y/m/d')">
                @forelse ($events->get($day->toDateString(), []) as $event)
                    @include('filament.maintenance.components.calendar-event', ['event' => $event])
                @empty
                    <p>{{ __('maintenance_calendar.no_events') }}</p>
                @endforelse
            </x-filament::section>
        @endforeach
    @endif
</x-filament-panels::page>
