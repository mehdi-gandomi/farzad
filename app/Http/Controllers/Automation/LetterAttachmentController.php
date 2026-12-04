<?php

namespace App\Http\Controllers\Automation;

use App\Models\AutomationLetter;
use App\Models\User;
use App\Policies\AutomationLetterPolicy;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterAttachmentController
{
    public function __invoke(string $tenant, AutomationLetter $letter, int $attachment, AutomationLetterPolicy $policy): StreamedResponse
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User && $policy->view($user, $letter), 404);
        $path = array_values($letter->attachment_paths ?? [])[$attachment] ?? null;
        abort_unless($path !== null && Storage::disk('automation-private')->exists($path), 404);

        return Storage::disk('automation-private')->download($path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}
