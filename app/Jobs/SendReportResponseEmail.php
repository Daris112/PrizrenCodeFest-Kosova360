<?php

namespace App\Jobs;

use App\Mail\ReportResponseEmail;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Models\User;
use App\Support\SupportedLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class SendReportResponseEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public function __construct(public int $deliveryId)
    {
        $this->onConnection('database');
    }

    public function handle(): void
    {
        $delivery = DB::table('report_response_email_deliveries')->where('id', $this->deliveryId)->first();

        if ($delivery === null || in_array($delivery->status, ['sent', 'failed', 'skipped'], true)) {
            return;
        }

        $update = PoliceReportUpdate::query()
            ->with(['policeReport.user'])
            ->find($delivery->police_report_update_id);
        $report = $update?->policeReport;
        $recipient = $report?->user;

        if (! $update || ! $report || ! $recipient || (int) $recipient->id !== (int) $delivery->recipient_user_id) {
            $this->markFailed('recipient_unavailable');

            return;
        }

        if (! $this->hasValidEmail($recipient)) {
            $this->markFailed('recipient_unavailable');

            return;
        }

        if (! $recipient->receivesReportResponseEmail()) {
            $this->markSkipped('preference_disabled');

            return;
        }

        if (! config('mail.report_response_delivery_enabled')) {
            $this->markFailed('mailer_not_configured');

            return;
        }

        $language = SupportedLocale::contains($delivery->language) ? $delivery->language : 'en';
        $url = $report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
            ? route('community.reports.show', ['report' => $report->reference])
            : route('police.reports.show', ['report' => $report->reference]);

        DB::table('report_response_email_deliveries')->where('id', $this->deliveryId)->update([
            'status' => 'sending',
            'attempts' => DB::raw('attempts + 1'),
            'last_error' => null,
            'updated_at' => now(),
        ]);

        try {
            Mail::to($recipient->email)->send(new ReportResponseEmail($url, $language));
        } catch (Throwable) {
            throw new RuntimeException('Report response email delivery failed.');
        }

        DB::table('report_response_email_deliveries')->where('id', $this->deliveryId)->update([
            'status' => 'sent',
            'sent_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->markFailed('delivery_failed');
    }

    private function hasValidEmail(User $user): bool
    {
        return is_string($user->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function markFailed(string $reason): void
    {
        DB::table('report_response_email_deliveries')->where('id', $this->deliveryId)->update([
            'status' => 'failed',
            'last_error' => $reason,
            'failed_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function markSkipped(string $reason): void
    {
        DB::table('report_response_email_deliveries')->where('id', $this->deliveryId)->update([
            'status' => 'skipped',
            'last_error' => $reason,
            'updated_at' => now(),
        ]);
    }
}
