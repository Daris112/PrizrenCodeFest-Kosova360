<?php

namespace App\Jobs;

use App\Models\PoliceReport;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\DuplicateDetectionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class DetectCommunityReportDuplicates implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 90;

    /** @var array<int, int> */
    public array $backoff = [20, 90];

    public int $uniqueFor = 900;

    public function __construct(public int $reportId)
    {
        $this->onConnection('database');
    }

    public function uniqueId(): string
    {
        return 'community-report-duplicate-detection:'.$this->reportId;
    }

    public function handle(DuplicateDetectionService $detection, AiExecutionIdentityRegistry $identities): void
    {
        $identities->withinDuplicateDetectionJob($this, function () use ($detection): void {
            $report = PoliceReport::query()->whereKey($this->reportId)
                ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)->first();
            if ($report) {
                $detection->detect($report);
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Community duplicate detection job failed.', [
            'report_id' => $this->reportId,
            'exception' => $exception === null ? null : $exception::class,
        ]);
    }
}
