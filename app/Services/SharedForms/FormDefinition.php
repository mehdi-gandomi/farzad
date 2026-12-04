<?php

namespace App\Services\SharedForms;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormDefinition
{
    public const FIELD_TYPES = ['text', 'textarea', 'number', 'date', 'choice', 'yes_no'];

    public static function draft(array $draft): array
    {
        // Limit the collection before traversing user-provided rows.
        if (isset($draft['fields']) && is_array($draft['fields']) && count($draft['fields']) <= 30) {
            $draft['fields'] = array_values($draft['fields']);
            foreach ($draft['fields'] as &$field) {
                if (is_array($field)) {
                    $field['label'] = is_string($field['label'] ?? null) ? trim($field['label']) : ($field['label'] ?? null);
                    $field['options'] = ($field['type'] ?? null) === 'choice' ? ($field['options'] ?? null) : null;
                }
            }
            unset($field);
        }
        if (is_string($draft['title'] ?? null)) {
            $draft['title'] = trim($draft['title']);
        }

        $data = Validator::make(['draft' => $draft], [
            'draft' => ['required', 'array:title,instructions,panel,roles,fields'],
            'draft.title' => ['required', 'string', 'max:150'],
            'draft.instructions' => ['nullable', 'string', 'max:2000'],
            'draft.panel' => ['required', Rule::in(array_keys(SharedFormAccess::PANELS))],
            'draft.roles' => ['required', 'array', 'min:1', 'max:30'],
            'draft.roles.*' => ['required', 'integer', 'min:1', 'distinct'],
            'draft.fields' => ['required', 'array', 'min:1', 'max:30'],
            'draft.fields.*' => ['required', 'array:label,type,required,options'],
            'draft.fields.*.label' => ['required', 'string', 'max:150'],
            'draft.fields.*.type' => ['required', Rule::in(self::FIELD_TYPES)],
            'draft.fields.*.required' => ['required', 'boolean'],
            'draft.fields.*.options' => ['nullable', 'string', 'max:2500'],
        ])->validate()['draft'];

        foreach ($data['fields'] as $i => &$field) {
            $field['required'] = (bool) $field['required'];
            if ($field['type'] !== 'choice') {
                $field['options'] = null;

                continue;
            }

            $options = self::options($field);
            if (count($options) < 2 || count($options) > 20 || count($options) !== count(array_unique($options))
                || collect($options)->contains(fn (string $option): bool => mb_strlen($option) > 120)) {
                throw ValidationException::withMessages(["draft.fields.$i.options" => __('shared_forms.invalid_options')]);
            }
            $field['options'] = implode("\n", $options);
        }
        unset($field);

        $data['roles'] = array_values(array_map(intval(...), $data['roles']));
        sort($data['roles']);
        $data['instructions'] ??= null;

        return $data;
    }

    public static function options(array $field): array
    {
        return array_values(array_filter(array_map(trim(...), explode("\n", $field['options'] ?? '')), fn (string $option): bool => $option !== ''));
    }

    public static function answers(array $submitted, array $fields): array
    {
        $allowed = [];
        $rules = [];
        $labels = [];
        foreach ($fields as $i => $field) {
            $key = "field_$i";
            $allowed[] = $key;
            $constraints = match ($field['type']) {
                'text' => ['string', 'max:300'],
                'textarea' => ['string', 'max:3000'],
                'number' => ['numeric', 'between:-999999999,999999999'],
                'date' => ['date_format:Y-m-d'],
                'choice' => ['string', Rule::in(self::options($field))],
                'yes_no' => ['string', Rule::in(['yes', 'no'])],
            };
            $rules["answers.$key"] = [$field['required'] ? 'required' : 'nullable', ...$constraints];
            $labels["answers.$key"] = $field['label'];
        }

        if (array_diff(array_keys($submitted), $allowed)) {
            throw ValidationException::withMessages(['answers' => __('shared_forms.invalid_answers')]);
        }

        foreach ($submitted as &$answer) {
            if (is_string($answer)) {
                $answer = trim($answer);
                $answer = $answer === '' ? null : $answer;
            }
        }
        unset($answer);

        $validated = Validator::make(['answers' => $submitted], $rules, [], $labels)->validate()['answers'] ?? [];

        return array_replace(array_fill_keys($allowed, null), $validated);
    }
}
