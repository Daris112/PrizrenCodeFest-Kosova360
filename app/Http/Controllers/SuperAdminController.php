<?php

namespace App\Http\Controllers;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\SuperAdminAudit;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $this->authorizeSuperAdmin($request);
        $municipalityCounts = Municipality::query()
            ->leftJoin('users', 'users.municipality_id', '=', 'municipalities.id')
            ->leftJoin('police_reports', function ($join): void {
                $join->on('police_reports.municipality_id', '=', 'municipalities.id')
                    ->whereNotIn('police_reports.status', PoliceReport::INVALID_STATUSES);
            })
            ->select([
                'municipalities.id', 'municipalities.code', 'municipalities.name_sq',
                'municipalities.name_sr', 'municipalities.name_en', 'municipalities.is_active',
            ])
            ->selectRaw('COUNT(DISTINCT users.id) AS users_count')
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.role = ? THEN users.id END) AS municipal_admins_count', ['municipal_admin'])
            ->selectRaw('COUNT(DISTINCT police_reports.id) AS reports_count')
            ->selectRaw('COUNT(DISTINCT CASE WHEN police_reports.report_type = ? THEN police_reports.id END) AS community_reports_count', [PoliceReport::REPORT_TYPE_COMMUNITY])
            ->selectRaw('COUNT(DISTINCT CASE WHEN police_reports.report_type = ? THEN police_reports.id END) AS police_reports_count', [PoliceReport::REPORT_TYPE_POLICE])
            ->groupBy('municipalities.id', 'municipalities.code', 'municipalities.name_sq', 'municipalities.name_sr', 'municipalities.name_en', 'municipalities.is_active')
            ->orderBy('municipalities.name_en')
            ->get();

        $reportTotals = PoliceReport::query()
            ->notInvalidated()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(report_type = ?) AS community', [PoliceReport::REPORT_TYPE_COMMUNITY])
            ->selectRaw('SUM(report_type = ?) AS police', [PoliceReport::REPORT_TYPE_POLICE])
            ->first();

        return view('super-admin.dashboard', [
            'stats' => [
                'users' => User::query()->count(),
                'municipal_admins' => User::query()->where('role', 'municipal_admin')->count(),
                'municipal_staff' => User::query()->where('role', 'municipal_staff')->count(),
                'citizens' => User::query()->where('role', 'citizen')->count(),
                'municipalities' => Municipality::query()->count(),
                'reports' => (int) ($reportTotals->total ?? 0),
                'community_reports' => (int) ($reportTotals->community ?? 0),
                'police_reports' => (int) ($reportTotals->police ?? 0),
            ],
            'municipalities' => $municipalityCounts,
            'audits' => SuperAdminAudit::query()->with(['actor:id,name', 'target:id,name,username,email'])
                ->latest()->limit(12)->get(),
        ]);
    }

    public function users(Request $request): View
    {
        $this->authorizeSuperAdmin($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'role' => ['nullable', Rule::in(['citizen', 'municipal_staff', 'municipal_admin', 'police_staff', 'police_admin', 'volunteer_organizer', 'super_admin'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $users = User::query()->with('municipality')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($search) => $search
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")))
            ->when($filters['municipality'] ?? null, fn ($query, $id) => $query->where('municipality_id', $id))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('super-admin.users', [
            'users' => $users,
            'municipalities' => Municipality::query()->orderBy('name_en')->get(),
            'filters' => $filters,
        ]);
    }

    public function administrators(Request $request): View
    {
        $this->authorizeSuperAdmin($request);
        $filters = $request->validate([
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'administrator_type' => ['nullable', Rule::in(['police_admin', 'municipal_admin'])],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $administrators = User::query()->with('municipality')
            ->whereIn('role', ['police_admin', 'municipal_admin'])
            ->when($filters['municipality'] ?? null, fn ($query, int $id) => $query->where('municipality_id', $id))
            ->when($filters['administrator_type'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('super-admin.administrators', [
            'administrators' => $administrators,
            'municipalities' => Municipality::query()->active()->orderBy('name_en')->get(),
            'filters' => $filters,
        ]);
    }

    public function createAdministrator(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:40', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'administrator_type' => ['required', Rule::in(['police_admin', 'municipal_admin'])],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $administratorType = $data['administrator_type'];
            $administrator = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'preferred_locale' => app()->getLocale(),
            ]);
            $administrator->forceFill([
                'role' => $administratorType,
                'municipality_id' => (int) $data['municipality_id'],
                'is_active' => true,
            ])->save();

            SuperAdminAudit::create([
                'actor_user_id' => $request->user()->id,
                'target_user_id' => $administrator->id,
                'action' => $administratorType.'_created',
                'context' => [
                    'municipality_id' => $administrator->municipality_id,
                    'administrator_type' => $administratorType,
                ],
            ]);
        });

        return back()->with('success', 'Administrator created.');
    }

    public function updateAdministrator(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_unless(in_array($user->role, ['police_admin', 'municipal_admin'], true), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'administrator_type' => ['required', Rule::in(['police_admin', 'municipal_admin'])],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $request, $user): void {
            $before = [
                'role' => $user->role,
                'municipality_id' => $user->municipality_id,
                'is_active' => $user->is_active,
            ];
            $administratorType = $data['administrator_type'];
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $administratorType,
                'municipality_id' => (int) $data['municipality_id'],
                'is_active' => (bool) $data['is_active'],
                ...(! (bool) $data['is_active'] ? ['remember_token' => Str::random(60)] : []),
            ])->save();
            SuperAdminAudit::create([
                'actor_user_id' => $request->user()->id,
                'target_user_id' => $user->id,
                'action' => 'administrator_updated',
                'context' => [
                    'before' => $before,
                    'after' => [
                        'role' => $user->role,
                        'municipality_id' => $user->municipality_id,
                        'is_active' => $user->is_active,
                    ],
                ],
            ]);
        });

        return back()->with('success', 'Administrator account updated.');
    }

    public function sendAdministratorPasswordReset(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_unless(in_array($user->role, ['police_admin', 'municipal_admin'], true), 404);
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            SuperAdminAudit::create([
                'actor_user_id' => $request->user()->id,
                'target_user_id' => $user->id,
                'action' => 'administrator_password_reset_requested',
            ]);
        }

        return back()->with(
            $status === Password::RESET_LINK_SENT ? 'success' : 'error',
            $status === Password::RESET_LINK_SENT
                ? 'A password reset link has been sent to the administrator email address.'
                : 'Unable to send the reset link. Check the configured mail service.',
        );
    }

    public function updateUserStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        abort_if($user->id === $request->user()->id, 403);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $active = (bool) $data['is_active'];

        DB::transaction(function () use ($active, $request, $user): void {
            $user->forceFill([
                'is_active' => $active,
                ...(! $active ? ['remember_token' => Str::random(60)] : []),
            ])->save();
            SuperAdminAudit::create([
                'actor_user_id' => $request->user()->id,
                'target_user_id' => $user->id,
                'action' => $active ? 'user_activated' : 'user_deactivated',
            ]);
        });

        return back()->with('success', 'User account status updated.');
    }

    public function account(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('super-admin.account');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:40', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);

        $changes = ['name' => $data['name'], 'username' => $data['username'], 'email' => $data['email']];
        if (! empty($data['password'])) {
            $changes['password'] = $data['password'];
            $changes['remember_token'] = Str::random(60);
        }
        $user->forceFill($changes)->save();
        SuperAdminAudit::create([
            'actor_user_id' => $user->id,
            'target_user_id' => $user->id,
            'action' => 'super_admin_account_updated',
            'context' => ['password_changed' => ! empty($data['password'])],
        ]);
        $request->session()->regenerate();

        return back()->with('success', 'Account settings updated.');
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'super_admin', 403);
    }
}
