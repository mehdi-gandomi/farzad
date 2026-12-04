<?php

namespace App\Services\SharedForms;

use App\Models\Factory;
use App\Models\SharedForm;
use App\Models\SharedFormSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SharedFormWorkflow
{
    public function designs(): Builder
    {
        [$factory] = $this->designWorkspace();

        return SharedForm::query()->where('factory_id', $factory->id);
    }

    public function design(int $id): SharedForm
    {
        return $this->designs()->findOrFail($id);
    }

    public function saveDraft(?int $id, int $revision, array $draft): SharedForm
    {
        [$factory, $author] = $this->designWorkspace();
        $draft = $this->validateDraft($factory, $draft);

        return DB::transaction(function () use ($id, $revision, $draft, $factory, $author): SharedForm {
            if ($id === null) {
                return SharedForm::create(['factory_id' => $factory->id, 'created_by' => $author->id, 'draft' => $draft, 'draft_revision' => 1]);
            }

            $form = $this->lockedDesign($id, $revision);
            if (! $this->sameDefinition($draft, $form->draft)) {
                $form->update(['draft' => $draft, 'draft_revision' => $form->draft_revision + 1]);
            }

            return $form;
        }, attempts: 3);
    }

    public function publish(int $id, int $revision, array $draft): SharedForm
    {
        [$factory, $author] = $this->designWorkspace();
        $draft = $this->validateDraft($factory, $draft);

        return DB::transaction(function () use ($id, $revision, $draft, $author): SharedForm {
            $form = $this->lockedDesign($id, $revision);
            // Publish exactly the saved draft; a local unsaved change cannot be published.
            if (! $this->sameDefinition($draft, $form->draft)) {
                throw ValidationException::withMessages(['draft' => __('shared_forms.save_first')]);
            }

            $latest = $form->versions()->orderByDesc('number')->first();
            if ($latest !== null && $this->sameDefinition($latest->definition, $draft)) {
                throw ValidationException::withMessages(['draft' => __('shared_forms.already_published')]);
            }

            $form->versions()->create([
                'published_by' => $author->id,
                'number' => ($latest?->number ?? 0) + 1,
                'target_panel' => $draft['panel'],
                'target_role_ids' => $draft['roles'],
                'definition' => $draft,
            ]);
            $form->update(['draft_revision' => $form->draft_revision + 1]);

            return $form;
        }, attempts: 3);
    }

    public function archive(int $id, int $revision): void
    {
        $this->designWorkspace();
        DB::transaction(function () use ($id, $revision): void {
            $form = $this->lockedDesign($id, $revision);
            $form->update(['archived_at' => now(), 'draft_revision' => $form->draft_revision + 1]);
        }, attempts: 3);
    }

    public function available(): Builder
    {
        [$factory, $user, $panel] = $this->workspace();
        $roleId = SharedFormAccess::currentRoleId($factory, $user, $panel);

        return SharedForm::query()->where('factory_id', $factory->id)->whereNull('archived_at')
            ->when($roleId === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereHas('latestVersion', fn (Builder $query) => $query->where('target_panel', $panel)->whereJsonContains('target_role_ids', $roleId))
            ->with('latestVersion');
    }

    public function ownSubmissions(): Builder
    {
        [$factory, $user, $panel] = $this->workspace();

        return SharedFormSubmission::query()->where('submitted_by', $user->id)
            ->whereHas('version', fn (Builder $version) => $version->where('target_panel', $panel)
                ->whereHas('form', fn (Builder $form) => $form->where('factory_id', $factory->id)))
            ->with('version');
    }

    public function submit(int $formId, int $versionId, string $token, array $answers): SharedFormSubmission
    {
        [$factory, $user, $panel] = $this->workspace();
        abort_unless(Str::isUuid($token), 422);

        return DB::transaction(function () use ($factory, $user, $panel, $formId, $versionId, $token, $answers): SharedFormSubmission {
            $form = SharedForm::query()->where('factory_id', $factory->id)->whereNull('archived_at')->lockForUpdate()->findOrFail($formId);
            $version = $form->versions()->orderByDesc('number')->firstOrFail();
            $roleId = SharedFormAccess::currentRoleId($factory, $user, $panel);
            abort_unless($roleId !== null && $version->target_panel === $panel && in_array($roleId, $version->target_role_ids, true), 403);
            if ($version->id !== $versionId) {
                throw ValidationException::withMessages(['answers' => __('shared_forms.version_changed')]);
            }

            $existing = SharedFormSubmission::query()->where('submitted_by', $user->id)->where('response_token', $token)->first();
            if ($existing !== null) {
                abort_unless($existing->shared_form_version_id === $versionId, 409);

                return $existing;
            }

            return $version->submissions()->create([
                'submitted_by' => $user->id,
                'response_token' => $token,
                'answers' => FormDefinition::answers($answers, $version->definition['fields']),
            ]);
        }, attempts: 3);
    }

    /** @return array{Factory, User, string} */
    private function workspace(): array
    {
        $workspace = SharedFormAccess::workspace();
        abort_if($workspace === null, 403);

        return $workspace;
    }

    /** @return array{Factory, User, string} */
    private function designWorkspace(): array
    {
        abort_unless(SharedFormAccess::canDesign(), 403);

        return $this->workspace();
    }

    private function lockedDesign(int $id, int $revision): SharedForm
    {
        $form = $this->designs()->lockForUpdate()->findOrFail($id);
        abort_if($form->archived_at !== null, 409);
        if ($form->draft_revision !== $revision) {
            throw ValidationException::withMessages(['draft' => __('shared_forms.draft_changed')]);
        }

        return $form;
    }

    private function sameDefinition(array $left, array $right): bool
    {
        // Native MySQL JSON can reorder the keys in objects; field/option order is still significant.
        $normalize = static function (array $data) use (&$normalize): array {
            if (! array_is_list($data)) {
                ksort($data);
            }

            return array_map(fn (mixed $value): mixed => is_array($value) ? $normalize($value) : $value, $data);
        };

        return $normalize($left) === $normalize($right);
    }

    private function validateDraft(Factory $factory, array $draft): array
    {
        $draft = FormDefinition::draft($draft);
        if (array_diff($draft['roles'], array_keys(SharedFormAccess::roleOptions($factory, $draft['panel'])))) {
            throw ValidationException::withMessages(['draft.roles' => __('shared_forms.invalid_audience')]);
        }

        return $draft;
    }
}
