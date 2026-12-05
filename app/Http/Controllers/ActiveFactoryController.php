<?php

namespace App\Http\Controllers;

use App\Models\Factory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActiveFactoryController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Factory $factory): RedirectResponse
    {
        abort_unless(config('factories.enabled'), 404);

        $user = $request->user();
        abort_unless($user instanceof User && $user->canAccessPanel(Filament::getPanel('admin')), 403);

        $user->rememberFactory($factory);
        $request->session()->put('admin_overview.prefer_factory.'.$user->getAuthIdentifier(), true);

        return redirect()->route('filament.admin.pages.dashboard');
    }
}
