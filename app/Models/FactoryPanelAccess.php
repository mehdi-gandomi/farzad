<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

#[Fillable(['factory_id', 'panel_id', 'role_id'])]
class FactoryPanelAccess extends Model
{
    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
