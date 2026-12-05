<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['factory_id', 'section_id', 'user_id', 'personnel_number', 'name', 'job_title', 'hired_on', 'is_active'])]
#[Hidden(['private_profile'])]
class Employee extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['hired_on' => 'date', 'is_active' => 'boolean', 'private_profile' => 'encrypted:array'];
    }

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
