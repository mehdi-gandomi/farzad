<?php

namespace App\Models;

use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'name',
    'code',
    'equipment_family_id',
    'location_id',
    'serial_number',
    'manufacturer',
    'model_number',
    'barcode',
    'description',
    'attachment_paths',
    'warranty_expires_on',
    'installation_date',
])]
class Equipment extends Model
{
    protected function casts(): array
    {
        return ['attachment_paths' => 'array', 'warranty_expires_on' => 'date'];
    }

    public const array FACTORY_CODES = ['tile' => '01', 'glaze' => '02', 'nylon' => '03', 'paper-carton' => '04', 'farzad-tile-demo' => '99'];

    public const string CODE_PATTERN = '/^[0-9]{2}[A-Z]{2}(?:0[1-9]|[1-9][0-9])(?:0[1-9]|[1-8][0-9]|90)$/D';

    public static function unitCode(?string $code): ?string
    {
        if (preg_match('/^DEMO-LINE-([1-9])$/D', $code ?? '', $matches)) {
            return '0'.$matches[1];
        }

        return preg_match('/^(?:DEMO-LINE-)?(0[1-9]|[1-9][0-9])$/D', $code ?? '', $matches)
            ? $matches[1]
            : null;
    }

    public static function suggestedCode(?Factory $factory, mixed $type, mixed $sectionId): ?string
    {
        $prefix = static::codingPrefix($factory, $type, $sectionId);

        return $prefix === null ? null : static::availableCode($prefix);
    }

    private static function codingPrefix(?Factory $factory, mixed $type, mixed $sectionId): ?string
    {
        $factoryCode = static::FACTORY_CODES[$factory?->slug] ?? null;

        if ($factoryCode === null || ! is_string($type) || ! preg_match('/^[A-Z]{2}$/D', $type)
            || ! (is_int($sectionId) || (is_string($sectionId) && ctype_digit($sectionId)))
            || ! DB::table('equipment_type_codes')->where('code', $type)->exists()) {
            return null;
        }

        $section = Section::query()->where('factory_id', $factory->id)->find($sectionId);
        $unit = static::unitCode($section?->code);

        return $unit === null ? null : $factoryCode.$type.$unit;
    }

    private static function availableCode(string $prefix): ?string
    {
        $used = static::query()->where('code', 'like', $prefix.'%')->pluck('code')->all();
        $available = array_diff(array_map(fn (int $number): string => sprintf('%s%02d', $prefix, $number), range(1, 90)), $used);

        return $available === [] ? null : $available[array_rand($available)];
    }

    public static function createWithCode(array $data): self
    {
        $type = $data['coding_type'] ?? null;
        $sectionId = $data['coding_section'] ?? null;
        unset($data['coding_type'], $data['coding_section']);

        return DB::transaction(function () use ($data, $type, $sectionId): self {
            $factory = Factory::query()->lockForUpdate()->findOrFail($data['factory_id']);
            $code = $data['code'] ?? null;
            $prefix = null;

            if ($type !== null || $sectionId !== null) {
                $prefix = static::codingPrefix($factory, $type, $sectionId);

                if ($prefix === null) {
                    throw ValidationException::withMessages([
                        'data.coding_section' => __('equipment-coding.invalid_unit'),
                    ]);
                }

                if (blank($code)) {
                    $code = static::availableCode($prefix);

                    if ($code === null) {
                        throw ValidationException::withMessages(['data.code' => __('equipment-coding.exhausted')]);
                    }
                }
            }

            if (filled($code)) {
                if (! is_string($code) || ! preg_match(static::CODE_PATTERN, $code)) {
                    throw ValidationException::withMessages(['data.code' => __('equipment-coding.format')]);
                }

                if ($prefix !== null && ! str_starts_with($code, $prefix)) {
                    throw ValidationException::withMessages(['data.code' => __('equipment-coding.prefix')]);
                }

                if (static::query()->where('code', $code)->exists()) {
                    throw ValidationException::withMessages(['data.code' => __('equipment-coding.taken')]);
                }
            }

            $data['code'] = filled($code) ? $code : null;

            return $factory->equipment()->create($data);
        }, attempts: 3);
    }

    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    // ─── Core relationships ───────────────────────────────────────────────

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function equipmentFamily(): BelongsTo
    {
        return $this->belongsTo(EquipmentFamily::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    // ─── Work relationships ───────────────────────────────────────────────

    public function workRequests(): HasMany
    {
        return $this->hasMany(WorkRequest::class);
    }

    public function pmSchedules(): HasMany
    {
        return $this->hasMany(PmSchedule::class);
    }

    // ─── Equipment profile ────────────────────────────────────────────────

    /** درجه اهمیت تجهیز (Criticality Assessment) */
    public function criticality(): HasOne
    {
        return $this->hasOne(EquipmentCriticality::class);
    }

    /** پرونده دیجیتال تجهیز (Document Repository) */
    public function documents(): HasMany
    {
        return $this->hasMany(EquipmentDocument::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────

    /**
     * کد دستگاه را بر اساس دستورالعمل WIPM01 اعتبارسنجی می‌کند.
     * الگو: XX YY ZZ NN
     *   XX = کد کارخانه (01-06)
     *   YY = نوع دستگاه (حروف: BM, TK, ...)
     *   ZZ = واحد مربوطه (01-99)
     *   NN = شماره دستگاه (01-90)
     */
    public function isValidCode(): bool
    {
        if (! $this->code) {
            return false;
        }

        return (bool) preg_match('/^\d{2}[A-Z]{2}\d{2}\d{2}$/', $this->code);
    }

    /** استخراج کد کارخانه از کد دستگاه */
    public function getFactoryCodeAttribute(): ?string
    {
        return $this->code ? substr($this->code, 0, 2) : null;
    }

    /** استخراج نوع دستگاه از کد */
    public function getEquipmentTypeCodeAttribute(): ?string
    {
        return $this->code ? substr($this->code, 2, 2) : null;
    }

    /** استخراج کد واحد از کد دستگاه */
    public function getUnitCodeAttribute(): ?string
    {
        return $this->code ? substr($this->code, 4, 2) : null;
    }

    /** استخراج شماره دستگاه از کد */
    public function getEquipmentNumberAttribute(): ?string
    {
        return $this->code ? substr($this->code, 6, 2) : null;
    }
}
