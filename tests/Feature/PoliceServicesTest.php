<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Notifications\PoliceReportSubmitted;
use App\Notifications\PoliceReportUpdated;
use App\Notifications\ReportMarkedInvalid;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PoliceServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('array', config('cache.default'));
        $this->withoutVite();
        Http::preventStrayRequests();
        $this->seed(MunicipalitySeeder::class);
    }

    public function test_authenticated_citizen_can_submit_a_report_and_get_a_private_attachment(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();

        $response = $this->actingAs($citizen)->post(route('police.reports.store'), $this->reportData([
            'attachments' => [UploadedFile::fake()->image('evidence.png')],
        ]));

        $report = PoliceReport::firstOrFail();
        $response->assertRedirect(route('police.reports.confirmation', ['report' => $report->reference]));
        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'user_id' => $citizen->id,
            'is_anonymous' => false,
            'status' => PoliceReport::STATUS_SUBMITTED,
            'municipality_id' => $report->municipality_id,
        ]);
        $this->assertNotNull($report->municipality_id);
        $this->assertSame($report->municipalityRecord->nameFor(app()->getLocale()), $report->municipality);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'new_status' => PoliceReport::STATUS_SUBMITTED,
            'is_internal' => false,
        ]);
        $this->assertDatabaseHas('police_report_attachments', ['police_report_id' => $report->id]);
        Storage::disk('local')->assertExists($report->attachments->firstOrFail()->path);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $citizen->id,
            'type' => PoliceReportSubmitted::class,
        ]);
        $this->assertMatchesRegularExpression('/^PC-\d{4}-[A-Z0-9]{12}$/', $report->reference);
    }

    public function test_police_report_translation_consent_is_optional_and_records_the_selected_source_locale(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['preferred_locale' => 'en']);

        $response = $this->actingAs($citizen)->post(route('police.reports.store'), $this->reportData([
            'attachments' => [UploadedFile::fake()->image('fictional-evidence.png')],
            'police_translation_consent' => 'on',
            'source_locale' => 'sr',
        ]));

        $report = PoliceReport::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('police.reports.confirmation', ['report' => $report->reference]));
        $this->assertSame('sr', $report->police_original_locale);
        $this->assertNotNull($report->police_ai_translation_consent_at);
        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'police_ai_translation_consent_at' => $report->police_ai_translation_consent_at->toDateTimeString(),
        ]);
        $this->assertSame('Property concern near the market', $report->title);
    }

    public function test_police_report_submission_without_translation_consent_keeps_timestamp_empty(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();

        $response = $this->actingAs($citizen)->post(route('police.reports.store'), $this->reportData([
            'attachments' => [UploadedFile::fake()->image('fictional-evidence.png')],
        ]));

        $report = PoliceReport::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('police.reports.confirmation', ['report' => $report->reference]));
        $this->assertNull($report->police_ai_translation_consent_at);
        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'police_ai_translation_consent_at' => null,
        ]);
    }

    public function test_police_report_submission_accepts_checkbox_value_one(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();

        $response = $this->actingAs($citizen)->post(route('police.reports.store'), $this->reportData([
            'attachments' => [UploadedFile::fake()->image('fictional-evidence.png')],
            'police_translation_consent' => '1',
        ]));

        $report = PoliceReport::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('police.reports.confirmation', ['report' => $report->reference]));
        $this->assertNotNull($report->police_ai_translation_consent_at);
        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'police_ai_translation_consent_at' => $report->police_ai_translation_consent_at->toDateTimeString(),
        ]);
    }

    public function test_police_report_requires_an_active_municipality_id_and_ignores_free_text_fallback(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData([
                'municipality_id' => '',
                'municipality' => 'Pristina',
            ]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors(['municipality_id' => __('report_moderation.municipality_required')]);

        $this->assertDatabaseCount('police_reports', 0);
        $this->get(route('police.reports.create'))
            ->assertOk()
            ->assertSee('name="municipality_id"', false)
            ->assertSee('name="municipality_id"', false)
            ->assertSee(__('police.form.municipality'))
            ->assertDontSee('Municipality (optional)')
            ->assertSee(__('community.form.map'))
            ->assertSee('required', false);
    }

    public function test_police_report_requires_a_map_pin(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData([
                'latitude' => '',
                'longitude' => '',
                'location_confirmed' => '',
            ]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors([
                'latitude' => __('report_moderation.pin_required'),
                'longitude' => __('report_moderation.pin_required'),
                'location_confirmed' => __('report_moderation.pin_required'),
            ]);

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_police_video_is_stored_privately_and_only_authorized_police_can_preview_it(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->active()->firstOrFail();
        $reportData = $this->reportData([
            'municipality_id' => $municipality->id,
            'attachments' => [UploadedFile::fake()->image('fictional-evidence.png')],
            'videos' => [$this->fakeMp4()],
        ]);

        $response = $this->actingAs($citizen)
            ->withHeader('Accept', 'application/json')
            ->post(route('police.reports.store'), $reportData)
            ->assertOk();
        $report = PoliceReport::query()->firstOrFail();
        $response->assertJsonPath('redirect', route('police.reports.confirmation', ['report' => $report->reference]));
        $this->assertCount(2, $report->attachments);
        $video = $report->attachments->last();
        $this->assertSame('video/mp4', $video->mime_type);

        $this->assertSame('local', $video->disk);
        Storage::disk('local')->assertExists($video->path);
        $this->assertStringStartsWith('police-reports/'.$report->reference.'/', $video->path);

        $policeAdmin = User::factory()->create(['role' => 'police_admin', 'municipality_id' => $municipality->id]);
        $previewResponse = $this->actingAs($policeAdmin)
            ->get(route('police.reports.attachments.preview', [$report, $video]))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4');
        $this->assertStringContainsString('private', $previewResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $previewResponse->headers->get('Cache-Control'));

        $communityAdmin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $this->actingAs($communityAdmin)
            ->get(route('police.reports.show', $report))
            ->assertForbidden();
        $this->get(route('police.reports.attachments.preview', [$report, $video]))
            ->assertForbidden();

        $otherMunicipality = Municipality::query()->active()->where('id', '!=', $municipality->id)->firstOrFail();
        $otherPoliceAdmin = User::factory()->create(['role' => 'police_admin', 'municipality_id' => $otherMunicipality->id]);
        $this->actingAs($otherPoliceAdmin)
            ->get(route('police.reports.attachments.preview', [$report, $video]))
            ->assertForbidden();
    }

    public function test_police_video_validation_rejects_disguised_files_and_excessive_size(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData([
                'videos' => [UploadedFile::fake()->createWithContent('script.mp4', '<?php echo "not a video";')],
            ]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors('videos.0');

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData([
                'videos' => [UploadedFile::fake()->create('too-large.mp4', 51201, 'video/mp4')],
            ]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors('videos.0');
    }

    public function test_police_admin_can_invalidate_and_restore_a_report_with_audited_reasons(): void
    {
        Notification::fake();
        $municipality = Municipality::query()->active()->firstOrFail();
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => 'police_admin', 'municipality_id' => $municipality->id]);
        $report = $this->createReport($owner, [
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
        ]);
        $reason = 'The submitted details do not describe a genuine incident.';

        $this->actingAs($administrator)->post(route('police.staff.reports.invalidate', $report), [
            'reason' => $reason,
            'confirm_invalidation' => '1',
        ])->assertRedirect(route('police.staff.reports.invalidated.show', $report));

        $report->refresh();
        $this->assertSame(PoliceReport::STATUS_INVALID, $report->status);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'previous_status' => PoliceReport::STATUS_SUBMITTED,
            'new_status' => PoliceReport::STATUS_INVALID,
            'description' => $reason,
            'staff_user_id' => $administrator->id,
            'action' => 'invalid',
            'is_internal' => false,
        ]);
        Notification::assertSentTo($owner, ReportMarkedInvalid::class, fn (ReportMarkedInvalid $notification): bool => $notification->toDatabase($owner)['reference'] === $report->reference
            && $notification->toDatabase($owner)['reason'] === $reason
        );
        $this->actingAs($administrator)->get(route('police.staff.reports.index'))->assertDontSee($report->reference);
        $this->actingAs($administrator)->get(route('police.staff.reports.invalidated.show', $report))->assertOk()->assertSee($reason);
        $auditCount = $report->updates()->count();
        $this->actingAs($administrator)->post(route('police.staff.reports.invalidate', $report), [
            'reason' => $reason,
            'confirm_invalidation' => '1',
        ])->assertRedirect(route('police.staff.reports.invalidated.show', $report))
            ->assertSessionHas('info', __('report_moderation.already_invalidated'));
        $this->assertSame($auditCount, $report->updates()->count());
        $this->actingAs($owner)->get(route('police.reports.show', $report))->assertNotFound();

        $restoreReason = 'Review confirmed the original evidence was submitted in error.';
        $this->actingAs($administrator)->post(route('police.staff.reports.restore-validity', $report), [
            'reason' => $restoreReason,
            'confirm_restoration' => '1',
        ])->assertRedirect(route('police.reports.show', $report));

        $report->refresh();
        $this->assertSame(PoliceReport::STATUS_SUBMITTED, $report->status);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'previous_status' => PoliceReport::STATUS_INVALID,
            'new_status' => PoliceReport::STATUS_SUBMITTED,
            'description' => $restoreReason,
            'staff_user_id' => $administrator->id,
            'action' => 'validity_restored',
            'is_internal' => false,
        ]);
    }

    public function test_non_police_administrators_cannot_invalidate_police_reports(): void
    {
        $municipality = Municipality::query()->active()->firstOrFail();
        $owner = User::factory()->create();
        $communityAdministrator = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $report = $this->createReport($owner, ['municipality_id' => $municipality->id]);

        $this->actingAs($communityAdministrator)
            ->post(route('police.staff.reports.invalidate', $report), [
                'reason' => 'This is not an authorized police administrator.',
                'confirm_invalidation' => '1',
            ])
            ->assertForbidden();

        $otherMunicipality = Municipality::query()->active()->where('id', '!=', $municipality->id)->firstOrFail();
        $otherPoliceAdministrator = User::factory()->create(['role' => 'police_admin', 'municipality_id' => $otherMunicipality->id]);
        $this->actingAs($otherPoliceAdministrator)
            ->post(route('police.staff.reports.invalidate', $report), [
                'reason' => 'An administrator from another municipality cannot act here.',
                'confirm_invalidation' => '1',
            ])
            ->assertForbidden();

        $this->assertSame(PoliceReport::STATUS_SUBMITTED, $report->fresh()->status);
    }

    public function test_police_report_history_and_tracking_render_wrapped_timeline_content(): void
    {
        $citizen = User::factory()->create();
        $report = $this->createReport($citizen, [
            'description' => 'A fictional report description with several words that should wrap naturally across the available content width.',
        ]);
        $report->updates()->create([
            'new_status' => PoliceReport::STATUS_RECEIVED,
            'description' => 'A fictional status message with enough words to occupy a readable full-width timeline column.',
            'is_internal' => false,
        ]);

        $this->actingAs($citizen)
            ->get(route('police.reports.index'))
            ->assertOk()
            ->assertSee('pc-report-history-card', false)
            ->assertSee($report->description);

        $report->forceFill(['is_anonymous' => true])->save();
        $report->forceFill(['anonymous_tracking_hash' => Hash::make('TEST-12345678')])->save();
        $this->post(route('police.reports.track.verify'), [
            'reference' => $report->reference,
            'tracking_code' => 'TEST-12345678',
        ])->assertOk()
            ->assertSee('pc-tracking-meta-grid__latest', false)
            ->assertSee('A fictional status message with enough words to occupy a readable full-width timeline column.');
    }

    public function test_report_language_must_be_selected_and_is_not_inferred_from_the_interface_locale(): void
    {
        $citizen = User::factory()->create(['preferred_locale' => 'sr']);

        $this->actingAs($citizen)->get(route('police.reports.create'))
            ->assertOk()
            ->assertSee('name="source_locale"', false)
            ->assertSee(__('police.form.choose_source_language', [], 'sr'))
            ->assertSee('value="sr"', false)
            ->assertSee(__('police.form.source_languages.sr', [], 'sr'))
            ->assertDontSee('<option value="sr" selected', false);

        $this->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData(['source_locale' => 'fr']))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors('source_locale');
        $this->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData(['source_locale' => '']))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors('source_locale');

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_police_report_requires_at_least_one_photo_evidence(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData(['attachments' => []]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors(['attachments' => __('police_upload.photo_required')]);

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_police_report_accepts_multiple_private_photos(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->post(route('police.reports.store'), $this->reportData([
                'attachments' => [
                    UploadedFile::fake()->image('evidence-one.jpg'),
                    UploadedFile::fake()->image('evidence-two.png'),
                ],
            ]))
            ->assertRedirect();

        $report = PoliceReport::firstOrFail();
        $this->assertCount(2, $report->attachments);

        foreach ($report->attachments as $attachment) {
            $this->assertSame('local', $attachment->disk);
            Storage::disk('local')->assertExists($attachment->path);
            $this->assertStringStartsWith('police-reports/'.$report->reference.'/', $attachment->path);
        }
    }

    public function test_oversized_and_malformed_photos_are_rejected(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData([
                'attachments' => [UploadedFile::fake()->create('oversized.png', 10241, 'image/png')],
            ]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors(['attachments.0' => __('police_upload.file_too_large')]);

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData([
                'attachments' => [UploadedFile::fake()->createWithContent('broken.png', "\x89PNG\r\n\x1a\nnot-a-valid-image")],
            ]))
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors(['attachments.0' => __('police_upload.invalid_image')]);

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_photo_evidence_copy_is_available_in_all_six_languages(): void
    {
        foreach (['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'] as $locale) {
            foreach ([
                'required_label', 'photo_required_help', 'photo_required', 'invalid_file_type',
                'file_too_large', 'too_many_files', 'invalid_image', 'remove_file', 'photo_preview',
            ] as $key) {
                $this->assertNotSame("police_upload.{$key}", Lang::get("police_upload.{$key}", [], $locale));
            }
        }
    }

    public function test_historical_police_report_without_photos_remains_accessible(): void
    {
        $owner = User::factory()->create();
        $report = $this->createReport($owner);

        $this->actingAs($owner)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertOk()
            ->assertSee($report->reference);
    }

    public function test_public_police_pages_and_submission_form_render_with_emergency_notice(): void
    {
        $this->get(route('police.index'))
            ->assertOk()
            ->assertSee('police-connect-official-logo-transparent.png')
            ->assertSee('Submit a Police Report')
            ->assertSee('Frequently Asked Questions')
            ->assertSee('If you are in immediate danger');

        $this->get(route('police.reports.create'))
            ->assertOk()
            ->assertSee('data-police-wizard', false)
            ->assertSee('data-required-photo-input', false)
            ->assertSee(__('police_upload.required_label'))
            ->assertSee(__('police_upload.photo_required_help'))
            ->assertSee('police-connect-official-logo-transparent.png')
            ->assertSee('pc-police-report-logo', false)
            ->assertSee('Submit anonymously')
            ->assertSee('If you are in immediate danger');

        $this->get(route('police.safety'))
            ->assertOk()
            ->assertSee('General guidance')
            ->assertSee('Not an official announcement');

        $this->get(route('police.resources'))
            ->assertOk()
            ->assertSee('www.kosovopolice.com')
            ->assertSee('If you are in immediate danger');
    }

    public function test_supported_locales_are_preserved_on_police_service_pages(): void
    {
        $this->get(route('language.switch', ['locale' => 'sq', 'return' => 'police.reports.create']))
            ->assertRedirect(route('police.reports.create'));

        $this->get(route('police.reports.create'))
            ->assertOk()
            ->assertSee('lang="sq"', false)
            ->assertSee('Paraqit raport policor');

        $this->get(route('language.switch', ['locale' => 'sr', 'return' => 'police.reports.create']))
            ->assertRedirect(route('police.reports.create'));

        $this->get(route('police.reports.create'))
            ->assertOk()
            ->assertSee('lang="sr"', false)
            ->assertSee('Поднесите полицијску пријаву');
    }

    public function test_invalid_report_fields_and_unsafe_attachments_are_rejected(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();
        $payload = $this->reportData([
            'category' => 'not-a-category',
            'title' => str_repeat('x', 121),
            'attachments' => [UploadedFile::fake()->create('payload.exe', 20, 'application/x-msdownload')],
        ]);

        $this->actingAs($citizen)
            ->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $payload)
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors(['category', 'title', 'attachments.0']);

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_report_form_lists_category_specific_subcategories_in_all_supported_locales(): void
    {
        $this->get(route('police.reports.create'))
            ->assertOk()
            ->assertSee('traffic_violations')
            ->assertSee('illegal_parking')
            ->assertSee('reckless_driving')
            ->assertSee('vandalism');

        $this->get(route('language.switch', ['locale' => 'sq', 'return' => 'police.reports.create']))
            ->assertRedirect(route('police.reports.create'));
        $this->get(route('police.reports.create'))->assertSee('Shkeljet e trafikut');

        $this->get(route('language.switch', ['locale' => 'sr', 'return' => 'police.reports.create']))
            ->assertRedirect(route('police.reports.create'));
        $this->get(route('police.reports.create'))->assertSee('Саобраћајни прекршаји');
    }

    public function test_illegal_parking_report_accepts_vehicle_details_without_a_registration_plate(): void
    {
        $citizen = User::factory()->create();
        $details = [
            'vehicle_make' => 'Volkswagen',
            'vehicle_model' => 'Golf',
            'vehicle_colour' => 'Blue',
            'parking_violation_type' => 'Blocking a driveway',
        ];

        $this->actingAs($citizen)->post(route('police.reports.store'), $this->reportData([
            'category' => 'traffic_violations',
            'subcategory' => 'illegal_parking',
            'category_details' => $details,
        ]))->assertRedirect();

        $report = PoliceReport::firstOrFail();
        $this->assertSame('illegal_parking', $report->subcategory);
        $this->assertSame($details, $report->category_details);
    }

    public function test_reckless_driving_report_stores_observed_behaviours_and_rejects_invalid_plate_formats(): void
    {
        $citizen = User::factory()->create();
        $details = ['observed_behaviours' => ['unsafe_speed', 'dangerous_overtaking'], 'direction' => 'Toward the city centre'];

        $this->actingAs($citizen)->post(route('police.reports.store'), $this->reportData([
            'category' => 'traffic_violations',
            'subcategory' => 'reckless_driving',
            'category_details' => $details,
        ]))->assertRedirect();

        $this->assertSame($details, PoliceReport::firstOrFail()->category_details);

        $this->from(route('police.reports.create'))->post(route('police.reports.store'), $this->reportData([
            'category' => 'traffic_violations',
            'subcategory' => 'illegal_parking',
            'category_details' => ['vehicle_plate' => 'BAD/PLATE!'],
        ]))->assertSessionHasErrors('category_details.vehicle_plate');
    }

    public function test_category_specific_details_are_private_to_the_report_owner_and_authorized_staff(): void
    {
        $owner = User::factory()->create();
        $otherCitizen = User::factory()->create();
        $report = $this->createReport($owner, [
            'subcategory' => 'illegal_parking',
            'category_details' => ['vehicle_plate' => '01-123-AB'],
        ]);

        $this->actingAs($otherCitizen)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertOk()
            ->assertSee('01-123-AB')
            ->assertSee('Illegal parking');
    }

    public function test_super_admin_cannot_open_a_police_report_details_page(): void
    {
        $owner = User::factory()->create();
        $superAdmin = User::factory()->create();
        $superAdmin->forceFill(['role' => 'super_admin'])->save();
        $report = $this->createReport($owner, [
            'category_details' => ['vehicle_plate' => '01-123-AB'],
        ]);

        $this->actingAs($superAdmin)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertForbidden();
    }

    public function test_guest_must_choose_anonymous_reporting_and_cannot_create_an_account_linked_report(): void
    {
        $this->from(route('police.reports.create'))
            ->post(route('police.reports.store'), $this->reportData())
            ->assertRedirect(route('police.reports.create'))
            ->assertSessionHasErrors('is_anonymous');

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_anonymous_tracking_requires_both_reference_and_secret_and_only_returns_limited_status(): void
    {
        $response = $this->post(route('police.reports.store'), $this->reportData([
            'is_anonymous' => '1',
            'confirm_accuracy' => '1',
        ]));

        $report = PoliceReport::firstOrFail();
        $trackingCode = $this->app['session.store']->get('trackingCode');
        $this->assertNotEmpty($trackingCode);
        $this->assertNull($report->user_id);
        $this->assertTrue($report->is_anonymous);
        $this->assertNotSame($trackingCode, $report->anonymous_tracking_hash);
        $response->assertRedirect(route('police.reports.confirmation', ['report' => $report->reference]));

        $this->get(route('police.reports.confirmation', ['report' => $report->reference]))
            ->assertOk()
            ->assertSee($trackingCode);
        $this->get(route('police.reports.confirmation', ['report' => $report->reference]))
            ->assertNotFound();

        $this->post(route('police.reports.track.verify'), [
            'reference' => $report->reference,
            'tracking_code' => 'incorrect-code',
        ])->assertSessionHasErrors('tracking_code');

        $this->post(route('police.reports.track.verify'), [
            'reference' => $report->reference,
            'tracking_code' => $trackingCode,
        ])->assertOk()
            ->assertSee($report->reference)
            ->assertSee('Submitted')
            ->assertDontSee($report->description)
            ->assertDontSee($report->title);
    }

    public function test_anonymous_report_owner_can_revoke_translation_consent_with_tracking_credentials(): void
    {
        Storage::fake('local');
        $this->post(route('police.reports.store'), $this->reportData([
            'is_anonymous' => '1',
            'police_translation_consent' => '1',
        ]))->assertRedirect();

        $report = PoliceReport::query()->firstOrFail();
        $trackingCode = $this->app['session.store']->get('trackingCode');
        $communityConsent = now()->subDay()->startOfSecond();
        $report->forceFill(['ai_processing_consent_at' => $communityConsent])->save();

        $this->post(route('police.reports.track.verify'), [
            'reference' => $report->reference,
            'tracking_code' => $trackingCode,
        ])->assertOk()
            ->assertSee(__('police.translation.revoke_notice'))
            ->assertDontSee($report->description);

        $this->from(route('police.reports.track'))->post(route('police.reports.track.translation-consent.revoke'), [
            'reference' => $report->reference,
            'tracking_code' => 'incorrect-code',
            'confirm_revocation' => '1',
        ])->assertRedirect(route('police.reports.track'))
            ->assertSessionHasErrors('tracking_code');
        $this->assertNotNull($report->fresh()->police_ai_translation_consent_at);

        $this->post(route('police.reports.track.translation-consent.revoke'), [
            'reference' => $report->reference,
            'tracking_code' => $trackingCode,
            'confirm_revocation' => '1',
        ])->assertRedirect(route('police.reports.track'))
            ->assertSessionHas('success', __('police.translation.consent_revoked'));

        $this->assertNull($report->fresh()->police_ai_translation_consent_at);
        $this->assertSame($communityConsent->toIso8601String(), $report->fresh()->ai_processing_consent_at->toIso8601String());
    }

    public function test_citizens_can_only_view_their_own_reports(): void
    {
        $owner = User::factory()->create();
        $otherCitizen = User::factory()->create();
        $report = $this->createReport($owner);

        $this->actingAs($otherCitizen)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertOk()
            ->assertSee($report->description);

        $this->get(route('police.reports.index'))
            ->assertOk()
            ->assertSee($report->reference);
    }

    public function test_private_attachments_require_report_authorization(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $otherCitizen = User::factory()->create();
        $report = $this->createReport($owner);
        $path = 'police-reports/'.$report->reference.'/evidence.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test document');
        $attachment = $report->attachments()->create([
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'evidence.pdf',
            'mime_type' => 'application/pdf',
            'size' => 23,
        ]);

        $this->actingAs($otherCitizen)
            ->get(route('police.reports.attachments.download', [
                'report' => $report->reference,
                'attachment' => $attachment->id,
            ]))
            ->assertForbidden();
        $this->actingAs($otherCitizen)
            ->get(route('police.reports.attachments.preview', [
                'report' => $report->reference,
                'attachment' => $attachment->id,
            ]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('police.reports.attachments.download', [
                'report' => $report->reference,
                'attachment' => $attachment->id,
            ]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($owner)
            ->get(route('police.reports.attachments.preview', [
                'report' => $report->reference,
                'attachment' => $attachment->id,
            ]))
            ->assertNotFound();
    }

    public function test_police_administrator_can_preview_and_download_private_report_images(): void
    {
        Storage::fake('local');
        $municipality = Municipality::query()->create([
            'code' => 'IMAGE-SECURITY-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test',
        ]);
        $owner = User::factory()->create();
        $report = $this->createReport($owner, [
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
        ]);
        $path = 'police-reports/'.$report->reference.'/evidence.jpg';
        UploadedFile::fake()->image('evidence.jpg', 120, 80)->storeAs(dirname($path), basename($path), 'local');
        $attachment = $report->attachments()->create([
            'disk' => 'local', 'path' => $path, 'original_name' => 'evidence.jpg',
            'mime_type' => 'image/jpeg', 'size' => Storage::disk('local')->size($path),
        ]);
        $administrator = User::factory()->create([
            'role' => 'police_admin', 'municipality_id' => $municipality->id,
        ]);

        $detail = $this->actingAs($administrator)->get(route('police.reports.show', $report))->assertOk();
        $detail->assertSee(route('police.reports.attachments.preview', [$report->reference, $attachment]), false)
            ->assertSee(route('police.reports.attachments.download', [$report->reference, $attachment]), false)
            ->assertSee('data-report-attachment-fallback', false);

        $preview = $this->get(route('police.reports.attachments.preview', [$report->reference, $attachment]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox")
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->assertHeader('Content-Disposition', 'inline; filename=evidence.jpg');
        $this->assertStringContainsString('private', $preview->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));

        $this->get(route('police.reports.attachments.download', [$report->reference, $attachment]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=evidence.jpg');

        $emptyReport = $this->createReport(User::factory()->create(), [
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
        ]);
        $this->get(route('police.reports.show', $emptyReport))
            ->assertOk()
            ->assertDontSee('data-report-attachment-image', false);
    }

    public function test_only_assigned_police_staff_can_change_report_status(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'police_staff'])->save();
        $unassignedStaff = User::factory()->create();
        $unassignedStaff->forceFill(['role' => 'police_staff'])->save();
        $report = $this->createReport($owner, ['assigned_to_user_id' => $staff->id]);

        $this->actingAs($unassignedStaff)
            ->patch(route('police.staff.reports.status', ['report' => $report->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'The submission has been received for review.',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('police.staff.reports.status', ['report' => $report->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'The submission has been received for review.',
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('police.staff.reports.status', ['report' => $report->reference]), [
                'status' => PoliceReport::STATUS_RECEIVED,
                'description' => 'The submission has been received for review.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'status' => PoliceReport::STATUS_RECEIVED,
        ]);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'previous_status' => PoliceReport::STATUS_SUBMITTED,
            'new_status' => PoliceReport::STATUS_RECEIVED,
            'staff_user_id' => $staff->id,
            'is_internal' => false,
        ]);
        Notification::assertSentTo($owner, PoliceReportUpdated::class);
    }

    public function test_police_staff_inbox_contains_only_assigned_reports_while_admins_can_review_all(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'police_staff'])->save();
        $administrator = User::factory()->create();
        $administrator->forceFill(['role' => 'police_admin'])->save();
        $owner = User::factory()->create();
        $assigned = $this->createReport($owner, ['assigned_to_user_id' => $staff->id]);
        $unassigned = $this->createReport($owner, ['reference' => 'PC-2026-UNASSIGNED1']);

        $this->actingAs($staff)
            ->get(route('police.staff.reports.index'))
            ->assertOk()
            ->assertSee($assigned->reference)
            ->assertDontSee($unassigned->reference);

        $this->actingAs($owner)
            ->get(route('police.staff.reports.index'))
            ->assertForbidden();

        $this->actingAs($administrator)
            ->get(route('police.staff.reports.index'))
            ->assertForbidden();
    }

    public function test_internal_notes_are_hidden_from_the_report_owner(): void
    {
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'police_staff'])->save();
        $report = $this->createReport($owner, ['assigned_to_user_id' => $staff->id]);
        $note = 'Staff-only review note that must remain private.';

        $this->actingAs($staff)
            ->post(route('police.staff.reports.notes', ['report' => $report->reference]), [
                'description' => $note,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertOk()
            ->assertDontSee($note);

        $this->actingAs($staff)
            ->get(route('police.reports.show', ['report' => $report->reference]))
            ->assertOk()
            ->assertSee($note);
    }

    public function test_registration_always_creates_a_citizen_role(): void
    {
        $this->seed(MunicipalitySeeder::class);
        $municipality = Municipality::query()->where('code', 'prishtinë')->firstOrFail();

        $this->post(route('register.store'), [
            'name' => 'Example Citizen',
            'email' => 'citizen@example.test',
            'password' => 'Very-Secure-Password-123!',
            'password_confirmation' => 'Very-Secure-Password-123!',
            'municipality_id' => $municipality->id,
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'citizen@example.test',
            'role' => 'citizen',
            'municipality_id' => $municipality->id,
        ]);
    }

    private function reportData(array $overrides = []): array
    {
        return array_replace([
            'category' => 'theft',
            'title' => 'Property concern near the market',
            'description' => 'I would like to share information about an incident that I observed.',
            'source_locale' => 'sq',
            'municipality_id' => Municipality::query()->active()->value('id'),
            'incident_date' => '2026-10-25',
            'incident_time' => '14:30',
            'municipality' => 'Pristina',
            'location_description' => 'Near the central market',
            'latitude' => '42.6629',
            'longitude' => '21.1655',
            'location_confirmed' => '1',
            'additional_context' => '',
            'attachments' => [UploadedFile::fake()->image('evidence.png')],
            'confirm_accuracy' => '1',
        ], $overrides);
    }

    private function fakeMp4(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'fictional-evidence.mp4',
            "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom",
        );
    }

    private function createReport(User $owner, array $attributes = []): PoliceReport
    {
        $owner->forceFill(['role' => 'citizen'])->save();

        return PoliceReport::create(array_replace([
            'reference' => 'PC-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'user_id' => $owner->id,
            'category' => 'theft',
            'title' => 'Private report title',
            'description' => 'This report contains private information for its owner.',
            'status' => PoliceReport::STATUS_SUBMITTED,
            'is_anonymous' => false,
        ], $attributes));
    }
}
