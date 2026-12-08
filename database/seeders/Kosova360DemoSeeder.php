<?php

namespace Database\Seeders;

use App\Models\CivicReward;
use App\Models\CommunityCampaign;
use App\Models\CommunityCategory;
use App\Models\CommunityProjectProposal;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\ProjectProgressUpdate;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Models\VolunteerActivityUpdate;
use App\Models\VolunteerRegistration;
use App\Services\CivicRewardsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class Kosova360DemoSeeder extends Seeder
{
    private const DEMO_EMAIL = 'citizen.demo@kosova360.test';

    private const IMAGE_FILES = [
        'police-equipment.png', 'police-crossing.png', 'community-waste.png', 'community-light.png',
        'project-green-loop.png', 'project-sports-court.png', 'activity-cleanup.png', 'activity-tree-planting.png',
        'campaign-clean-prizren.png', 'campaign-safer-walkways.png', 'reward-transit.png',
    ];

    public function run(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $municipalAdmin = User::query()->where('role', 'municipal_admin')->where('municipality_id', $municipality->id)->first();
        $policeAdmin = User::query()->where('role', 'police_admin')->where('municipality_id', $municipality->id)->first();

        if (! $municipalAdmin || ! $policeAdmin) {
            throw new RuntimeException('The Prizren municipal administrator and an existing police administrator are required to seed Kosova360 demo records.');
        }

        DB::transaction(function () use ($municipality, $municipalAdmin, $policeAdmin): void {
            $citizen = $this->demoCitizen($municipality);
            $this->copyDemoImages();
            $categories = CommunityCategory::query()->whereIn('slug', ['waste-dumping', 'broken-streetlights'])->get()->keyBy('slug');

            if ($categories->count() !== 2) {
                throw new RuntimeException('Run the existing community category seeder before the Kosova360 demo seeder.');
            }

            $policeReports = $this->policeReports($municipality, $citizen, $policeAdmin);
            $communityReports = $this->communityReports($municipality, $citizen, $municipalAdmin, $categories);
            $projects = $this->projects($municipality, $citizen, $municipalAdmin);
            $activities = $this->activities($municipality, $municipalAdmin, $citizen);
            $campaigns = $this->campaigns($municipality, $municipalAdmin, $activities);
            $this->announcements($municipality, $municipalAdmin);
            $this->publicUpdates($citizen, $municipalAdmin, $projects, $activities);
            $reward = $this->reward($municipality, $municipalAdmin);

            if ($communityReports[1]->wasRecentlyCreated) {
                app(CivicRewardsService::class)->reconcileCommunityReport($communityReports[1], $municipalAdmin);
            }
            if ($projects[0]->wasRecentlyCreated) {
                app(CivicRewardsService::class)->awardProject($projects[0], $municipalAdmin);
            }
            if (str_starts_with($reward->description, 'Fictional competition demonstration reward')) {
                app(CivicRewardsService::class)->requestRedemption($citizen, $reward, '6f5c21f1-2710-4f9b-8782-a23730e8a360');
            }
        });
    }

    private function demoCitizen(Municipality $municipality): User
    {
        $existing = User::query()->where('email', self::DEMO_EMAIL)->first();

        if ($existing) {
            if ($existing->role !== 'citizen' || (int) $existing->municipality_id !== (int) $municipality->id) {
                throw new RuntimeException('The reserved Kosova360 demo account exists with a different role or municipality; refusing to change it.');
            }

            return $existing;
        }

        $password = Str::random(48);
        $citizen = new User;
        $citizen->forceFill([
            'name' => 'Kosova360 Demo Citizen',
            'username' => 'kosova360-demo-citizen',
            'email' => self::DEMO_EMAIL,
            'password' => $password,
            'role' => 'citizen',
            'municipality_id' => $municipality->id,
            'preferred_locale' => 'en',
            'email_verified_at' => now(),
        ]);
        $citizen->save();

        if ($this->command) {
            $this->command->info('Demo citizen login: '.self::DEMO_EMAIL.' | Initial password: '.$password);
        }

        return $citizen;
    }

    private function copyDemoImages(): void
    {
        foreach (self::IMAGE_FILES as $filename) {
            $source = resource_path('demo-data/images/'.$filename);
            $destination = 'kosova360-demo/'.$filename;

            if (! is_file($source)) {
                throw new RuntimeException('Missing fictional demo image: '.$filename);
            }

            if (! Storage::disk('local')->exists($destination)) {
                Storage::disk('local')->put($destination, file_get_contents($source));
            }
        }
    }

    /** @return array<int, PoliceReport> */
    private function policeReports(Municipality $municipality, User $citizen, User $policeAdmin): array
    {
        $records = [
            ['DEMO-PZ-POLICE-01', 'traffic_related', 'Fictional near-miss at the Shadervan pedestrian crossing', 'A fictional competition scenario describes a vehicle failing to yield at the marked pedestrian crossing near Shadervan Square. No collision or injury occurred. No real incident or person is represented.', '42.2090500', '20.7405200', 'under_review', 'police-crossing.png', 'A reviewing officer has been assigned for this fictional demonstration. No real-world action is requested.'],
            ['DEMO-PZ-POLICE-02', 'vandalism', 'Fictional damage to a notice board beside the City Park path', 'A fictional demonstration report describes fresh marker writing on a public information board beside the City Park walking path. The report contains no identifying details and does not describe a real event.', '42.2069400', '20.7266700', 'submitted', 'police-equipment.png', 'This fictional report is awaiting initial police review. No real-world action is requested.'],
        ];
        $reports = [];

        foreach ($records as [$reference, $category, $title, $description, $latitude, $longitude, $status, $image, $update]) {
            $report = PoliceReport::query()->firstOrCreate(['reference' => $reference], [
                'report_type' => PoliceReport::REPORT_TYPE_POLICE,
                'user_id' => $citizen->id,
                'assigned_to_user_id' => $status === PoliceReport::STATUS_UNDER_REVIEW ? $policeAdmin->id : null,
                'category' => $category,
                'title' => $title,
                'description' => $description,
                'incident_date' => now()->subDays($status === PoliceReport::STATUS_UNDER_REVIEW ? 3 : 1)->toDateString(),
                'incident_time' => '16:20:00',
                'municipality' => 'Prizren',
                'municipality_id' => $municipality->id,
                'location_description' => $reference === 'DEMO-PZ-POLICE-01' ? 'Shadervan Square pedestrian crossing, Prizren' : 'City Park walking path, Prizren',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'status' => $status,
                'is_anonymous' => false,
                'police_original_locale' => 'en',
            ]);
            $reports[] = $report;

            if (! $report->wasRecentlyCreated) {
                continue;
            }

            $report->updates()->create([
                'previous_status' => null,
                'new_status' => PoliceReport::STATUS_SUBMITTED,
                'description' => 'Fictional Kosova360 competition data submitted for a software workflow demonstration only.',
                'is_internal' => true,
                'action' => 'status',
                'created_at' => now()->subDays($status === PoliceReport::STATUS_UNDER_REVIEW ? 3 : 1),
            ]);

            if ($status === PoliceReport::STATUS_UNDER_REVIEW) {
                $report->updates()->create([
                    'previous_status' => PoliceReport::STATUS_SUBMITTED,
                    'new_status' => PoliceReport::STATUS_UNDER_REVIEW,
                    'description' => $update,
                    'staff_user_id' => $policeAdmin->id,
                    'is_internal' => true,
                    'action' => 'status',
                    'created_at' => now()->subDay(),
                ]);
            }

            $this->attachment($report, $image);
        }

        return $reports;
    }

    /** @param Collection<string, CommunityCategory> $categories
     * @return array<int, PoliceReport>
     */
    private function communityReports(Municipality $municipality, User $citizen, User $municipalAdmin, $categories): array
    {
        $records = [
            ['DEMO-PZ-COMMUNITY-01', 'waste-dumping', 'Fictional waste collection concern near Bazhdarhane', 'A fictional demonstration notes several sealed household bags beside a public collection point in Bazhdarhane. No hazardous material or identifiable person is shown. The entry is illustrative and does not report an actual municipal issue.', '42.2173400', '20.7442800', 'community_submitted', 'community-waste.png', null],
            ['DEMO-PZ-COMMUNITY-02', 'broken-streetlights', 'Fictional lighting outage along the City Park path', 'A fictional demonstration describes two lights appearing unlit along a section of the City Park walking route. The detail is included to show the municipal resolution workflow; no real outage is being reported.', '42.2069400', '20.7266700', 'community_resolved', 'community-light.png', 'Fictional demonstration only: an illustrative inspection and repair have been marked complete in the sample workflow.'],
        ];
        $reports = [];

        foreach ($records as [$reference, $categorySlug, $title, $description, $latitude, $longitude, $status, $image, $resolution]) {
            $category = $categories->get($categorySlug);
            $publicTitle = 'DEMO — '.$title;
            $publicDescription = 'Fictional competition demonstration; no real event occurred and no municipal endorsement is implied. '.$description;
            $report = PoliceReport::query()->firstOrCreate(['reference' => $reference], [
                'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
                'user_id' => $citizen->id,
                'category' => $categorySlug,
                'community_category_id' => $category->id,
                'community_subcategory' => $categorySlug,
                'community_original_locale' => 'en',
                'title' => $title,
                'description' => $description,
                'incident_date' => now()->subDays($status === PoliceReport::COMMUNITY_STATUS_RESOLVED ? 12 : 2)->toDateString(),
                'municipality' => 'Prizren',
                'municipality_id' => $municipality->id,
                'locality_text' => $categorySlug === 'waste-dumping' ? 'Bazhdarhane' : 'City Park',
                'location_description' => $categorySlug === 'waste-dumping' ? 'Public collection point in Bazhdarhane, Prizren' : 'City Park walking route, Prizren',
                'public_location_description' => $categorySlug === 'waste-dumping' ? 'Bazhdarhane, Prizren' : 'City Park, Prizren',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'status' => $status,
                'is_anonymous' => false,
                'is_public' => true,
                'public_title' => $publicTitle,
                'public_description' => $publicDescription,
                'public_approved_by_user_id' => $municipalAdmin->id,
                'public_approved_at' => now()->subDay(),
                'resolution_details' => $resolution,
            ]);
            $reports[] = $report;

            if (! $report->wasRecentlyCreated) {
                continue;
            }

            $report->updates()->create([
                'previous_status' => null,
                'new_status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
                'description' => 'Fictional Kosova360 competition data submitted for a public reporting workflow demonstration.',
                'is_internal' => false,
                'action' => 'status',
                'created_at' => now()->subDays($status === PoliceReport::COMMUNITY_STATUS_RESOLVED ? 12 : 2),
            ]);

            if ($status === PoliceReport::COMMUNITY_STATUS_RESOLVED) {
                foreach ([
                    [PoliceReport::COMMUNITY_STATUS_SUBMITTED, PoliceReport::COMMUNITY_STATUS_ASSIGNED, 'Fictional sample issue accepted for municipal review.'],
                    [PoliceReport::COMMUNITY_STATUS_ASSIGNED, PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, 'Fictional sample inspection recorded.'],
                    [PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, PoliceReport::COMMUNITY_STATUS_RESOLVED, $resolution],
                ] as [$previous, $next, $message]) {
                    $report->updates()->create([
                        'previous_status' => $previous,
                        'new_status' => $next,
                        'description' => $message,
                        'staff_user_id' => $municipalAdmin->id,
                        'is_internal' => false,
                        'action' => 'status',
                    ]);
                }
            }

            $this->attachment($report, $image);
        }

        return $reports;
    }

    /** @return array<int, CommunityProjectProposal> */
    private function projects(Municipality $municipality, User $citizen, User $municipalAdmin): array
    {
        $records = [
            ['demo-prizren-project-01', 'Fictional Green Loop rest area for Parku i Qytetit', 'community', 'DEMO — Fictional planning concept only; no municipal approval, procurement or real construction is implied. Illustrative budget estimate: €18,500, subject to a future feasibility review. The concept adds shaded seating, native planting and a refill point on an existing park route.', 'Install two accessible shaded rest stops; add drought tolerant native plants; provide a maintained drinking water refill point.', 'A more comfortable park route for families, older residents and people walking between nearby neighborhoods.', 'Illustrative 6-month concept', 'completed', 'project-green-loop.png'],
            ['demo-prizren-project-02', 'Fictional neighborhood sports court refresh in Bazhdarhane', 'youth', 'DEMO — Fictional planning concept only; no municipal approval, procurement or real construction is implied. Illustrative budget estimate: €24,000, to be assessed through a future accessibility and safety review. The concept renews surface markings, seating and lighting at a neighborhood court.', 'Assess the existing surface; refresh multi-sport markings; add accessible seating and a lighting maintenance plan.', 'A safer and more welcoming shared recreation space for young people and nearby residents.', 'Illustrative 8-month concept', 'under_review', 'project-sports-court.png'],
        ];
        $projects = [];

        foreach ($records as [$slug, $title, $category, $description, $goals, $benefits, $timeline, $status, $image]) {
            $project = CommunityProjectProposal::query()->firstOrCreate(['slug' => $slug], [
                'proposer_user_id' => $citizen->id,
                'municipality_id' => $municipality->id,
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'goals' => $goals,
                'expected_benefits' => $benefits,
                'estimated_timeline' => $timeline,
                'photo_path' => 'kosova360-demo/'.$image,
                'status' => $status,
                'reviewed_by_user_id' => $status === 'completed' ? $municipalAdmin->id : null,
                'reviewed_at' => $status === 'completed' ? now()->subDays(20) : null,
            ]);
            $projects[] = $project;

            if ($project->wasRecentlyCreated) {
                $project->statusHistory()->create([
                    'actor_user_id' => $citizen->id,
                    'previous_status' => null,
                    'new_status' => 'submitted',
                    'public_message' => 'Fictional proposal submitted for a competition workflow demonstration.',
                    'created_at' => now()->subDays(30),
                ]);
                if ($status === 'completed') {
                    $project->statusHistory()->create([
                        'actor_user_id' => $municipalAdmin->id,
                        'previous_status' => 'submitted',
                        'new_status' => 'completed',
                        'public_message' => 'Fictional demonstration proposal shown as completed to illustrate project progress.',
                        'created_at' => now()->subDays(5),
                    ]);
                }
            }

        }

        return $projects;
    }

    /** @return array<int, VolunteerActivity> */
    private function activities(Municipality $municipality, User $municipalAdmin, User $citizen): array
    {
        $records = [
            ['demo-prizren-activity-01', 'Fictional City Park litter-pick morning', 'environment', 'Parku i Qytetit, Prizren', 'activity-cleanup.png', 'A fictional volunteer opportunity for a supervised park litter-pick demonstration. Participants would use gloves and collection tools supplied for the event. This listing is sample content only; it is not an actual invitation or municipal event.'],
            ['demo-prizren-activity-02', 'Fictional native tree planting session', 'tree_planting', 'City Park western path, Prizren', 'activity-tree-planting.png', 'A fictional planting activity to demonstrate registration and organizer updates. The sample plan uses locally suitable native trees and supervised planting areas. This listing is sample content only; it is not an actual invitation or municipal event.'],
        ];
        $activities = [];

        foreach ($records as $index => [$slug, $title, $category, $location, $image, $description]) {
            $start = now()->addDays($index === 0 ? 14 : 28)->setTime(9, 0);
            $activity = VolunteerActivity::query()->firstOrCreate(['slug' => $slug], [
                'organizer_user_id' => $municipalAdmin->id,
                'municipality_id' => $municipality->id,
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'location' => $location,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHours(3),
                'duration_minutes' => 180,
                'max_participants' => $index === 0 ? 20 : 16,
                'required_skills' => 'No prior experience required.',
                'participation_requirements' => 'Register in advance, wear closed-toe shoes and follow organizer instructions.',
                'safety_information' => 'Fictional event safety plan: organizer briefing, gloves and drinking water; minors require adult supervision.',
                'minimum_age' => 13,
                'adult_supervision_required' => true,
                'registration_deadline' => $start->copy()->subDays(2),
                'cover_path' => 'kosova360-demo/'.$image,
                'status' => 'published',
                'approved_by_user_id' => $municipalAdmin->id,
                'approved_at' => now()->subDay(),
            ]);
            $activities[] = $activity;

            VolunteerRegistration::query()->firstOrCreate([
                'volunteer_activity_id' => $activity->id,
                'user_id' => $citizen->id,
            ], [
                'status' => 'registered',
                'registered_at' => now()->subHours(5),
            ]);
        }

        return $activities;
    }

    /** @param array<int, VolunteerActivity> $activities
     * @return array<int, CommunityCampaign>
     */
    private function campaigns(Municipality $municipality, User $municipalAdmin, array $activities): array
    {
        $records = [
            ['demo-prizren-campaign-01', 'Fictional Keep Prizren Clean', 'campaign-clean-prizren.png', 'A fictional community campaign connecting supervised park cleanups, litter prevention information and public progress updates. Demonstration content only; no official municipal or partner endorsement is implied.', 0],
            ['demo-prizren-campaign-02', 'Fictional Safer Walkways for Everyone', 'campaign-safer-walkways.png', 'A fictional awareness campaign focused on considerate driving, visible crossings and reporting public lighting concerns. Demonstration content only; no official municipal or partner endorsement is implied.', 1],
        ];
        $campaigns = [];

        foreach ($records as [$slug, $title, $image, $description, $index]) {
            $campaign = CommunityCampaign::query()->firstOrCreate(['slug' => $slug], [
                'organizer_user_id' => $municipalAdmin->id,
                'municipality_id' => $municipality->id,
                'title' => $title,
                'description' => $description,
                'cover_path' => 'kosova360-demo/'.$image,
                'starts_on' => now()->addDays(7)->toDateString(),
                'ends_on' => now()->addDays(45)->toDateString(),
                'status' => 'published',
                'approved_by_user_id' => $municipalAdmin->id,
                'approved_at' => now()->subDay(),
            ]);
            $campaigns[] = $campaign;

            if ($campaign->wasRecentlyCreated) {
                $campaign->activities()->syncWithoutDetaching([$activities[$index]->id]);
            }
        }

        return $campaigns;
    }

    private function announcements(Municipality $municipality, User $municipalAdmin): void
    {
        foreach ([
            ['[DEMO-K360-PZ-ANN-01] Fictional park volunteer day information', 'A fictional notice explaining how a supervised public park volunteer day could be presented, including registration guidance, clothing suggestions and water access. Sample content only; this is not an official municipal notice or real scheduled event.'],
            ['[DEMO-K360-PZ-ANN-02] Fictional neighborhood lighting information', 'A fictional public information notice describing how residents can report a streetlight concern through the community reporting workflow and follow a reference number. Sample content only; this is not an official municipal notice.'],
        ] as $index => [$title, $description]) {
            MunicipalityAnnouncement::query()->firstOrCreate(['title' => $title, 'municipality_id' => $municipality->id], [
                'created_by_user_id' => $municipalAdmin->id,
                'approved_by_user_id' => $municipalAdmin->id,
                'description' => $description,
                'category' => 'notice',
                'image_path' => null,
                'published_at' => now()->subDays(2 - $index),
                'expires_at' => now()->addDays(90),
                'is_published' => true,
            ]);
        }
    }

    /** @param array<int, CommunityProjectProposal> $projects
     * @param  array<int, VolunteerActivity>  $activities
     */
    private function publicUpdates(User $citizen, User $municipalAdmin, array $projects, array $activities): void
    {
        foreach ([
            [$projects[0], 'Fictional concept review complete', 'This fictional project record shows the proposal review and public progress display. No real construction or municipal decision is represented.', 'project-green-loop.png'],
            [$projects[1], 'Fictional proposal received', 'This fictional update shows a proposal awaiting review, including its illustrative objectives and next evaluation step.', 'project-sports-court.png'],
        ] as [$project, $title, $description, $image]) {
            ProjectProgressUpdate::query()->firstOrCreate([
                'community_project_proposal_id' => $project->id,
                'title' => $title,
            ], [
                'author_user_id' => $municipalAdmin->id,
                'description' => $description,
                'photo_path' => 'kosova360-demo/'.$image,
                'is_public' => true,
            ]);
        }

        foreach ([
            [$activities[0], 'Fictional organizer update: supplies and safety briefing will be provided.'],
            [$activities[1], 'Fictional organizer update: planting areas and supervision plan are included in the sample listing.'],
        ] as [$activity, $message]) {
            VolunteerActivityUpdate::query()->firstOrCreate([
                'volunteer_activity_id' => $activity->id,
                'message' => $message,
            ], [
                'author_user_id' => $citizen->id,
                'is_public' => true,
            ]);
        }
    }

    private function reward(Municipality $municipality, User $municipalAdmin): CivicReward
    {
        $reward = CivicReward::query()->where('municipality_id', $municipality->id)
            ->where(function ($query): void {
                $query->whereRaw('LOWER(name) = ?', ['free public transport'])
                    ->orWhere('name', 'like', '%[DEMO-K360-PZ-TRANSIT]%');
            })->first();

        if (! $reward) {
            $reward = CivicReward::query()->create([
                'name' => 'Free Public Transport',
                'description' => 'Fictional competition demonstration reward representing free public transport access for eligible participating citizens. It is not an actual pass or offer and is not endorsed by Prizren Municipality or any transport operator.',
                'icon' => 'globe',
                'points_required' => 60,
                'municipality_id' => $municipality->id,
                'quantity_available' => 20,
                'is_active' => true,
                'eligibility_conditions' => ['text' => 'Fictional demonstration reward only. Redemption requests remain pending for review; no pass or travel entitlement is issued.'],
                'redemption_instructions' => 'Submit a request to demonstrate the review workflow. A pending request has no travel value and does not create a pass, booking or payment.',
                'image_path' => 'kosova360-demo/reward-transit.png',
                'created_by_user_id' => $municipalAdmin->id,
                'updated_by_user_id' => $municipalAdmin->id,
            ]);
        }

        if (! str_starts_with($reward->description, 'Fictional competition demonstration reward')) {
            return $reward;
        }

        $sourceFields = [
            'name' => [
                'en' => 'Free Public Transport',
                'sq' => 'Transport publik falas',
                'sr' => 'Besplatan javni prevoz',
                'bs' => 'Besplatan javni prijevoz',
                'tr' => 'Ücretsiz toplu taşıma',
                'rom-x-kos' => 'Transporto publiko gratis',
            ],
            'description' => [
                'en' => 'Fictional competition demonstration reward representing free public transport access for eligible participating citizens. It is not an actual pass or offer and is not endorsed by Prizren Municipality or any transport operator.',
                'sq' => 'Shpërblim fiktiv për demonstrim në garë, që paraqet qasje falas në transport publik për qytetarët pjesëmarrës që plotësojnë kushtet. Nuk është biletë apo ofertë reale dhe nuk mbështetet nga Komuna e Prizrenit apo ndonjë operator transporti.',
                'sr' => 'Fiktivna nagrada za demonstraciju na takmičenju koja predstavlja besplatan pristup javnom prevozu za građane koji ispunjavaju uslove. Nije stvarna karta ni ponuda i ne podržavaju je Opština Prizren niti bilo koji prevoznik.',
                'bs' => 'Fiktivna nagrada za demonstraciju na takmičenju koja predstavlja besplatan pristup javnom prijevozu za građane koji ispunjavaju uslove. Nije stvarna karta ni ponuda i ne podržavaju je Općina Prizren niti bilo koji prijevoznik.',
                'tr' => 'Yarışma sunumu için oluşturulmuş, uygun katılımcılara ücretsiz toplu taşıma erişimini temsil eden kurgusal bir ödüldür. Gerçek bir bilet veya teklif değildir; Prizren Belediyesi ya da herhangi bir ulaşım işletmesi tarafından sunulmamaktadır.',
                'rom-x-kos' => 'Fiktivno nagrada pala prezentacija pala konkursi. O reprezentinel javno transporto gratis pala manuša save participirinel thaj keren o uslove. Na si čači karta vaj oferta, thaj na del la o Komuna e Prizrenes ni varesavo transport operatori.',
            ],
            'redemption_instructions' => [
                'en' => 'Submit a request to demonstrate the review workflow. A pending request has no travel value and does not create a pass, booking or payment.',
                'sq' => 'Dërgoni një kërkesë për të demonstruar procesin e shqyrtimit. Kërkesa në pritje nuk ka vlerë udhëtimi dhe nuk krijon biletë, rezervim apo pagesë.',
                'sr' => 'Pošaljite zahtev radi prikaza postupka pregleda. Zahtev na čekanju nema vrednost za putovanje i ne stvara kartu, rezervaciju niti plaćanje.',
                'bs' => 'Pošaljite zahtjev radi prikaza postupka pregleda. Zahtjev na čekanju nema vrijednost za putovanje i ne stvara kartu, rezervaciju niti plaćanje.',
                'tr' => 'İnceleme sürecini göstermek için bir talep gönderin. Bekleyen talebin ulaşım değeri yoktur; bilet, rezervasyon veya ödeme oluşturmaz.',
                'rom-x-kos' => 'Bičhaven e mangavipe pala te sikaves o dikhipen. O mangavipe ande ašaribe na del dromutno barvalipe thaj na kerel karta, rezervacija vaj poťinibe.',
            ],
        ];

        foreach ($sourceFields as $field => $translations) {
            $english = $translations['en'];
            $hash = hash('sha256', $english);
            foreach ($translations as $locale => $text) {
                ContentTranslation::query()->firstOrCreate([
                    'content_type' => 'civic_reward',
                    'content_id' => $reward->id,
                    'field' => $field,
                    'source_hash' => $hash,
                    'target_locale' => $locale,
                ], [
                    'source_locale' => 'en',
                    'generated_translation' => $text,
                    'translated_text' => $locale === 'en' ? $text : null,
                    'status' => $locale === 'en' ? 'approved' : 'needs_review',
                    'provider' => 'manual_demo',
                    'reviewer_id' => null,
                    'approved_at' => null,
                ]);
            }
        }

        return $reward;
    }

    private function attachment(PoliceReport $report, string $filename): void
    {
        $report->attachments()->firstOrCreate([
            'path' => 'kosova360-demo/'.$filename,
        ], [
            'disk' => 'local',
            'original_name' => $filename,
            'mime_type' => 'image/png',
            'size' => Storage::disk('local')->size('kosova360-demo/'.$filename),
        ]);
    }
}
