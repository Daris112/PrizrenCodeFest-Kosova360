<?php

namespace App\Services;

use App\Jobs\SendReportResponseEmail;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Support\SupportedLocale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReportResponseEmailService
{
    public function queueFor(PoliceReportUpdate $response): void
    {
        $deliveryId = null;

        try {
            $response->loadMissing('policeReport.user');
            $report = $response->policeReport;
            $recipient = $report?->user;

            if (! $report || ! $recipient || $response->is_internal || $response->new_status === null
                || ! in_array($report->report_type, [PoliceReport::REPORT_TYPE_POLICE, PoliceReport::REPORT_TYPE_COMMUNITY], true)) {
                return;
            }

            $language = SupportedLocale::contains($recipient->preferred_locale)
                ? $recipient->preferred_locale
                : 'en';
            $hasValidEmail = is_string($recipient->email)
                && filter_var($recipient->email, FILTER_VALIDATE_EMAIL) !== false;
            $mailConfigured = (bool) config('mail.report_response_delivery_enabled');
            $preferenceEnabled = $recipient->receivesReportResponseEmail();
            $status = ! $preferenceEnabled
                ? 'skipped'
                : ((! $hasValidEmail || ! $mailConfigured) ? 'failed' : 'queued');
            $failure = ! $preferenceEnabled
                ? 'preference_disabled'
                : ((! $hasValidEmail ? 'recipient_unavailable' : (! $mailConfigured ? 'mailer_not_configured' : null)));
            $now = now();
            $inserted = DB::table('report_response_email_deliveries')->insertOrIgnore([
                'police_report_update_id' => $response->id,
                'recipient_user_id' => $recipient->id,
                'report_type' => $report->report_type,
                'notification_type' => 'report_response',
                'language' => $language,
                'status' => $status,
                'attempts' => 0,
                'last_error' => $failure,
                'failed_at' => $status === 'failed' ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($inserted === 0 || $status !== 'queued') {
                return;
            }

            $deliveryId = DB::table('report_response_email_deliveries')
                ->where('police_report_update_id', $response->id)
                ->value('id');

            SendReportResponseEmail::dispatch((int) $deliveryId);
        } catch (Throwable) {
            try {
                if ($deliveryId !== null) {
                    DB::table('report_response_email_deliveries')->where('id', $deliveryId)->update([
                        'status' => 'failed',
                        'last_error' => 'queue_unavailable',
                        'failed_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } catch (Throwable) {
                Log::warning('A failed report response email state could not be recorded.', [
                    'report_update_id' => $response->id,
                ]);
            }

            Log::warning('A report response email could not be queued.', [
                'report_update_id' => $response->id,
            ]);
        }
    }
}
