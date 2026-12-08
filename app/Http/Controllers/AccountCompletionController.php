<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteMunicipalityRequest;
use App\Models\Municipality;
use App\Models\User;
use App\Support\SupportedLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountCompletionController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->role === 'citizen' && $request->user()->municipality_id === null, 404);

        $nameColumn = SupportedLocale::localizedNameColumn('municipalities', app()->getLocale());

        return view('auth.complete-municipality', [
            'municipalities' => Municipality::query()->active()->orderBy($nameColumn)->get(),
        ]);
    }

    public function update(CompleteMunicipalityRequest $request): RedirectResponse
    {
        $updated = User::query()
            ->whereKey($request->user()->id)
            ->where('role', 'citizen')
            ->whereNull('municipality_id')
            ->update(['municipality_id' => (int) $request->validated('municipality_id')]);

        abort_unless($updated === 1, 409);

        return redirect()->route('home')->with('success', __('police.auth.municipality_saved'));
    }
}
