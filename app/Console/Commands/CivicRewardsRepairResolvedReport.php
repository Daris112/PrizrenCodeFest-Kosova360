<?php

namespace App\Console\Commands;

use App\Models\CivicRewardPointRule;
use App\Models\CivicRewardTransaction;
use App\Models\PoliceReport;
use App\Services\CivicRewardsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('civic-rewards:repair-resolved-report {reference : The exact community report reference} {--apply : Write a missing eligible resolution award}')]
#[Description('Inspect or explicitly repair one eligible community report resolution award.')]
class CivicRewardsRepairResolvedReport extends Command
{
    public function handle(CivicRewardsService $rewards): int
    {
        $report = PoliceReport::query()->where('reference', $this->argument('reference'))->first();
        if (! $report) {
            $this->error('No community report was found for that reference.');

            return self::FAILURE;
        }

        if (! $rewards->isEligibleForCommunityIssueResolution($report)) {
            $this->error('The report is not currently eligible for a resolution award.');

            return self::FAILURE;
        }

        $rule = CivicRewardPointRule::query()->where('contribution_type', 'community_issue_resolved')->first();
        if (! $rule || ! $rule->is_active || $rule->points !== 15) {
            $this->error('The active community issue resolution rule is not configured for 15 points. No change was made.');

            return self::FAILURE;
        }

        $reference = 'community_issue_resolved:'.PoliceReport::class.':'.$report->id;
        $alreadyExists = CivicRewardTransaction::query()->where('idempotency_reference', $reference)->exists();
        if (! $this->option('apply')) {
            $this->info($alreadyExists
                ? 'Eligible report; a resolution ledger entry already exists. No change was made.'
                : 'Eligible report; the 15-point resolution ledger entry is missing. Re-run with --apply to repair this report only.');

            return self::SUCCESS;
        }

        $user = $report->user;
        if (! $user) {
            $this->error('The reporting user no longer exists. No change was made.');

            return self::FAILURE;
        }

        $balanceBefore = $rewards->balance($user);
        $rewards->reconcileCommunityIssueResolution($report);
        $balanceAfter = $rewards->balance($user->fresh());

        $this->info($balanceAfter > $balanceBefore
            ? 'Resolution reward reconciled; the citizen balance increased by '.($balanceAfter - $balanceBefore).' points.'
            : 'Resolution reward reconciled idempotently; no additional points were added.');

        return self::SUCCESS;
    }
}
