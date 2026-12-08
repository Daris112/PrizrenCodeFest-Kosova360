<?php

namespace App\Http\Controllers;

use App\Support\SupportedLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class LanguageController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(SupportedLocale::contains($locale), 404);

        $request->session()->put('locale', $locale);

        if ($user = $request->user()) {
            if (Schema::hasColumn('users', 'preferred_locale')) {
                $user->forceFill(['preferred_locale' => $locale])->save();
            }
        }

        $returnPath = $request->query('return', '/');

        if (is_string($returnPath) && Route::has($returnPath)) {
            return redirect()->route($returnPath);
        }

        $path = is_string($returnPath) ? parse_url($returnPath, PHP_URL_PATH) : null;

        if (
            ! is_string($path)
            || ! str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, '\\')
            || parse_url($returnPath, PHP_URL_HOST) !== null
            || parse_url($returnPath, PHP_URL_SCHEME) !== null
        ) {
            return redirect()->route('home');
        }

        return redirect()->to($returnPath);
    }
}
