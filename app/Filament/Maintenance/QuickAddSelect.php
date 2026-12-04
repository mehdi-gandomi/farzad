<?php

namespace App\Filament\Maintenance;

use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

class QuickAddSelect extends Select
{
    /** @param class-string<resource> $resource */
    public function createFromResource(string $resource, ?Closure $form = null, ?Closure $create = null): static
    {
        return $this
            ->createOptionForm(fn (Schema $schema): Schema => ($form ?? $resource::form(...))($schema->model($resource::getModel())))
            ->createOptionAction(fn (Action $action): Action => $action
                ->authorize(fn (): bool => $resource::canCreate())
                ->label('ایجاد '.$resource::getModelLabel()))
            ->createOptionModalHeading(fn (): string => 'ایجاد '.$resource::getModelLabel())
            ->createOptionUsing(function (array $data) use ($resource, $create): int|string {
                abort_unless($resource::canCreate(), 403);

                if ($resource::isScopedToTenant()) {
                    $data['factory_id'] = Filament::getTenant()->getKey();
                }

                $model = $resource::getModel();

                return ($create ? $create($data) : $model::create($data))->getKey();
            });
    }
}
