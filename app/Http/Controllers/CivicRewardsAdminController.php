<?php

namespace App\Http\Controllers;

use App\Models\CivicReward;
use App\Models\CivicRewardLevel;
use App\Models\CivicRewardPointRule;
use App\Models\CivicRewardRedemption;
use App\Models\CivicRewardTransaction;
use App\Models\Municipality;
use App\Models\User;
use App\Services\CivicRewardsService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CivicRewardsAdminController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['municipal_admin', 'super_admin'], true), 403);
        abort_unless($actor->role === 'super_admin' || $actor->municipality_id !== null, 403);
        $isSuperAdmin = $actor->role === 'super_admin';
        $municipalityId = $isSuperAdmin ? null : $actor->municipality_id;
        $redemptions = CivicRewardRedemption::query()->when(! $isSuperAdmin, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->when($isSuperAdmin, fn ($q) => $q->whereRaw('1 = 0'))
            ->with(['user:id,name', 'reward:id,name'])->latest('requested_at')->paginate(20);
        $transactions = CivicRewardTransaction::query()->when(! $isSuperAdmin, fn ($q) => $q->where('municipality_id', $municipalityId))
            ->when($isSuperAdmin, fn ($q) => $q->whereRaw('1 = 0'))
            ->with('user:id,name')->latest('created_at')->limit(100)->get();
        $aggregateStats = $isSuperAdmin ? CivicRewardTransaction::query()
            ->selectRaw('contribution_type, COUNT(*) as transaction_count, SUM(points) as point_total')
            ->groupBy('contribution_type')->orderBy('contribution_type')->get() : collect();
        $aggregateStats = $isSuperAdmin ? CivicRewardTransaction::query()
            ->selectRaw('contribution_type, COUNT(*) as transaction_count, SUM(points) as point_total')
            ->groupBy('contribution_type')->orderBy('contribution_type')->get() : collect();

        return view('civic-rewards.admin', [
            'rewards' => CivicReward::query()
                ->when($isSuperAdmin, fn ($q) => $q->whereNull('municipality_id'))
                ->when(! $isSuperAdmin, fn ($q) => $q->where('municipality_id', $municipalityId))
                ->latest()->get(),
            'redemptions' => $redemptions, 'transactions' => $transactions,
            'rules' => CivicRewardPointRule::query()->get(), 'levels' => CivicRewardLevel::query()->orderBy('sort_order')->get(),
            'municipalities' => $isSuperAdmin ? Municipality::query()->where('is_active', true)->orderBy('name_en')->get() : collect(),
            'municipalityId' => $municipalityId, 'isSuperAdmin' => $isSuperAdmin, 'aggregateStats' => $aggregateStats,
            'aggregateTransactionCount' => $isSuperAdmin ? CivicRewardTransaction::query()->count() : null,
            'aggregatePendingRedemptions' => $isSuperAdmin ? CivicRewardRedemption::query()->where('status', 'pending')->count() : null,
        ]);
    }

    public function storeReward(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['municipal_admin', 'super_admin'], true), 403);
        $municipalityId = $actor->role === 'super_admin'
            ? (is_numeric($request->input('municipality_id')) ? (int) $request->input('municipality_id') : null)
            : $actor->municipality_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140', $this->uniqueRewardNameRule($municipalityId)], 'description' => ['required', 'string', 'max:4000'],
            'points_required' => ['required', 'integer', 'min:1'], 'quantity_available' => ['nullable', 'integer', 'min:0'],
            'minimum_verified_contributions' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'redemption_instructions' => ['nullable', 'string', 'max:2000'], 'icon' => ['required', Rule::in(['file-text', 'heart-handshake', 'sparkles', 'calendar', 'globe', 'check'])],
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'], 'is_active' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        CivicReward::query()->create([
            'name' => trim($data['name']), 'description' => $data['description'], 'points_required' => $data['points_required'],
            'icon' => $data['icon'], 'quantity_available' => $data['quantity_available'] ?? null, 'eligibility_conditions' => isset($data['minimum_verified_contributions']) ? ['minimum_verified_contributions' => $data['minimum_verified_contributions']] : null,
            'image_path' => $request->file('image')?->store('civic-rewards', 'local'),
            'redemption_instructions' => $data['redemption_instructions'] ?? null, 'municipality_id' => $actor->role === 'super_admin' ? ($data['municipality_id'] ?? null) : $actor->municipality_id,
            'is_active' => (bool) $data['is_active'], 'created_by_user_id' => $actor->id, 'updated_by_user_id' => $actor->id,
        ]);

        return back()->with('success', 'Reward catalogue entry created.');
    }

    public function updateConfiguration(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'super_admin', 403);
        $data = $request->validate([
            'points' => ['required', 'array'], 'points.*' => ['required', 'integer', 'min:0', 'max:1000'],
            'levels' => ['required', 'array'], 'levels.*' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        DB::transaction(function () use ($data, $request): void {
            foreach ($data['points'] as $id => $points) {
                CivicRewardPointRule::query()->lockForUpdate()->findOrFail($id)->update(['points' => $points, 'updated_by_user_id' => $request->user()->id]);
            }
            $levelThresholds = [];
            foreach ($data['levels'] as $id => $minimumPoints) {
                $level = CivicRewardLevel::query()->lockForUpdate()->findOrFail($id);
                $level->update(['minimum_points' => $minimumPoints, 'updated_by_user_id' => $request->user()->id]);
                $levelThresholds[$level->sort_order] = $minimumPoints;
            }
            ksort($levelThresholds);
            $orderedThresholds = array_values($levelThresholds);
            $isStrictlyIncreasing = true;
            foreach ($orderedThresholds as $index => $threshold) {
                if ($index > 0 && $threshold <= $orderedThresholds[$index - 1]) {
                    $isStrictlyIncreasing = false;
                }
            }
            if (($orderedThresholds[0] ?? null) !== 0 || ! $isStrictlyIncreasing) {
                throw ValidationException::withMessages(['levels' => 'Level thresholds must increase in order and the first level must start at zero.']);
            }
        });

        return back()->with('success', 'Point values and level thresholds updated.');
    }

    public function review(Request $request, CivicRewardRedemption $redemption, CivicRewardsService $rewards): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approved,rejected'], 'reason' => ['required', 'string', 'max:1000']]);
        $rewards->reviewRedemption($redemption, $request->user(), $data['decision'], $data['reason']);

        return back()->with('success', 'Redemption decision recorded.');
    }

    public function fulfill(Request $request, CivicRewardRedemption $redemption, CivicRewardsService $rewards): RedirectResponse
    {
        $rewards->fulfillRedemption($redemption, $request->user());

        return back()->with('success', 'Reward fulfilment recorded.');
    }

    public function updateReward(Request $request, CivicReward $reward): RedirectResponse
    {
        $actor = $request->user();
        abort_unless(in_array($actor->role, ['municipal_admin', 'super_admin'], true), 403);
        abort_unless(($actor->role === 'super_admin' && $reward->municipality_id === null)
            || ($actor->role === 'municipal_admin' && $reward->municipality_id === $actor->municipality_id), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140', $this->uniqueRewardNameRule($reward->municipality_id, $reward->id)], 'description' => ['required', 'string', 'max:4000'],
            'points_required' => ['required', 'integer', 'min:1'], 'quantity_available' => ['nullable', 'integer', 'min:0'],
            'minimum_verified_contributions' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'redemption_instructions' => ['nullable', 'string', 'max:2000'], 'is_active' => ['required', 'boolean'],
            'icon' => ['required', Rule::in(['file-text', 'heart-handshake', 'sparkles', 'calendar', 'globe', 'check'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $replacedImagePath = $request->file('image')?->store('civic-rewards', 'local');
        $previousImagePath = $reward->image_path;
        $reward->update([
            'name' => trim($data['name']), 'description' => $data['description'], 'icon' => $data['icon'], 'points_required' => $data['points_required'],
            'quantity_available' => $data['quantity_available'] ?? null,
            'eligibility_conditions' => isset($data['minimum_verified_contributions']) ? ['minimum_verified_contributions' => $data['minimum_verified_contributions']] : null,
            'redemption_instructions' => $data['redemption_instructions'] ?? null, 'is_active' => (bool) $data['is_active'],
            'image_path' => $replacedImagePath ?? $previousImagePath,
            'updated_by_user_id' => $actor->id,
        ]);
        if ($replacedImagePath && $previousImagePath) {
            Storage::disk('local')->delete($previousImagePath);
        }

        return back()->with('success', 'Reward entry updated.');
    }

    private function uniqueRewardNameRule(?int $municipalityId, ?int $ignoreId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($municipalityId, $ignoreId): void {
            $query = CivicReward::query()
                ->when($municipalityId === null, fn ($rewards) => $rewards->whereNull('municipality_id'), fn ($rewards) => $rewards->where('municipality_id', $municipalityId))
                ->when($ignoreId !== null, fn ($rewards) => $rewards->where('id', '!=', $ignoreId));

            $normalizedName = mb_strtolower(trim((string) $value));
            $duplicateExists = $query->get(['name'])->contains(
                fn (CivicReward $reward): bool => mb_strtolower(trim($reward->name)) === $normalizedName,
            );

            if ($duplicateExists) {
                $fail(__('validation.unique', ['attribute' => __('civic_rewards.admin.reward_name')]));
            }
        };
    }

    public function adjust(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role === 'municipal_admin' && $actor->municipality_id !== null, 403);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'points' => ['required', 'integer', 'not_in:0', 'between:-10000,10000'], 'reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($data, $actor): void {
            $citizen = User::query()->whereKey($data['user_id'])->lockForUpdate()->where('role', 'citizen')->firstOrFail();
            abort_unless($citizen->municipality_id === $actor->municipality_id, 404);
            CivicRewardTransaction::query()->create([
                'user_id' => $citizen->id, 'municipality_id' => $citizen->municipality_id, 'points' => $data['points'],
                'contribution_type' => 'admin_adjustment', 'source_type' => User::class, 'source_id' => $citizen->id,
                'reason' => $data['reason'], 'actor_user_id' => $actor->id,
                'idempotency_reference' => 'admin_adjustment:'.Str::uuid(), 'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Audited points adjustment recorded.');
    }
}
