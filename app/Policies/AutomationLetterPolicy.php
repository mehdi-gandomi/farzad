<?php

namespace App\Policies;

use App\Models\AutomationLetter;
use App\Models\User;
use App\Services\Automation\AutomationAccess;

class AutomationLetterPolicy
{
    public function viewAny(User $user): bool
    {
        $factory = AutomationAccess::currentFactory();

        return $factory !== null && AutomationAccess::allows($user, $factory);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, AutomationLetter $letter): bool
    {
        $factory = AutomationAccess::currentFactory();

        return $factory !== null
            && AutomationAccess::visibleLetters(AutomationLetter::query(), $user, $factory)->whereKey($letter)->exists();
    }

    public function update(User $user, AutomationLetter $letter): bool
    {
        return $this->viewAny($user) && $letter->factory_id === AutomationAccess::currentFactory()?->id
            && $letter->author_id === $user->id && $letter->status === AutomationLetter::DRAFT;
    }

    public function process(User $user, AutomationLetter $letter): bool
    {
        return $this->viewAny($user) && $letter->factory_id === AutomationAccess::currentFactory()?->id
            && $letter->assignee_id === $user->id && $letter->status === AutomationLetter::REGISTERED;
    }

    public function delete(User $user, AutomationLetter $letter): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
