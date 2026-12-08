<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Municipality;
use App\Models\User;
use App\Support\SupportedLocale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $identifier = trim($request->validated('email'));
        $user = User::query()->where('email', $identifier)->orWhere('username', $identifier)->first();

        if (! $user || ! $user->is_active || ! Hash::check($request->validated('password'), $user->password)) {
            return back()
                ->withErrors(['email' => __('police.auth.invalid_credentials')])
                ->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();

        if ($user->role === 'super_admin') {
            $request->session()->forget('url.intended');

            return redirect()->route('super-admin.dashboard');
        }

        if ($user->role === 'citizen') {
            $request->session()->forget('url.intended');

            return redirect()->route('home');
        }

        $defaultRoute = match ($user->role) {
            'municipal_admin', 'municipal_staff' => route('municipal.dashboard'),
            'police_admin' => route('police.admin.dashboard'),
            'police_staff' => route('police.staff.reports.index'),
            'volunteer_organizer' => route('volunteering.organizer'),
            default => route('police.reports.index'),
        };

        return redirect()->intended($defaultRoute);
    }

    public function registerForm(): View
    {
        return view('auth.register', [
            'municipalities' => $this->activeMunicipalities(),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => Hash::make($request->validated('password')),
                'preferred_locale' => app()->getLocale(),
            ]);

            $user->forceFill([
                'municipality_id' => (int) $request->validated('municipality_id'),
                'role' => 'citizen',
            ])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    private function activeMunicipalities(): Collection
    {
        $nameColumn = SupportedLocale::localizedNameColumn('municipalities', app()->getLocale());

        return Municipality::query()->active()->orderBy($nameColumn)->get();
    }

    public function logout(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home');
    }
}
