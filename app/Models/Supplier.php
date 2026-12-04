<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['factory_id', 'name', 'phone', 'email', 'contact_name', 'website', 'address', 'notes'])]
class Supplier extends Model
{
    use HasFactory;

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }
}
