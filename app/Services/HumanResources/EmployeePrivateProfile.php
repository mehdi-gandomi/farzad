<?php

namespace App\Services\HumanResources;

use App\Models\Employee;
use Filament\Facades\Filament;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class EmployeePrivateProfile
{
    public const OPTIONS = [
        'gender' => ['male', 'female', 'other'],
        'marital_status' => ['single', 'married', 'divorced', 'widowed'],
        'military_status' => ['completed', 'exempt', 'serving', 'deferred', 'not_completed'],
    ];

    private const IDENTIFIERS = ['national_id', 'insurance_number', 'phone'];

    public static function authorize(Employee $employee): void
    {
        abort_unless(CreateEmployee::authorized() && (int) $employee->factory_id === (int) Filament::getTenant()?->getKey(), 403);
    }

    public static function formData(Employee $employee): array
    {
        self::authorize($employee);
        $profile = $employee->private_profile ?? [];

        return Arr::except($profile, self::IDENTIFIERS);
    }

    public static function validated(#[SensitiveParameter] array $input, #[SensitiveParameter] array $previous = []): ?array
    {
        foreach (self::IDENTIFIERS as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = strtr(trim($input[$field]), array_combine(
                    preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')
                ));
            }
        }

        $data = Validator::make($input, [
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.today('Asia/Tehran')->toDateString()],
            'national_id' => ['nullable', 'string', 'regex:/\A[0-9]{10}\z/', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! preg_match('/\A[0-9]{10}\z/', $value)) {
                    return;
                }
                $remainder = array_sum(array_map(fn (int $i): int => (10 - $i) * (int) $value[$i], range(0, 8))) % 11;
                if (count(array_unique(str_split($value))) === 1 || (int) $value[9] !== ($remainder < 2 ? $remainder : 11 - $remainder)) {
                    $fail(__('employee-profile.invalid_national_id'));
                }
            }],
            'gender' => ['nullable', Rule::in(self::OPTIONS['gender'])],
            'marital_status' => ['nullable', Rule::in(self::OPTIONS['marital_status'])],
            'children_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'military_status' => ['exclude_unless:gender,male', 'nullable', Rule::in(self::OPTIONS['military_status'])],
            'residence' => ['nullable', 'string', 'max:500'],
            'insured' => ['sometimes', 'boolean'],
            'insurance_number' => ['exclude_unless:insured,true', 'nullable', 'string', 'regex:/\A[0-9]{4,30}\z/'],
            'phone' => ['nullable', 'string', 'regex:/\A\+?[0-9]{7,15}\z/'],
            'remove_national_id' => ['sometimes', 'boolean'],
            'remove_phone' => ['sometimes', 'boolean'],
        ], [], collect([
            'birth_date', 'national_id', 'gender', 'marital_status', 'children_count', 'military_status',
            'residence', 'insured', 'insurance_number', 'phone',
        ])->mapWithKeys(fn (string $field): array => [$field => __('employee-profile.'.$field)])->all())->validate();

        $data['insured'] = (bool) ($data['insured'] ?? false);
        foreach (self::IDENTIFIERS as $field) {
            if (($field === 'insurance_number' && ! $data['insured']) || ($data['remove_'.$field] ?? false)) {
                unset($data[$field]);
            } else {
                $data[$field] = filled($data[$field] ?? null) ? $data[$field] : ($previous[$field] ?? null);
            }
        }
        if ($data['insured'] && blank($data['insurance_number'] ?? null)) {
            throw ValidationException::withMessages([
                'insurance_number' => __('employee-profile.required_insurance_number'),
            ]);
        }
        unset($data['remove_national_id'], $data['remove_phone']);
        $data = array_filter($data, static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== false);

        return $data ?: null;
    }
}
