<?php

namespace App\Services\Automation;

use App\Models\AutomationLetter;
use App\Models\Factory;
use App\Models\User;
use App\Policies\AutomationLetterPolicy;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use STS\FilamentImpersonate\Facades\Impersonation;

class LetterWorkflow
{
    public function __construct(private AutomationLetterPolicy $policy) {}

    public static function uploadDirectory(Factory $factory, User $author): string
    {
        return 'automation/'.$factory->id.'/'.$author->id;
    }

    public function createDraft(array $data): AutomationLetter
    {
        [$factory, $actor] = $this->context();
        abort_unless($this->policy->create($actor), 403);

        return DB::transaction(function () use ($data, $factory, $actor): AutomationLetter {
            $letter = new AutomationLetter($this->draftData($data, $factory, $actor));
            $letter->forceFill(['factory_id' => $factory->id, 'author_id' => $actor->id, 'status' => AutomationLetter::DRAFT])->save();
            $this->event($letter, $actor, 'draft_created');

            return $letter;
        });
    }

    public function updateDraft(AutomationLetter $provided, array $data): AutomationLetter
    {
        [$factory, $actor] = $this->context();

        return DB::transaction(function () use ($provided, $data, $factory, $actor): AutomationLetter {
            $letter = $this->lockedLetter($factory, $provided);
            abort_unless($this->policy->update($actor, $letter), 403);
            $letter->update($this->draftData($data, $factory, $actor));
            if ($letter->wasChanged()) {
                $this->event($letter, $actor, 'draft_updated');
            }

            return $letter;
        }, attempts: 3);
    }

    public function register(AutomationLetter $provided, int $recipientId, ?string $note): void
    {
        [$factory, $actor] = $this->context();
        DB::transaction(function () use ($provided, $recipientId, $note, $factory, $actor): void {
            // All registrations for one factory share this lock; archive never deletes registry rows.
            Factory::query()->lockForUpdate()->findOrFail($factory->id);
            $letter = $this->lockedLetter($factory, $provided);
            abort_unless($this->policy->update($actor, $letter), 403);
            $recipient = $this->recipient($factory, $recipientId);
            // A locking read avoids MySQL's repeatable-read snapshot after waiting on another registration.
            $serial = AutomationLetter::where('factory_id', $factory->id)->whereNotNull('registry_serial')
                ->orderByDesc('registry_serial')->lockForUpdate()->first(['registry_serial'])?->registry_serial;
            $letter->forceFill([
                'registry_serial' => (int) $serial + 1,
                'status' => AutomationLetter::REGISTERED,
                'registered_at' => now(),
                'assignee_id' => $recipient->id,
            ])->save();
            $this->event($letter, $actor, 'registered', $recipient, $note);
            $this->notify($recipient);
        }, attempts: 3);
    }

    public function forward(AutomationLetter $provided, int $recipientId, ?string $note): void
    {
        [$factory, $actor] = $this->context();
        DB::transaction(function () use ($provided, $recipientId, $note, $factory, $actor): void {
            $letter = $this->lockedLetter($factory, $provided);
            abort_unless($this->policy->process($actor, $letter), 403);
            $recipient = $this->recipient($factory, $recipientId);
            if ($recipient->id === $actor->id) {
                throw ValidationException::withMessages(['recipient_id' => __('automation.same_recipient')]);
            }
            $letter->forceFill(['assignee_id' => $recipient->id, 'read_at' => null])->save();
            $this->event($letter, $actor, 'forwarded', $recipient, $note);
            $this->notify($recipient);
        }, attempts: 3);
    }

    public function markRead(AutomationLetter $provided): void
    {
        [$factory, $actor] = $this->context();
        DB::transaction(function () use ($provided, $factory, $actor): void {
            $letter = $this->lockedLetter($factory, $provided);
            abort_unless($this->policy->process($actor, $letter), 403);
            if ($letter->read_at === null) {
                $letter->forceFill(['read_at' => now()])->save();
                $this->event($letter, $actor, 'read');
            }
        }, attempts: 3);
    }

    public function archive(AutomationLetter $provided, string $note): void
    {
        [$factory, $actor] = $this->context();
        if (blank(trim($note))) {
            throw ValidationException::withMessages(['note' => __('automation.note_required')]);
        }
        DB::transaction(function () use ($provided, $note, $factory, $actor): void {
            $letter = $this->lockedLetter($factory, $provided);
            abort_unless($this->policy->process($actor, $letter), 403);
            $letter->forceFill(['status' => AutomationLetter::ARCHIVED, 'archived_at' => now()])->save();
            $this->event($letter, $actor, 'archived', note: $note);
        }, attempts: 3);
    }

    private function draftData(array $data, Factory $factory, User $actor): array
    {
        $prefix = self::uploadDirectory($factory, $actor).'/';
        foreach ($data['attachment_paths'] ?? [] as $path) {
            abort_unless(is_string($path) && str_starts_with($path, $prefix)
                && preg_match('/^[a-zA-Z0-9._-]+$/D', substr($path, strlen($prefix)))
                && ! in_array(substr($path, strlen($prefix)), ['.', '..'], true), 422);
        }

        return $data;
    }

    private function context(): array
    {
        $factory = AutomationAccess::currentFactory();
        $actor = Filament::auth()->user();
        abort_unless($factory !== null && $actor instanceof User && ! Impersonation::isImpersonating()
            && AutomationAccess::allows($actor, $factory), 403);

        return [$factory, $actor];
    }

    private function lockedLetter(Factory $factory, AutomationLetter $letter): AutomationLetter
    {
        return AutomationLetter::where('factory_id', $factory->id)->lockForUpdate()->findOrFail($letter->getKey());
    }

    private function recipient(Factory $factory, int $recipientId): User
    {
        $recipient = AutomationAccess::eligibleUsers($factory)->find($recipientId);
        if (! $recipient) {
            throw ValidationException::withMessages(['recipient_id' => __('automation.invalid_recipient')]);
        }

        return $recipient;
    }

    private function event(AutomationLetter $letter, User $actor, string $type, ?User $recipient = null, ?string $note = null): void
    {
        $letter->events()->create([
            'actor_id' => $actor->id, 'recipient_id' => $recipient?->id,
            'type' => $type, 'note' => $note, 'created_at' => now(),
        ]);
    }

    private function notify(User $recipient): void
    {
        // Keep subjects and contents out of the notification payload.
        Notification::make()->title(__('automation.new_letter'))->sendToDatabase($recipient);
    }
}
