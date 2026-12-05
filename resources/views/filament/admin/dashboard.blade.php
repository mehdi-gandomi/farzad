<x-filament-panels::page>
    @if (!$selectedFactory)
        <x-filament::section>
            <p>{{ __('admin-overview.no_factories') }}</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <x-slot name="heading">
                <span data-report-scope="{{ $allFactories ? 'all' : 'factory' }}">
                    {{ $allFactories ? __('admin-overview.all') : __('admin-overview.factory', ['name' => $selectedFactory->name]) }}
                </span>
            </x-slot>
            <x-slot name="description">{{ __($factorySelectionEnabled ? 'admin-overview.snapshot_selectable' : 'admin-overview.snapshot') }}</x-slot>

            @if ($factorySelectionEnabled)
                <div class="mb-5 flex flex-wrap gap-2">
                    <x-filament::button tag="a" :href="route('filament.admin.pages.dashboard', ['scope' => 'all'])"
                        :color="$allFactories ? 'primary' : 'gray'" :aria-current="$allFactories ? 'page' : null">
                        {{ __('admin-overview.all') }}
                    </x-filament::button>
                    <x-filament::button tag="a" :href="route('filament.admin.pages.dashboard', ['scope' => 'factory'])"
                        :color="$allFactories ? 'gray' : 'primary'" :aria-current="$allFactories ? null : 'page'">
                        {{ __('admin-overview.factory', ['name' => $selectedFactory->name]) }}
                    </x-filament::button>
                </div>
            @endif

            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($overview['totals'] as $metric => $total)
                    <div class="rounded-xl border border-gray-200 p-4">
                        <dt class="text-sm text-gray-700">{{ __("admin-overview.metrics.$metric") }}</dt>
                        <dd class="mt-2 text-2xl font-semibold" data-metric="{{ $metric }}">{{ $total ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-4 text-sm text-gray-600">{{ __('admin-overview.disabled_hint') }}</p>
        </x-filament::section>

        @if ($allFactories)
            <x-filament::section>
                <x-slot name="heading">{{ __('admin-overview.breakdown') }}</x-slot>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th scope="col" class="px-3 py-2 text-start">{{ __('admin-overview.factory_column') }}</th>
                                @foreach ($overview['totals'] as $metric => $total)
                                    <th scope="col" class="px-3 py-2 text-center">{{ __("admin-overview.metrics.$metric") }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overview['rows'] as $row)
                                <tr class="border-b border-gray-100">
                                    <th scope="row" class="px-3 py-2 text-start">{{ $row['name'] }}</th>
                                    @foreach ($row['metrics'] as $count)
                                        <td class="px-3 py-2 text-center">{{ $count ?? '—' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    @endif
</x-filament-panels::page>
