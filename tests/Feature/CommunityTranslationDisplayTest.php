<?php

namespace Tests\Feature;

use App\Jobs\TranslateCommunityReport;
use App\Models\CommunityCategory;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use Database\Seeders\CommunityReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommunityTranslationDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(CommunityReferenceSeeder::class)->run();
    }

    public function test_public_community_feed_and_detail_use_each_viewer_locale_and_keep_original_available(): void
    {
        $report = $this->publicReport();
        $this->approvedTranslation($report, 'public_title', 'sr', 'Јавни наслов пута');
        $this->approvedTranslation($report, 'public_description', 'sr', 'Јавни опис пута');
        $this->approvedTranslation($report, 'public_title', 'en', 'Public road title');
        $this->approvedTranslation($report, 'public_description', 'en', 'Public road description');
        $this->approvedTranslation($report, 'public_title', 'bs', 'Javni naslov ceste');
        $this->approvedTranslation($report, 'public_description', 'bs', 'Javni opis ceste');
        $this->approvedTranslation($report, 'public_title', 'tr', 'Halka açık yol bildirimi');
        $this->approvedTranslation($report, 'public_description', 'tr', 'Halka açık yol açıklaması');

        foreach ([
            'sq' => ['Safe public road title', 'A safe public road summary.'],
            'sr' => ['Јавни наслов пута', 'Јавни опис пута'],
            'en' => ['Public road title', 'Public road description'],
            'bs' => ['Javni naslov ceste', 'Javni opis ceste'],
            'tr' => ['Halka açık yol bildirimi', 'Halka açık yol açıklaması'],
        ] as $locale => [$title, $description]) {
            $viewer = User::factory()->create([
                'role' => 'citizen',
                'preferred_locale' => $locale,
                'municipality_id' => $report->municipality_id,
            ]);

            $feed = $this->actingAs($viewer)->get(route('community.index'))
                ->assertOk()
                ->assertSee($title)
                ->assertSee($description);
            if ($locale === 'sq') {
                $feed->assertDontSee(__('language_intelligence.translated'));
            } else {
                $feed->assertSee(__('language_intelligence.translated'));
            }

            $this->get(route('community.public-report', $report))
                ->assertOk()
                ->assertSee($title)
                ->assertSee($description)
                ->assertSee('Safe public road title')
                ->assertSee('A safe public road summary.');
        }
    }

    public function test_english_translation_aliases_are_found_and_normalized_for_display(): void
    {
        $report = $this->publicReport();
        $report->forceFill(['community_original_locale' => 'eng'])->save();
        $this->approvedTranslation($report, 'public_title', 'eng', 'English translated road title');
        $this->approvedTranslation($report, 'public_description', 'eng', 'English translated road description.');
        $viewer = User::factory()->create([
            'role' => 'citizen', 'preferred_locale' => 'en', 'municipality_id' => $report->municipality_id,
        ]);

        $this->actingAs($viewer)->get(route('community.index'))
            ->assertOk()
            ->assertSee('English translated road title')
            ->assertSee('English translated road description.')
            ->assertDontSee('not identified yet');
    }

    public function test_unidentified_source_language_keeps_original_text_and_uses_clear_localized_copy(): void
    {
        $report = $this->publicReport();
        $report->forceFill(['community_original_locale' => null])->save();
        $viewer = User::factory()->create([
            'role' => 'citizen', 'preferred_locale' => 'bs', 'municipality_id' => $report->municipality_id,
        ]);

        $this->actingAs($viewer)->get(route('community.public-report', $report))
            ->assertOk()
            ->assertSee($report->public_title)
            ->assertSee('Izvorni jezik još nije utvrđen.')
            ->assertDontSee('NEPOZNAT JEZIK');
    }

    public function test_public_report_falls_back_to_original_and_never_displays_private_translation(): void
    {
        $report = $this->publicReport();
        $this->approvedTranslation($report, 'title', 'sr', 'Translated private title');
        $this->approvedTranslation($report, 'description', 'sr', 'Translated private description');
        ContentTranslation::create([
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => 'public_title',
            'source_locale' => 'sq',
            'target_locale' => 'sr',
            'source_hash' => hash('sha256', 'Previous public title'),
            'translated_text' => 'Stale translated title',
            'status' => 'approved',
            'provider' => 'openai',
            'approved_at' => now(),
        ]);
        $viewer = User::factory()->create(['role' => 'citizen', 'preferred_locale' => 'sr']);

        $this->actingAs($viewer)->get(route('community.public-report', $report))
            ->assertOk()
            ->assertSee('Safe public road title')
            ->assertSee('A safe public road summary.')
            ->assertDontSee('Translated private title')
            ->assertDontSee('Translated private description')
            ->assertDontSee('Stale translated title')
            ->assertDontSee('Private report title')
            ->assertDontSee('Private report description');
    }

    public function test_unapproved_public_translation_shows_original_with_processing_indicator(): void
    {
        $report = $this->publicReport();
        ContentTranslation::create([
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => 'public_title',
            'source_locale' => 'sq',
            'target_locale' => 'sr',
            'source_hash' => hash('sha256', $report->public_title),
            'generated_translation' => 'Draft title waiting for review',
            'status' => 'needs_review',
            'provider' => 'openai',
        ]);
        $viewer = User::factory()->create([
            'role' => 'citizen',
            'preferred_locale' => 'sr',
            'municipality_id' => $report->municipality_id,
        ]);

        $this->actingAs($viewer)->get(route('community.index'))
            ->assertOk()
            ->assertSee('Draft title waiting for review')
            ->assertSee(__('language_intelligence.awaiting_review'))
            ->assertSee('Safe public road title')
            ->assertSee(__('language_intelligence.view_original'));
    }

    public function test_failed_public_translation_is_identified_without_pretending_original_is_translated(): void
    {
        $report = $this->publicReport();
        ContentTranslation::create([
            'content_type' => 'community_report', 'content_id' => $report->id, 'field' => 'public_title',
            'source_locale' => 'sq', 'target_locale' => 'sr', 'source_hash' => hash('sha256', $report->public_title),
            'status' => 'failed', 'error_code' => 'translation_unavailable', 'provider' => 'openai',
        ]);
        $viewer = User::factory()->create(['role' => 'citizen', 'preferred_locale' => 'sr']);

        $this->actingAs($viewer)->get(route('community.public-report', $report))
            ->assertOk()
            ->assertSee('Safe public road title')
            ->assertSee(__('language_intelligence.status.failed'))
            ->assertDontSee(__('language_intelligence.translated'));
    }

    public function test_missing_consented_romani_public_translation_is_queued_for_the_requested_locale(): void
    {
        $report = $this->publicReport();
        $report->forceFill([
            'community_original_locale' => 'en',
            'ai_processing_consent_at' => now(),
        ])->save();
        $viewer = User::factory()->create([
            'role' => 'citizen', 'preferred_locale' => 'rom-x-kos', 'municipality_id' => $report->municipality_id,
        ]);
        app()->setLocale('rom-x-kos');
        Queue::fake([TranslateCommunityReport::class]);

        $this->actingAs($viewer)->get(route('community.public-report', $report))
            ->assertOk()
            ->assertSee($report->public_title)
            ->assertSee(__('language_intelligence.pending'));

        Queue::assertPushed(TranslateCommunityReport::class, fn (TranslateCommunityReport $job): bool => $job->reportId === $report->id
            && $job->publicSummary && $job->targetLocale === 'rom-x-kos');
        $this->assertDatabaseCount('content_translations', 0);
    }

    public function test_public_view_does_not_queue_romani_translation_without_explicit_consent(): void
    {
        $report = $this->publicReport();
        $report->forceFill(['community_original_locale' => 'en', 'ai_processing_consent_at' => null])->save();
        $viewer = User::factory()->create([
            'role' => 'citizen', 'preferred_locale' => 'rom-x-kos', 'municipality_id' => $report->municipality_id,
        ]);
        app()->setLocale('rom-x-kos');
        Queue::fake([TranslateCommunityReport::class]);

        $this->actingAs($viewer)->get(route('community.public-report', $report))
            ->assertOk()
            ->assertSee($report->public_title)
            ->assertDontSee(__('language_intelligence.pending'));

        Queue::assertNotPushed(TranslateCommunityReport::class);
        $this->assertDatabaseCount('content_translations', 0);
    }

    #[DataProvider('failedRomaniTranslationRetryCases')]
    public function test_failed_romani_public_translation_retries_only_after_the_cooldown(int $minutesSinceFailure, bool $shouldQueue): void
    {
        $report = $this->publicReport();
        $report->forceFill([
            'community_original_locale' => 'en',
            'ai_processing_consent_at' => now(),
        ])->save();
        foreach (['public_title' => $report->public_title, 'public_description' => $report->public_description] as $field => $sourceText) {
            $translation = ContentTranslation::create([
                'content_type' => 'community_report', 'content_id' => $report->id, 'field' => $field,
                'source_locale' => 'en', 'target_locale' => 'rom-x-kos', 'source_hash' => hash('sha256', $sourceText),
                'status' => 'failed', 'error_code' => 'translation_unavailable', 'provider' => 'openai',
            ]);
            $translation->forceFill([
                'created_at' => now()->subMinutes($minutesSinceFailure),
                'updated_at' => now()->subMinutes($minutesSinceFailure),
            ])->save();
        }
        $viewer = User::factory()->create([
            'role' => 'citizen', 'preferred_locale' => 'rom-x-kos', 'municipality_id' => $report->municipality_id,
        ]);
        app()->setLocale('rom-x-kos');
        Queue::fake([TranslateCommunityReport::class]);

        $this->actingAs($viewer)->get(route('community.public-report', $report))->assertOk();

        if ($shouldQueue) {
            Queue::assertPushed(TranslateCommunityReport::class, fn (TranslateCommunityReport $job): bool => $job->reportId === $report->id
                && $job->publicSummary && $job->targetLocale === 'rom-x-kos');
        } else {
            Queue::assertNotPushed(TranslateCommunityReport::class);
        }
    }

    /** @return array<string, array{int, bool}> */
    public static function failedRomaniTranslationRetryCases(): array
    {
        return [
            'recent failure remains under cooldown' => [2, false],
            'older failure is retried' => [6, true],
        ];
    }

    public function test_report_owner_sees_approved_private_translations_and_can_view_original(): void
    {
        $owner = User::factory()->create(['role' => 'citizen', 'preferred_locale' => 'en']);
        $report = $this->publicReport($owner);
        $report->forceFill(['is_public' => false, 'public_approved_at' => null])->save();
        $this->approvedTranslation($report, 'title', 'en', 'Translated report title');
        $this->approvedTranslation($report, 'description', 'en', 'Translated report description');

        $this->actingAs($owner)->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee('Translated report title')
            ->assertSee('Translated report description')
            ->assertSee('View original')
            ->assertSee('Private report title')
            ->assertSee('Private report description');
        $this->get(route('activity.index'))
            ->assertOk()
            ->assertSee('Translated report title')
            ->assertSee('Private report title');

        $otherCitizen = User::factory()->create(['role' => 'citizen', 'preferred_locale' => 'en']);
        $this->actingAs($otherCitizen)->get(route('community.reports.show', $report))->assertForbidden();
    }

    public function test_bosnian_and_turkish_report_listing_and_detail_show_saved_field_translations(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();

        foreach (['bs', 'tr'] as $locale) {
            $owner = User::factory()->create([
                'role' => 'citizen', 'preferred_locale' => $locale, 'municipality_id' => $municipality->id,
            ]);
            $report = $this->publicReport($owner);
            $report->forceFill([
                'community_original_locale' => 'sq',
                'ai_processing_consent_at' => now(),
                'additional_context' => 'Fictional residents use the path after 18:00.',
                'category_details' => ['detail_observations' => 'Fictional crossing near the school is unsafe.'],
            ])->save();
            $sourceFields = [
                'title' => $report->title,
                'description' => $report->description,
                'additional_context' => $report->additional_context,
                'detail_detail_observations' => 'Fictional crossing near the school is unsafe.',
            ];
            $translatedFields = [
                'title' => 'Saved '.$locale.' report title',
                'description' => 'Saved '.$locale.' report description',
                'additional_context' => 'Saved '.$locale.' additional context',
                'detail_detail_observations' => 'Saved '.$locale.' category detail',
            ];

            foreach ($sourceFields as $field => $sourceText) {
                ContentTranslation::create([
                    'content_type' => 'community_report', 'content_id' => $report->id, 'field' => $field,
                    'source_locale' => 'sq', 'target_locale' => $locale, 'source_hash' => hash('sha256', $sourceText),
                    'generated_translation' => $translatedFields[$field], 'status' => 'needs_review', 'provider' => 'openai',
                ]);
            }

            $owner->forceFill(['preferred_locale' => $locale])->save();
            app()->setLocale($locale);
            $listing = $this->actingAs($owner->fresh())->get(route('community.reports.index'))
                ->assertOk()
                ->assertSee($translatedFields['title'])
                ->assertSee(__('language_intelligence.view_original'));
            $listingWithoutOriginalDisclosure = preg_replace('/<details\\b[^>]*>.*?<\\/details>/s', '', $listing->getContent());
            $this->assertIsString($listingWithoutOriginalDisclosure);
            $this->assertStringNotContainsString($report->title, $listingWithoutOriginalDisclosure);

            $detail = $this->get(route('community.reports.show', $report))
                ->assertOk()
                ->assertSee(__('language_intelligence.view_original'));
            foreach ($translatedFields as $translatedText) {
                $detail->assertSee($translatedText);
            }
            foreach ($sourceFields as $sourceText) {
                $detail->assertSee($sourceText);
            }
            $detailWithoutOriginalDisclosure = preg_replace('/<details\\b[^>]*>.*?<\\/details>/s', '', $detail->getContent());
            $this->assertIsString($detailWithoutOriginalDisclosure);
            foreach ($sourceFields as $sourceText) {
                $this->assertStringNotContainsString($sourceText, $detailWithoutOriginalDisclosure);
            }
        }
    }

    public function test_missing_consented_bosnian_and_turkish_report_translations_are_marked_pending(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();

        foreach (['bs', 'tr'] as $locale) {
            $owner = User::factory()->create([
                'role' => 'citizen', 'preferred_locale' => $locale, 'municipality_id' => $municipality->id,
            ]);
            $report = $this->publicReport($owner);
            $report->forceFill([
                'community_original_locale' => 'sq',
                'ai_processing_consent_at' => now(),
                'additional_context' => 'Fictional residents use the path after 18:00.',
                'category_details' => ['detail_observations' => 'Fictional crossing near the school is unsafe.'],
            ])->save();
            $owner->forceFill(['preferred_locale' => $locale])->save();
            app()->setLocale($locale);

            $this->actingAs($owner->fresh())->get(route('community.reports.index'))
                ->assertOk()
                ->assertSee($report->title)
                ->assertSee(__('language_intelligence.pending', [], $locale));
            $this->get(route('community.reports.show', $report))
                ->assertOk()
                ->assertSee($report->title)
                ->assertSee($report->description)
                ->assertSee($report->additional_context)
                ->assertSee('Fictional crossing near the school is unsafe.')
                ->assertSee(__('language_intelligence.pending', [], $locale))
                ->assertDontSee(__('language_intelligence.translated', [], $locale));
            $this->get(route('community.public-report', $report))
                ->assertOk()
                ->assertSee($report->public_title)
                ->assertSee($report->public_description)
                ->assertSee(__('language_intelligence.pending', [], $locale))
                ->assertDontSee(__('language_intelligence.translated', [], $locale));
        }
    }

    public function test_bosnian_and_turkish_render_localized_copy_across_community_pages(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        $localizedCopy = [
            'bs' => [
                'intro' => 'Prijavite probleme s lokalnom infrastrukturom, pratite općinske novosti i pregledajte pitanja zajednice odobrena za javnu objavu.',
                'category' => 'Oštećene ceste',
                'map' => 'Karta zajednice',
                'form' => 'Prijavite lokalni problem',
                'staff' => 'Općinske prijave zajednice',
                'admin' => 'Upravljanje općinskim referentnim podacima',
            ],
            'tr' => [
                'intro' => 'Yerel altyapı sorunlarını bildirin, belediye duyurularını takip edin ve kamuya açık paylaşım için onaylanan topluluk sorunlarını görün.',
                'category' => 'Hasarlı yollar',
                'map' => 'Topluluk haritası',
                'form' => 'Yerel bir sorun bildirin',
                'staff' => 'Belediye topluluk bildirimleri',
                'admin' => 'Belediye referans verilerini yönet',
            ],
        ];

        foreach ($localizedCopy as $locale => $copy) {
            $citizen = User::factory()->create([
                'role' => 'citizen',
                'preferred_locale' => $locale,
                'municipality_id' => $municipality->id,
            ]);
            $report = $this->publicReport($citizen);

            $this->actingAs($citizen)->get(route('community.index'))
                ->assertOk()
                ->assertSee($copy['intro'])
                ->assertSee($copy['category']);

            $this->get(route('community.directory'))
                ->assertOk()
                ->assertSee(__('community.public.privacy', [], $locale));

            $this->get(route('community.public-report', $report))
                ->assertOk()
                ->assertSee(__('community.public.approved', [], $locale))
                ->assertSee($report->public_title)
                ->assertSee(__('community_ui.original_content', ['locale' => 'SQ'], $locale));

            $this->get(route('community.municipality', ['municipality' => $municipality->code]))
                ->assertOk()
                ->assertSee(__('community.municipality_page.statistics', [], $locale));

            $this->get(route('community.announcements.index'))
                ->assertOk()
                ->assertSee(__('community.announcements.intro', [], $locale));

            $this->get(route('community.reports.create'))
                ->assertOk()
                ->assertSee($copy['form'])
                ->assertSee(__('community_report.details.road_blocked', [], $locale));

            $this->get(route('community.reports.index'))
                ->assertOk()
                ->assertSee(__('community_ui.my_issues', [], $locale))
                ->assertSee(__('community_ui.report_count', ['count' => 1], $locale));

            $this->get(route('community.reports.show', $report))
                ->assertOk()
                ->assertSee($report->title)
                ->assertSee($report->description)
                ->assertSee(__('community_ui.original_content', ['locale' => 'SQ'], $locale));

            $this->get(route('community.map.index'))
                ->assertOk()
                ->assertSee($copy['map'])
                ->assertSee('data-issue-count-one="'.__('community_ui.issue_count_one', [], $locale).'"', false);

            $staff = User::factory()->create([
                'role' => 'municipal_staff',
                'preferred_locale' => $locale,
                'municipality_id' => $municipality->id,
            ]);
            $this->actingAs($staff)->get(route('community.staff.reports.index'))
                ->assertOk()
                ->assertSee($copy['staff']);

            $administrator = User::factory()->create([
                'role' => 'municipal_admin',
                'preferred_locale' => $locale,
                'municipality_id' => $municipality->id,
            ]);
            $this->actingAs($administrator);

            $this->get(route('community.announcements.manage'))
                ->assertOk()
                ->assertSee(__('community.announcements.manage', [], $locale));

            $this->get(route('community.announcements.create'))
                ->assertOk()
                ->assertSee(__('community_ui.announcement_category_label', [], $locale));

            $this->get(route('community.localities', ['municipality' => $municipality->id]))
                ->assertOk()
                ->assertExactJson([]);

            $staffReport = $this->publicReport($staff);
            $this->approvedTranslation($staffReport, 'title', $locale, 'Saved staff queue title '.$locale);
            $this->actingAs($staff)->get(route('community.staff.reports.index'))
                ->assertOk()
                ->assertSee('Saved staff queue title '.$locale)
                ->assertSee(__('language_intelligence.translated', [], $locale));
        }
    }

    public function test_community_map_uses_saved_public_translations_and_marks_original_text(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $citizen = User::factory()->create([
            'role' => 'citizen',
            'preferred_locale' => 'bs',
            'municipality_id' => $municipality->id,
        ]);
        $report = $this->publicReport($citizen);
        $report->forceFill(['latitude' => 42.6629, 'longitude' => 21.1655])->save();
        $this->approvedTranslation($report, 'public_title', 'bs', 'Sačuvan prijevod naslova');

        $this->actingAs($citizen)->getJson(route('community.map.data'))
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Sačuvan prijevod naslova')
            ->assertJsonPath('items.0.description', $report->public_description)
            ->assertJsonPath('items.0.translation_notices.0', 'Prevedeno · BS')
            ->assertJsonPath('items.0.translation_notices.1', __('community_ui.original_content', ['locale' => 'SQ'], 'bs'));
    }

    private function publicReport(?User $owner = null): PoliceReport
    {
        $owner ??= User::factory()->create(['role' => 'citizen']);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        return PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'community_original_locale' => 'sq',
            'user_id' => $owner->id,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'community_category_id' => $category->id,
            'category' => $category->slug,
            'title' => 'Private report title',
            'description' => 'Private report description',
            'public_title' => 'Safe public road title',
            'public_description' => 'A safe public road summary.',
            'public_location_description' => 'A public place',
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'is_public' => true,
            'public_approved_at' => now(),
        ]);
    }

    private function approvedTranslation(PoliceReport $report, string $field, string $locale, string $translatedText): void
    {
        $sourceText = (string) $report->{$field};
        ContentTranslation::create([
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => $field,
            'source_locale' => 'sq',
            'target_locale' => $locale,
            'source_hash' => hash('sha256', $sourceText),
            'generated_translation' => $translatedText,
            'translated_text' => $translatedText,
            'status' => 'approved',
            'provider' => 'openai',
            'approved_at' => now(),
        ]);
    }
}
