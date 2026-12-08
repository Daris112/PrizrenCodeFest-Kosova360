<?php

namespace App\Services\AI;

use App\Models\CommunityCampaign;
use App\Models\CommunityCategory;
use App\Models\CommunityProjectProposal;
use App\Models\MunicipalityAnnouncement;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Support\CommunityReportCategories;
use Illuminate\Support\Str;

class AssistantKnowledgeService
{
    /** @return array<string, mixed> */
    public function for(?User $user): array
    {
        $municipalityId = $user !== null && in_array($user->role, ['citizen', 'municipal_admin', 'municipal_staff'], true)
            ? $user->municipality_id
            : null;

        $categories = CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get();

        return [
            'verified_navigation' => [
                ['label' => 'Community problem reports', 'url' => route('community.reports.create'), 'access' => 'signed-in citizens'],
                ['label' => 'Published community reports', 'url' => route('community.directory'), 'access' => 'public'],
                ['label' => 'Police Services', 'url' => route('police.index'), 'access' => 'public'],
                ['label' => 'Secure police report form', 'url' => route('police.reports.create'), 'access' => 'public'],
                ['label' => 'My submissions and activity', 'url' => route('activity.index'), 'access' => 'signed-in users'],
                ['label' => 'Together Kosovo', 'url' => route('volunteering.index'), 'access' => 'public'],
                ['label' => 'Volunteer activities', 'url' => route('volunteering.activities'), 'access' => 'public'],
                ['label' => 'Community campaigns', 'url' => route('volunteering.campaigns'), 'access' => 'public'],
                ['label' => 'Community projects', 'url' => route('projects.index'), 'access' => 'public'],
                ['label' => 'Municipal announcements', 'url' => route('community.announcements.index'), 'access' => 'public'],
                ['label' => 'Smart Kosovo', 'url' => route('smart.index'), 'access' => 'public'],
                ['label' => 'My Community', 'url' => route('community.index'), 'access' => 'public'],
            ],
            'community_categories' => $categories->map(fn (CommunityCategory $category): array => [
                'id' => $category->id,
                'slug' => $category->slug,
                'label' => $category->nameFor(app()->getLocale()),
                'subcategories' => array_keys(CommunityReportCategories::subcategories($category->slug)),
                'detail_fields' => CommunityReportCategories::detailFields($category->slug),
            ])->all(),
            'public_information' => $municipalityId === null ? [] : [
                'announcements' => MunicipalityAnnouncement::query()->visible()->where('municipality_id', $municipalityId)
                    ->latest('published_at')->limit(8)->get(['title', 'description', 'category', 'published_at'])
                    ->map(fn (MunicipalityAnnouncement $announcement): array => [
                        'title' => $announcement->title,
                        'description' => Str::limit(strip_tags($announcement->description), 500),
                        'category' => $announcement->category,
                        'published_at' => $announcement->published_at?->toDateString(),
                    ])->all(),
                'approved_projects' => CommunityProjectProposal::query()->publiclyVisible()->where('municipality_id', $municipalityId)
                    ->latest()->limit(8)->get(['title', 'description', 'status'])
                    ->map(fn (CommunityProjectProposal $project): array => [
                        'title' => $project->title,
                        'description' => Str::limit(strip_tags($project->description), 350),
                        'status' => $project->status,
                    ])->all(),
                'volunteer_activities' => VolunteerActivity::query()->published()->where('municipality_id', $municipalityId)
                    ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(8)->get(['title', 'description', 'starts_at', 'location'])
                    ->map(fn (VolunteerActivity $activity): array => [
                        'title' => $activity->title,
                        'description' => Str::limit(strip_tags($activity->description), 350),
                        'starts_at' => $activity->starts_at?->toIso8601String(),
                        'location' => $activity->location,
                    ])->all(),
                'campaigns' => CommunityCampaign::query()->published()->where('municipality_id', $municipalityId)
                    ->where('ends_on', '>=', today())->orderBy('starts_on')->limit(8)->get(['title', 'description', 'starts_on', 'ends_on'])
                    ->map(fn (CommunityCampaign $campaign): array => [
                        'title' => $campaign->title,
                        'description' => Str::limit(strip_tags($campaign->description), 350),
                        'starts_on' => $campaign->starts_on?->toDateString(),
                        'ends_on' => $campaign->ends_on?->toDateString(),
                    ])->all(),
            ],
        ];
    }
}
