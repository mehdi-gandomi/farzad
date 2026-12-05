<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">{{ __('shared_forms.available') }}</x-slot>
        <div class="space-y-3">
            @forelse ($forms as $form)
                <div wire:key="available-form-{{ $form->id }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-2">
                    <div>
                        <p class="font-medium">{{ $form->latestVersion->definition['title'] }}</p>
                        <p class="text-sm text-gray-600">{{ __('shared_forms.version', ['version' => $form->latestVersion->number]) }}</p>
                    </div>
                    <x-filament::button type="button" color="gray" size="sm" wire:click="openForm({{ $form->id }})">{{ __('shared_forms.fill') }}</x-filament::button>
                </div>
            @empty
                <p class="text-sm text-gray-600">{{ __('shared_forms.no_available') }}</p>
            @endforelse
            {{ $forms->links() }}
        </div>
    </x-filament::section>

    @if ($selectedId)
        <x-filament::section wire:key="selected-form-{{ $responseToken }}">
            <x-slot name="heading">{{ $selectedVersion?->definition['title'] ?? __('shared_forms.form_changed') }}</x-slot>
            @if ($selectedVersion)
                <form wire:submit="submitForm" wire:key="shared-form-response-{{ $this->responseToken }}" class="space-y-4">
                    @if ($selectedVersion->definition['instructions'])
                        <p class="whitespace-pre-wrap text-sm text-gray-700">{{ $selectedVersion->definition['instructions'] }}</p>
                    @endif
                    @error('answers')
                        <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    @foreach ($selectedVersion->definition['fields'] as $i => $field)
                        @if ($field['type'] === 'date')
                            {{ $this->getSchema('responseDates')->getComponentByStatePath('field_'.$i) }}
                            @continue
                        @endif
                        @php($key = 'answers.field_'.$i)
                        <div class="space-y-1">
                            <label for="shared-form-field-{{ $i }}" class="block text-sm font-medium">{{ $field['label'] }} @if ($field['required'])(*)@endif</label>
                            @if ($field['type'] === 'textarea')
                                <textarea id="shared-form-field-{{ $i }}" wire:model="{{ $key }}" rows="3" maxlength="3000" class="block w-full rounded-lg border border-gray-300 p-2 text-sm"></textarea>
                            @elseif (in_array($field['type'], ['choice', 'yes_no'], true))
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="shared-form-field-{{ $i }}" wire:model="{{ $key }}">
                                        <option value="">{{ __('shared_forms.choose') }}</option>
                                        @if ($field['type'] === 'choice')
                                            @foreach (\App\Services\SharedForms\FormDefinition::options($field) as $option)
                                                <option value="{{ $option }}">{{ $option }}</option>
                                            @endforeach
                                        @else
                                            <option value="yes">{{ __('shared_forms.yes') }}</option>
                                            <option value="no">{{ __('shared_forms.no') }}</option>
                                        @endif
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            @else
                                <x-filament::input.wrapper>
                                    <x-filament::input id="shared-form-field-{{ $i }}" wire:model="{{ $key }}" :type="$field['type']" maxlength="300" step="any" />
                                </x-filament::input.wrapper>
                            @endif
                            @error($key)
                                <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                    <div class="flex flex-wrap gap-2">
                        <x-filament::button type="submit">{{ __('shared_forms.submit') }}</x-filament::button>
                        <x-filament::button type="button" color="gray" wire:click="closeForm">{{ __('shared_forms.close') }}</x-filament::button>
                    </div>
                </form>
            @else
                <p class="mb-2 text-sm text-gray-700">{{ __('shared_forms.version_changed') }}</p>
                <x-filament::button type="button" color="gray" wire:click="closeForm">{{ __('shared_forms.close') }}</x-filament::button>
            @endif
        </x-filament::section>
    @endif

    <x-filament::section>
        <x-slot name="heading">{{ __('shared_forms.my_responses') }}</x-slot>
        <div class="space-y-3">
            @forelse ($responses as $response)
                <details wire:key="response-{{ $response->id }}" class="rounded-lg border border-gray-200 p-3">
                    <summary class="cursor-pointer font-medium">{{ $response->version->definition['title'] }} · {{ __('shared_forms.version', ['version' => $response->version->number]) }}</summary>
                    <dl class="mt-2 space-y-2">
                        @foreach ($response->version->definition['fields'] as $i => $field)
                            @php($answer = $response->answers['field_'.$i] ?? null)
                            <div>
                                <dt class="text-sm font-medium">{{ $field['label'] }}</dt>
                                <dd class="whitespace-pre-wrap text-sm text-gray-700">{{ $answer === null ? '—' : ($field['type'] === 'yes_no' ? __('shared_forms.'.$answer) : $answer) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            @empty
                <p class="text-sm text-gray-600">{{ __('shared_forms.no_responses') }}</p>
            @endforelse
            {{ $responses->links() }}
        </div>
    </x-filament::section>
</x-filament-panels::page>
