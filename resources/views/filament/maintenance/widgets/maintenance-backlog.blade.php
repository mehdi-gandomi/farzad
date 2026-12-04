<x-filament-widgets::widget>
    <x-filament::section heading="عقب‌ماندگی دستورکارها" :description="$factory->name">
        @if ($factories->count() > 1)
            <nav aria-label="گزارش کارخانه‌ها" class="mb-4 flex flex-wrap gap-3">
                @foreach ($factories as $name => $url)
                    <x-filament::link :href="$url">{{ $name }}</x-filament::link>
                @endforeach
            </nav>
        @endif
        <div class="grid gap-6 md:grid-cols-3">
            @foreach ($groups as $title => $rows)
                <section>
                    <h3 class="font-semibold">{{ $title }}</h3>
                    <dl class="mt-2 space-y-2">
                        @forelse ($rows as $label => $count)
                            <div class="flex justify-between gap-3">
                                <dt>{{ $label }}</dt>
                                <dd>{{ \Morilog\Jalali\CalendarUtils::convertNumbers((string) $count) }}</dd>
                            </div>
                        @empty
                            <div><dt>دستور کار باز</dt><dd>۰</dd></div>
                        @endforelse
                    </dl>
                </section>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
