<?php

namespace App\Http\Controllers;

use App\Models\ActivityAttendance;
use App\Models\CivicReward;
use App\Models\CivicRewardPointRule;
use App\Models\CivicRewardRedemption;
use App\Models\CivicRewardTransaction;
use App\Models\ContentTranslation;
use App\Services\CivicRewardsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CivicRewardsController extends Controller
{
    public function index(Request $request, CivicRewardsService $rewards): View
    {
        abort_unless($request->user()->role === 'citizen', 403);
        $user = $request->user();
        $summary = $rewards->impactSummary($user);
        $balance = $summary['balance'];
        $availablePoints = $balance - (int) CivicRewardRedemption::query()->where('user_id', $user->id)->where('status', 'pending')->sum('points_cost');
        $transactions = CivicRewardTransaction::query()->where('user_id', $user->id)->latest('created_at')->paginate(10);
        $attendanceIds = $transactions->getCollection()->where('source_type', ActivityAttendance::class)->pluck('source_id')->filter()->unique()->values();
        $activitiesByAttendance = ActivityAttendance::query()
            ->whereIn('id', $attendanceIds)
            ->whereHas('registration', fn ($query) => $query->where('user_id', $user->id))
            ->with('registration.activity:id,title,slug')
            ->get()->keyBy('id');
        $transactions->getCollection()->each(function (CivicRewardTransaction $transaction) use ($activitiesByAttendance): void {
            $transaction->setAttribute('related_activity', $activitiesByAttendance->get($transaction->source_id)?->registration?->activity);
        });

        $rewardLocale = app()->getLocale();
        $availableRewards = CivicReward::query()
            ->where(fn ($scope) => $scope->whereNull('municipality_id')->orWhere('municipality_id', $user->municipality_id))
            ->where(fn ($catalogue) => $catalogue->where('is_active', true)->orWhere('eligibility_conditions->fulfillment_state', 'awaiting_partner'))
            ->withCount(['redemptions as reserved_count' => fn ($query) => $query->whereIn('status', ['pending', 'approved'])])->get();

        if ($rewardLocale !== 'en') {
            foreach ($availableRewards as $availableReward) {
                $sourceFields = [
                    'name' => $availableReward->name,
                    'description' => $availableReward->description,
                    'redemption_instructions' => $availableReward->redemption_instructions,
                ];
                $translations = ContentTranslation::query()
                    ->where('content_type', 'civic_reward')
                    ->where('content_id', $availableReward->id)
                    ->where('target_locale', $rewardLocale)
                    ->whereIn('status', ['approved', 'needs_review'])
                    ->whereIn('field', array_keys($sourceFields))
                    ->get()
                    ->keyBy('field');

                foreach ($sourceFields as $field => $sourceText) {
                    $translation = $translations->get($field);
                    if ($translation && hash_equals($translation->source_hash, hash('sha256', (string) $sourceText))) {
                        $availableReward->setAttribute('display_'.$field, $translation->translated_text ?: $translation->generated_translation);
                        if ($translation->status === 'needs_review') {
                            $availableReward->setAttribute('display_translation_needs_review', true);
                        }
                    }
                }
            }
        }

        return view('civic-rewards.impact', [
            'balance' => $balance, 'availablePoints' => $availablePoints, 'canRedeem' => $user->municipality_id !== null,
            'level' => $summary['level'], 'nextLevel' => $summary['nextLevel'], 'progress' => $summary['progress'],
            'pointsToNext' => $summary['pointsToNext'],
            'levels' => $summary['levels'],
            'pointRules' => CivicRewardPointRule::query()->orderBy('id')->get(),
            'transactions' => $transactions,
            'achievements' => $summary['achievements'],
            'stats' => $summary['stats'],
            'rewards' => $availableRewards,
            'redemptions' => CivicRewardRedemption::query()->where('user_id', $user->id)->with('reward')->latest('requested_at')->get(),
        ]);
    }

    public function redeem(Request $request, CivicReward $reward, CivicRewardsService $rewards): RedirectResponse
    {
        abort_unless($request->user()->role === 'citizen', 403);
        $data = $request->validate(['request_key' => ['required', 'uuid']]);
        $rewards->requestRedemption($request->user(), $reward, $data['request_key']);

        return back()->with('success', __('civic_rewards.request_submitted'));
    }

    public function image(Request $request, CivicReward $reward): StreamedResponse
    {
        $viewer = $request->user();
        $isVisibleToCitizen = $viewer->role === 'citizen'
            && ($reward->municipality_id === null || $reward->municipality_id === $viewer->municipality_id);
        $isVisibleToAdministrator = $viewer->role === 'super_admin'
            || ($viewer->role === 'municipal_admin' && $viewer->municipality_id !== null && $reward->municipality_id === $viewer->municipality_id);
        abort_unless(($isVisibleToCitizen || $isVisibleToAdministrator) && $reward->image_path, 404);

        return Storage::disk('local')->response($reward->image_path);
    }
}
