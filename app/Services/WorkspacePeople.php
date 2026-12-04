<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Directory projection only. Showing a title or a section grants no permissions. */
class WorkspacePeople
{
    /** @param Builder<User> $eligibleUsers */
    public static function options(Builder $eligibleUsers, ?Factory $factory): array
    {
        if (! $factory) {
            return [];
        }

        $managedSections = Section::query()->where('factory_id', $factory->id)->whereNotNull('manager_id')
            ->get(['id', 'name', 'manager_id'])->groupBy('manager_id');
        $sections = Section::query()->where('factory_id', $factory->id)->pluck('name', 'id');

        return $eligibleUsers->with(['employeeProfiles' => fn ($profiles) => $profiles
            ->where('factory_id', $factory->id)
            ->select(['id', 'user_id', 'name', 'job_title', 'section_id', 'is_active'])])
            ->orderBy('name')->get(['id', 'name', 'section_id'])
            ->mapWithKeys(function (User $user) use ($sections, $managedSections): array {
                $profile = $user->employeeProfiles->first();
                $section = $sections[$profile !== null ? ($profile->is_active ? $profile->section_id : null) : $user->section_id] ?? null;
                $managed = $profile !== null && ! $profile->is_active ? null : $managedSections->get($user->id)?->pluck('name')->implode('، ');
                $activeProfile = $profile?->is_active ? $profile : null;
                $label = implode(' · ', array_filter([
                    $activeProfile?->name ?: $user->name,
                    $activeProfile?->job_title,
                    $section,
                    filled($managed) ? __('automation.manages', ['sections' => $managed]) : null,
                ]));

                return [$user->id => $label];
            })->all();
    }
}
