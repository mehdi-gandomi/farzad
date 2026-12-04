<p class="break-words text-sm">
    <time datetime="{{ $event['at']->toIso8601String() }}">
        {{ \Morilog\Jalali\CalendarUtils::convertNumbers($event['at']->format('H:i')) }}
    </time>
    @if ($event['url'])
        <x-filament::link :href="$event['url']">{{ $event['title'] }}</x-filament::link>
    @else
        {{ $event['title'] }}
    @endif
    {{ $event['details'] }}
</p>
