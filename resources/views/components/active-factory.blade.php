<div class="farzad-factory-switch">
    <x-filament::dropdown teleport placement="bottom-start">
        <x-slot name="trigger">
            <x-filament::button
                class="farzad-switch-trigger"
                color="gray"
                size="sm"
                icon="heroicon-o-building-office-2"
                aria-label="{{ __('Active factory') }}: {{ $factory->name }}"
            >
                <span class="farzad-switch-label">{{ $factory->name }}</span>
            </x-filament::button>
        </x-slot>

        <x-filament::dropdown.list>
            @foreach ($factories as $option)
                <x-filament::dropdown.list.item
                    :tag="$panel->hasTenancy() ? 'a' : 'form'"
                    :href="$panel->hasTenancy() ? $panel->getUrl($option) : null"
                    :action="$panel->hasTenancy() ? null : route('admin.active-factory', ['factory' => $option->slug])"
                    :method="$panel->hasTenancy() ? null : 'post'"
                    :color="$factory->is($option) ? 'primary' : 'gray'"
                    :aria-current="$factory->is($option) ? 'true' : null"
                >
                    {{ $option->name }}
                </x-filament::dropdown.list.item>
            @endforeach
        </x-filament::dropdown.list>
    </x-filament::dropdown>
</div>
