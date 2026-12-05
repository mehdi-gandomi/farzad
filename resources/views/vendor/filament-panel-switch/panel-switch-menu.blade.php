@php
    $hasTopbar = $currentPanel->hasTopbar();
    $isSidebarCollapsibleOnDesktop = filament()->isSidebarCollapsibleOnDesktop();
    $currentLabel = $labels[$currentPanel->getId()] ?? str($currentPanel->getId())->ucfirst();
    $currentIcon = $icons[$currentPanel->getId()] ?? 'heroicon-o-square-2-stack';
    $currentDarkIcon = $darkIcons[$currentPanel->getId()] ?? $currentIcon;
    $defaultIcon = 'heroicon-o-square-2-stack';
@endphp

@if ($isSimple)
    {{-- SIMPLE MODE: lightweight dropdown, no theme-switch detection --}}
    <x-filament::dropdown class="farzad-panel-switch" teleport :placement="$hasTopbar ? 'bottom-end' : 'top-start'">
        <x-slot name="trigger">
            <button
                type="button"
                class="fi-btn fi-size-sm farzad-switch-trigger farzad-panel-switch-trigger"
                aria-label="{{ __('Panel selection') }}"
                title="{{ __('Panel selection') }}"
            >
                <svg aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <span class="farzad-switch-label">{{ __('Panel selection') }}</span>
            </button>
        </x-slot>

        <div style="min-width:14rem;padding:6px;">
            <div style="padding:8px 10px;color:#928b80;font-size:11px;font-weight:700;">{{ __('Panel selection') }}</div>
            @foreach ($panels as $id => $url)
                @php
                    $isCurrentPanel = $id === $currentPanel->getId();
                    $panelLabel = $labels[$id] ?? str($id)->ucfirst();
                @endphp
                <a
                    href="{{ $url }}"
                    style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:9px 10px;border-radius:9px;text-decoration:none;font-size:13px;color:{{ $isCurrentPanel ? '#c9263d' : '#2a2a2a' }};font-weight:{{ $isCurrentPanel ? 700 : 500 }};background:{{ $isCurrentPanel ? '#fde8eb' : 'transparent' }};"
                >
                    <span style="display:inline-flex;align-items:center;gap:8px;">
                        <x-filament::icon :icon="$icons[$id] ?? $defaultIcon" style="width:18px;height:18px;" aria-hidden="true" />
                        {{ $panelLabel }}
                    </span>
                    @if ($isCurrentPanel)
                        <span style="color:#ec344e;">✓</span>
                    @endif
                </a>
            @endforeach
        </div>
    </x-filament::dropdown>

@else
    @if ($hasTopbar)
        <div>
            <x-filament-panel-switch::panel-trigger
                :icon="$currentIcon"
                :dark-icon="$currentDarkIcon"
                :render-as-image="$renderIconAsImage"
                :label="$heading"
                :topbar="true"
                modal-id="panel-switch"
            />

            <x-filament::modal
                id="panel-switch"
                :width="$isSlideOver ? 'md' : $modalWidth"
                :alignment="$isSlideOver ? null : 'center'"
                :slide-over="$isSlideOver"
                :sticky-header="$isSlideOver"
                display-classes="block"
                :class="$isSlideOver ? '' : 'panel-switch-modal'"
            >
                <x-slot name="heading">
                    {{ $heading }}
                </x-slot>

                <x-filament-panel-switch::panel-list
                    :panels="$panels"
                    :current-panel="$currentPanel"
                    :labels="$labels"
                    :icons="$icons"
                    :dark-icons="$darkIcons"
                    :icon-size="$iconSize"
                    :render-icon-as-image="$renderIconAsImage"
                    :slide-over="$isSlideOver"
                />
            </x-filament::modal>
        </div>
    @else
        <x-filament::modal
            id="panel-switch"
            :slide-over="$isSlideOver"
            :sticky-header="$isSlideOver"
            :width="$isSlideOver ? 'md' : $modalWidth"
            teleport="body"
            :alignment="$isSlideOver ? null : 'center'"
            :class="$isSlideOver ? '' : 'panel-switch-modal'"
        >
            <x-slot name="trigger">
                <x-filament-panel-switch::panel-trigger
                    :icon="$currentIcon"
                    :dark-icon="$currentDarkIcon"
                    :render-as-image="$renderIconAsImage"
                    :label="$heading"
                    :collapsible-sidebar="$isSidebarCollapsibleOnDesktop"
                />
            </x-slot>

            <x-slot name="heading">
                {{ $heading }}
            </x-slot>

            <x-filament-panel-switch::panel-list
                :panels="$panels"
                :current-panel="$currentPanel"
                :labels="$labels"
                :icons="$icons"
                :dark-icons="$darkIcons"
                :icon-size="$iconSize"
                :render-icon-as-image="$renderIconAsImage"
                :slide-over="$isSlideOver"
            />
        </x-filament::modal>
    @endif
@endif

@once
    @unless($isSlideOver)
        <style>
            .panel-switch-modal .fi-modal-content {
                align-items: center !important;
                justify-content: center !important;
            }
        </style>
    @endunless
@endonce
