<?php

namespace Tests\Feature;

use App\Jobs\SendReportResponseEmail;
use App\Mail\ReportResponseEmail;
use App\Models\CommunityCategory;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Models\User;
use App\Services\ReportResponseEmailService;
use Database\Seeders\CommunityReferenceSeeder;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ReportResponseEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
        app(CommunityReferenceSeeder::class)->run();
        config([
            'app.url' => 'https://police-connect.test',
            'mail.default' => 'smtp',
            'mail.report_response_delivery_enabled' => true,
        ]);
    }

    public function test_police_and_community_responses_queue_once_and_repeated_status_requests_do_not_duplicate(): void
    {
        Queue::fake();
        $municipality = $this->municipality();
        $owner = $this->citizen();
        $policeStaff = $this->userWithRole('police_staff');
        $policeReport = $this->policeReport($owner, $municipality, $policeStaff);
        $municipalStaff = $this->userWithRole('municipal_staff', $municipality);
        $communityReport = $this->communityReport($owner, $municipality);

        $this->actingAs($policeStaff)
            ->patch(route('police.staff.reports.status', ['report' => $policeReport->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => '',
            ])
            ->assertSessionHasErrors('description');
        $this->actingAs($municipalStaff)
            ->patch(route('community.staff.reports.status', $communityReport), [
                'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
                'description' => '',
            ])
            ->assertSessionHasErrors('description');

        $this->actingAs($policeStaff)
            ->patch(route('police.staff.reports.status', ['report' => $policeReport->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'The report has been received for review.',
            ])
            ->assertRedirect();
        $this->actingAs($municipalStaff)
            ->patch(route('community.staff.reports.status', $communityReport), [
                'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
                'description' => 'The municipal team has received the report.',
            ])
            ->assertRedirect();

        Queue::assertPushedTimes(SendReportResponseEmail::class, 2);
        $this->assertDatabaseHas('report_response_email_deliveries', [
            'recipient_user_id' => $owner->id,
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'language' => 'en',
            'status' => 'queued',
        ]);
        $this->assertDatabaseHas('report_response_email_deliveries', [
            'recipient_user_id' => $owner->id,
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'language' => 'en',
            'status' => 'queued',
        ]);

        $this->actingAs($policeStaff)
            ->patch(route('police.staff.reports.status', ['report' => $policeReport->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'The report has been received for review.',
            ])
            ->assertSessionHasErrors('status');
        $this->actingAs($municipalStaff)
            ->patch(route('community.staff.reports.status', $communityReport), [
                'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
                'description' => 'The municipal team has received the report.',
            ])
            ->assertSessionHasErrors('status');

        Queue::assertPushedTimes(SendReportResponseEmail::class, 2);
        $this->assertDatabaseCount('report_response_email_deliveries', 2);
    }

    #[DataProvider('emailLocales')]
    public function test_email_subject_and_body_are_translated_for_each_supported_locale(
        string $locale,
        string $subject,
        string $greeting,
        string $button,
    ): void {
        $mail = new ReportResponseEmail('https://police-connect.test/my-community/reports/CM-2026-ABC', $locale);
        $html = $mail->render();

        $this->assertSame($subject, $mail->envelope()->subject);
        $this->assertStringContainsString($greeting, $html);
        $this->assertStringContainsString($button, $html);
        $this->assertStringContainsString('https://police-connect.test/my-community/reports/CM-2026-ABC', $html);
    }

    public static function emailLocales(): array
    {
        return [
            'English' => ['en', 'Your Report Has Received a Response – Kosova360', 'Hello,', 'View Response'],
            'Albanian' => ['sq', 'Përgjigje e re për raportimin tuaj – Kosova360', 'Përshëndetje,', 'Shiko përgjigjen'],
            'Serbian' => ['sr', 'Novi odgovor na vašu prijavu – Kosova360', 'Poštovani,', 'Pogledajte odgovor'],
        ];
    }

    public function test_missing_or_invalid_preferred_language_falls_back_to_english(): void
    {
        app()->setLocale('sq');

        foreach ([null, 'fr'] as $locale) {
            $owner = $this->citizen(['preferred_locale' => $locale]);
            $report = $this->policeReport($owner, $this->municipality());
            $response = $this->responseUpdate($report, PoliceReport::STATUS_RECEIVED);

            app(ReportResponseEmailService::class)->queueFor($response);

            $this->assertDatabaseHas('report_response_email_deliveries', [
                'police_report_update_id' => $response->id,
                'language' => 'en',
                'status' => 'queued',
            ]);
        }
    }

    public function test_worker_sends_protected_report_links_without_private_report_content(): void
    {
        Mail::fake();
        $municipality = $this->municipality();
        $owner = $this->citizen(['preferred_locale' => 'sq']);
        $policeReport = $this->policeReport($owner, $municipality);
        $policeUpdate = $this->responseUpdate($policeReport, PoliceReport::STATUS_RECEIVED, 'PRIVATE POLICE RESPONSE BODY');
        $communityReport = $this->communityReport($owner, $municipality);
        $communityUpdate = $this->responseUpdate($communityReport, PoliceReport::COMMUNITY_STATUS_RECEIVED, 'PRIVATE COMMUNITY RESPONSE BODY');
        $service = app(ReportResponseEmailService::class);
        $service->queueFor($policeUpdate);
        $service->queueFor($communityUpdate);
        $policeDeliveryId = (int) DB::table('report_response_email_deliveries')
            ->where('police_report_update_id', $policeUpdate->id)->value('id');
        $communityDeliveryId = (int) DB::table('report_response_email_deliveries')
            ->where('police_report_update_id', $communityUpdate->id)->value('id');

        (new SendReportResponseEmail($policeDeliveryId))->handle();
        (new SendReportResponseEmail($communityDeliveryId))->handle();

        Mail::assertSent(ReportResponseEmail::class, 2);
        Mail::assertSent(ReportResponseEmail::class, function (ReportResponseEmail $mail) use ($policeReport): bool {
            $html = $mail->render();

            return $mail->reportUrl === route('police.reports.show', ['report' => $policeReport->reference])
                && $mail->language === 'sq'
                && ! str_contains($html, 'PRIVATE POLICE RESPONSE BODY')
                && ! str_contains($html, $policeReport->description);
        });
        Mail::assertSent(ReportResponseEmail::class, function (ReportResponseEmail $mail) use ($communityReport): bool {
            $html = $mail->render();

            return $mail->reportUrl === route('community.reports.show', ['report' => $communityReport->reference])
                && ! str_contains($html, 'PRIVATE COMMUNITY RESPONSE BODY')
                && ! str_contains($html, $communityReport->description);
        });
        $this->assertDatabaseHas('report_response_email_deliveries', [
            'police_report_update_id' => $policeUpdate->id,
            'status' => 'sent',
            'attempts' => 1,
        ]);

        $otherCitizen = $this->citizen();
        $this->actingAs($otherCitizen)
            ->get(route('police.reports.show', ['report' => $policeReport->reference]))
            ->assertForbidden();
        $this->get(route('community.reports.show', ['report' => $communityReport->reference]))
            ->assertForbidden();

        Auth::logout();
        $this->get(route('police.reports.show', ['report' => $policeReport->reference]))
            ->assertRedirect(route('login'));
        $this->get(route('community.reports.show', ['report' => $communityReport->reference]))
            ->assertRedirect(route('login'));

        $this->actingAs($owner)
            ->get(route('police.reports.show', ['report' => $policeReport->reference]))
            ->assertOk();
        $this->get(route('community.reports.show', ['report' => $communityReport->reference]))
            ->assertOk();
    }

    public function test_internal_notes_and_unauthorized_police_responses_do_not_queue_emails(): void
    {
        Queue::fake();
        $municipality = $this->municipality();
        $owner = $this->citizen();
        $policeStaff = $this->userWithRole('police_staff');
        $policeReport = $this->policeReport($owner, $municipality, $policeStaff);
        $communityReport = $this->communityReport($owner, $municipality);
        $municipalStaff = $this->userWithRole('municipal_staff', $municipality);
        $municipalAdministrator = $this->userWithRole('municipal_admin', $municipality);

        $this->actingAs($policeStaff)
            ->post(route('police.staff.reports.notes', ['report' => $policeReport->reference]), [
                'description' => 'Confidential internal case note.',
            ])
            ->assertRedirect();
        $this->actingAs($municipalStaff)
            ->post(route('community.staff.reports.notes', $communityReport), [
                'description' => 'Internal municipal note.',
            ])
            ->assertRedirect();
        $this->actingAs($municipalAdministrator)
            ->patch(route('police.staff.reports.status', ['report' => $policeReport->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'Unauthorized municipal response.',
            ])
            ->assertForbidden();

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('report_response_email_deliveries', 0);
    }

    public function test_email_preference_missing_address_and_unconfigured_mailer_are_handled_without_rolling_back_responses(): void
    {
        Queue::fake();
        $municipality = $this->municipality();
        $staff = $this->userWithRole('police_staff');
        $optedOut = $this->citizen();
        $optedOut->forceFill(['notification_preferences' => ['report_response_emails' => false]])->save();
        $optedOutReport = $this->policeReport($optedOut, $municipality, $staff);
        $missingEmailOwner = $this->citizen(['email' => 'invalid-address']);
        $missingEmailReport = $this->policeReport($missingEmailOwner, $municipality, $staff);
        $unconfiguredOwner = $this->citizen();
        $unconfiguredReport = $this->policeReport($unconfiguredOwner, $municipality, $staff);
        config(['mail.report_response_delivery_enabled' => false]);

        foreach ([
            [$optedOutReport, 'preference_disabled', 'skipped'],
            [$missingEmailReport, 'recipient_unavailable', 'failed'],
        ] as [$report, $reason, $status]) {
            $response = $this->responseUpdate($report, PoliceReport::STATUS_RECEIVED);
            app(ReportResponseEmailService::class)->queueFor($response);

            $this->assertDatabaseHas('report_response_email_deliveries', [
                'police_report_update_id' => $response->id,
                'status' => $status,
                'last_error' => $reason,
            ]);
        }

        $this->actingAs($staff)
            ->patch(route('police.staff.reports.status', ['report' => $unconfiguredReport->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'The report has been received for review.',
            ])
            ->assertRedirect();

        Queue::assertNothingPushed();
        $this->assertDatabaseHas('police_reports', [
            'id' => $unconfiguredReport->id,
            'status' => PoliceReport::STATUS_RECEIVED,
        ]);
        $this->assertDatabaseHas('report_response_email_deliveries', [
            'recipient_user_id' => $unconfiguredOwner->id,
            'status' => 'failed',
            'last_error' => 'mailer_not_configured',
        ]);
    }

    public function test_terminal_delivery_failure_is_recorded_without_undoing_the_saved_response(): void
    {
        $owner = $this->citizen();
        $report = $this->policeReport($owner, $this->municipality());
        $response = $this->responseUpdate($report, PoliceReport::STATUS_RECEIVED, 'Private response content.');
        app(ReportResponseEmailService::class)->queueFor($response);
        $deliveryId = (int) DB::table('report_response_email_deliveries')
            ->where('police_report_update_id', $response->id)->value('id');
        Mail::shouldReceive('to')->twice()->with($owner->email)->andThrow(new RuntimeException('secret SMTP detail'));
        $job = new SendReportResponseEmail($deliveryId);

        try {
            $job->handle();
        } catch (RuntimeException) {
        }
        try {
            $job->handle();
        } catch (RuntimeException) {
        }
        $job->failed(new RuntimeException('secret SMTP detail'));

        $this->assertDatabaseHas('police_report_updates', [
            'id' => $response->id,
            'new_status' => PoliceReport::STATUS_RECEIVED,
        ]);
        $this->assertDatabaseHas('report_response_email_deliveries', [
            'id' => $deliveryId,
            'status' => 'failed',
            'attempts' => 2,
            'last_error' => 'delivery_failed',
        ]);
    }

    private function municipality(): Municipality
    {
        return Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
    }

    /** @param array<string, mixed> $attributes */
    private function citizen(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['role' => 'citizen'])->save();

        return $user;
    }

    private function userWithRole(string $role, ?Municipality $municipality = null): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'municipality_id' => $municipality?->id,
        ])->save();

        return $user;
    }

    private function policeReport(User $owner, Municipality $municipality, ?User $staff = null): PoliceReport
    {
        return PoliceReport::create([
            'reference' => 'PC-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'user_id' => $owner->id,
            'assigned_to_user_id' => $staff?->id,
            'category' => 'theft',
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'title' => 'Private police report title',
            'description' => 'Private police report details that must not appear in email.',
            'status' => PoliceReport::STATUS_SUBMITTED,
            'is_anonymous' => false,
        ]);
    }

    private function communityReport(User $owner, Municipality $municipality): PoliceReport
    {
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        return PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'user_id' => $owner->id,
            'category' => $category->slug,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'title' => 'Private community report title',
            'description' => 'Private community report details that must not appear in email.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'is_anonymous' => false,
        ]);
    }

    private function responseUpdate(PoliceReport $report, string $status, string $description = 'An authorized administrator has responded.'): PoliceReportUpdate
    {
        $report->update(['status' => $status]);

        return $report->updates()->create([
            'new_status' => $status,
            'description' => $description,
            'is_internal' => false,
            'action' => 'status',
        ]);
    }
}
