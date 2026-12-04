<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">{{ __('shared_forms.templates') }}</x-slot>
        <x-slot name="description">{{ __('shared_forms.designer_description') }}</x-slot>
        <div class="space-y-3">
            <x-filament::button type="button" wire:click="newDraft" color="gray">{{ __('shared_forms.new_form') }}</x-filament::button>
            @forelse ($designs as $design)
                <div wire:key="design-{{ $design->id }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-2">
                    <div class="space-y-1">
                        <p class="font-medium">{{ $design->draft['title'] }}</p>
                        <p class="text-sm text-gray-600">
                            {{ $design->archived_at ? __('shared_forms.archived') : ($design->latestVersion ? __('shared_forms.version', ['version' => $design->latestVersion->number]) : __('shared_forms.unpublished')) }}
                        </p>
                    </div>
                    @if (! $design->archived_at)
                        <x-filament::button type="button" color="gray" size="sm" wire:click="editDraft({{ $design->id }})">{{ __('shared_forms.edit') }}</x-filament::button>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-600">{{ __('shared_forms.no_templates') }}</p>
            @endforelse
            {{ $designs->links() }}
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">{{ $formId ? __('shared_forms.edit_draft') : __('shared_forms.new_form') }}</x-slot>
        <form wire:submit="saveDraft" class="space-y-4">
            @if ($errors->any())
                <ul role="alert" class="rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <label class="block space-y-1">
                <span class="text-sm font-medium">{{ __('shared_forms.title') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input wire:model="draft.title" maxlength="150" />
                </x-filament::input.wrapper>
            </label>
            <label class="block space-y-1">
                <span class="text-sm font-medium">{{ __('shared_forms.instructions') }}</span>
                <textarea wire:model="draft.instructions" maxlength="2000" rows="3" class="block w-full rounded-lg border border-gray-300 p-2 text-sm"></textarea>
            </label>
            <label class="block space-y-1">
                <span class="text-sm font-medium">{{ __('shared_forms.target_panel') }}</span>
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="draft.panel">
                        @foreach ($panels as $panel)
                            <option value="{{ $panel }}">{{ __('shared_forms.panels.'.$panel) }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <fieldset wire:key="shared-form-audience-{{ $layoutVersion }}-{{ is_string($draft['panel'] ?? null) ? $draft['panel'] : '' }}" class="space-y-2 rounded-lg border border-gray-200 p-3">
                <legend class="px-1 text-sm font-medium">{{ __('shared_forms.roles') }}</legend>
                @forelse ($roles as $id => $role)
                    <label class="inline-flex items-center gap-2 me-4">
                        <input type="checkbox" wire:model="draft.roles" value="{{ $id }}" />
                        <span class="text-sm">{{ trans()->has('shared_forms.role_labels.'.$role) ? __('shared_forms.role_labels.'.$role) : $role }}</span>
                    </label>
                @empty
                    <p class="text-sm text-gray-600">{{ __('shared_forms.no_roles') }}</p>
                @endforelse
            </fieldset>

            @php($fieldRows = is_array($draft['fields'] ?? null) ? $draft['fields'] : [])
            @foreach ($fieldRows as $i => $field)
                @continue(! is_int($i) || ! is_array($field))
                <fieldset wire:key="form-field-{{ $layoutVersion }}-{{ $i }}" class="space-y-2 rounded-lg border border-gray-200 p-3">
                    <legend class="px-1 text-sm font-medium">{{ __('shared_forms.field_number', ['number' => $i + 1]) }}</legend>
                    <div class="grid gap-3 md:grid-cols-2">
                        <label class="block space-y-1">
                            <span class="text-sm font-medium">{{ __('shared_forms.field_label') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input wire:model="draft.fields.{{ $i }}.label" maxlength="150" />
                            </x-filament::input.wrapper>
                        </label>
                        <label class="block space-y-1">
                            <span class="text-sm font-medium">{{ __('shared_forms.field_type') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model.live="draft.fields.{{ $i }}.type">
                                    @foreach ($types as $type)
                                        <option value="{{ $type }}">{{ __('shared_forms.types.'.$type) }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </label>
                    </div>
                    @if (($field['type'] ?? null) === 'choice')
                        <label class="block space-y-1">
                            <span class="text-sm font-medium">{{ __('shared_forms.options') }}</span>
                            <textarea wire:model="draft.fields.{{ $i }}.options" rows="3" maxlength="2500" class="block w-full rounded-lg border border-gray-300 p-2 text-sm"></textarea>
                        </label>
                    @endif
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="inline-flex items-center gap-2">
                            <input type="checkbox" wire:model="draft.fields.{{ $i }}.required" />
                            <span class="text-sm">{{ __('shared_forms.required') }}</span>
                        </label>
                        @if ($i > 0)
                            <x-filament::button type="button" color="gray" size="sm" wire:click="moveField({{ $i }}, 'up')">{{ __('shared_forms.up') }}</x-filament::button>
                        @endif
                        @if ($i + 1 < count($fieldRows))
                            <x-filament::button type="button" color="gray" size="sm" wire:click="moveField({{ $i }}, 'down')">{{ __('shared_forms.down') }}</x-filament::button>
                        @endif
                        @if (count($fieldRows) > 1)
                            <x-filament::button type="button" color="danger" size="sm" wire:click="removeField({{ $i }})">{{ __('shared_forms.remove') }}</x-filament::button>
                        @endif
                    </div>
                </fieldset>
            @endforeach

            <div class="flex flex-wrap gap-2">
                @if (count($fieldRows) < 30)
                    <x-filament::button type="button" color="gray" wire:click="addField">{{ __('shared_forms.add_field') }}</x-filament::button>
                @endif
                <x-filament::button type="submit">{{ __('shared_forms.save') }}</x-filament::button>
                @if ($formId)
                    <x-filament::button type="button" color="success" wire:click="publishDraft">{{ __('shared_forms.publish') }}</x-filament::button>
                    <x-filament::button type="button" color="danger" wire:click="archiveDraft" wire:confirm="{{ __('shared_forms.archive_confirm') }}">{{ __('shared_forms.archive') }}</x-filament::button>
                @endif
            </div>
        </form>
    </x-filament::section>
</x-filament-panels::page>
