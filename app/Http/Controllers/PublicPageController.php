<?php

namespace App\Http\Controllers;

use App\Models\CommunityCategory;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicPageController extends Controller
{
    public function police(): View
    {
        return $this->placeholder('pages.police');
    }

    public function community(): View
    {
        return $this->placeholder('pages.community');
    }

    public function volunteering(): View
    {
        return $this->placeholder('pages.volunteering');
    }

    public function activities(): View
    {
        return $this->placeholder('pages.activities');
    }

    public function projects(): View
    {
        return $this->placeholder('pages.projects');
    }

    public function smart(Request $request): View
    {
        $user = $request->user();
        $lockedMunicipality = $user?->role !== 'citizen' && $this->usesAssignedMunicipality($user);
        $filters = $request->validate(['municipality' => ['nullable', 'integer', 'exists:municipalities,id']]);
        $municipalityId = $lockedMunicipality ? $user->municipality_id : ($filters['municipality'] ?? null);
        $municipality = $municipalityId === null
            ? null
            : Municipality::query()->where('is_active', true)->findOrFail($municipalityId);
        $municipalities = Municipality::query()->where('is_active', true)
            ->when($lockedMunicipality, fn ($query) => $municipalityId === null ? $query->whereRaw('1 = 0') : $query->whereKey($municipalityId))
            ->orderBy('name_en')->get();

        $issues = $this->publicCommunityIssues();
        $projects = CommunityProjectProposal::query()->publiclyVisible();
        $activities = VolunteerActivity::query()->published()->where(function ($query): void {
            $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
        });
        $announcements = MunicipalityAnnouncement::query()->visible();
        if ($municipalityId !== null) {
            $issues->where('municipality_id', $municipalityId);
            $projects->where('municipality_id', $municipalityId);
            $activities->where(fn ($query) => $query->whereNull('municipality_id')->orWhere('municipality_id', $municipalityId));
            $announcements->where('municipality_id', $municipalityId);
        } elseif ($lockedMunicipality) {
            $issues->whereRaw('1 = 0');
            $projects->whereRaw('1 = 0');
            $activities->whereNull('municipality_id');
            $announcements->whereRaw('1 = 0');
        }

        return view('smart.index', [
            'municipalities' => $municipalities,
            'categories' => CommunityCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'municipality' => $municipality,
            'municipalityScopeLocked' => $lockedMunicipality,
            'needsMunicipality' => $user?->role === 'citizen' && $municipalityId === null,
            'stats' => [
                'community_issues' => $issues->count(),
                'community_projects' => $projects->count(),
                'volunteer_activities' => $activities->count(),
                'announcements' => $announcements->count(),
            ],
            'announcements' => (clone $announcements)->with('municipality')->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function smartData(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'category' => ['nullable', 'string', 'max:48'],
            'source' => ['nullable', 'in:all,community,volunteering,municipality'],
            'status' => ['nullable', 'string', 'max:48'],
            'q' => ['nullable', 'string', 'max:100'],
            'layer' => ['nullable', 'in:all,community_issue,community_project,volunteer_activity,announcement'],
        ]);
        $user = $request->user();
        $lockedMunicipality = $user?->role !== 'citizen' && $this->usesAssignedMunicipality($user);
        $municipalityId = $lockedMunicipality ? $user->municipality_id : ($filters['municipality'] ?? null);
        $unassignedInstitutionalUser = $lockedMunicipality && $municipalityId === null && $user->role !== 'citizen';
        $unassignedCitizen = $lockedMunicipality && $municipalityId === null && $user->role === 'citizen';
        $category = $filters['category'] ?? null;
        $source = $filters['source'] ?? null;
        $status = $filters['status'] ?? null;
        $query = trim($filters['q'] ?? '');
        $layer = $filters['layer'] ?? 'all';

        $items = collect();
        $canSeeExactCommunityCoordinates = in_array($user?->role, ['municipal_admin', 'municipal_staff'], true);

        if ($user?->role !== 'super_admin' && in_array($layer, ['all', 'community_issue'], true)) {
            $issues = $this->publicCommunityIssues()
                ->with('municipalityRecord', 'communityCategory')
                ->when($unassignedInstitutionalUser || $unassignedCitizen, fn ($builder) => $builder->whereRaw('1 = 0'))
                ->when($municipalityId, fn ($queryBuilder) => $queryBuilder->where('municipality_id', $municipalityId))
                ->when($category && $category !== 'all', fn ($queryBuilder) => $queryBuilder->where('community_category_id', $category))
                ->when($status && $status !== 'all', fn ($queryBuilder) => $queryBuilder->where('status', $status))
                ->when($query !== '', fn ($queryBuilder) => $queryBuilder->where(function ($innerQuery) use ($query): void {
                    $innerQuery->where('public_title', 'like', "%{$query}%")
                        ->orWhere('public_description', 'like', "%{$query}%")
                        ->orWhere('public_location_description', 'like', "%{$query}%")
                        ->orWhereHas('municipalityRecord', fn (Builder $municipality) => $municipality
                            ->where('name_en', 'like', "%{$query}%")
                            ->orWhere('name_sq', 'like', "%{$query}%")
                            ->orWhere('name_sr', 'like', "%{$query}%"));
                }))
                ->latest('public_approved_at')
                ->limit(250)
                ->get();

            foreach ($issues as $issue) {
                $items->push([
                    'id' => $issue->id,
                    'type' => 'community_issue',
                    'title' => $issue->public_title,
                    'category' => $issue->communityCategory?->nameFor(app()->getLocale()) ?? __('smart.community_issue'),
                    'category_label' => $issue->communityCategory?->nameFor(app()->getLocale()) ?? __('smart.community_issue'),
                    'category_slug' => $issue->communityCategory?->slug ?? 'community-issue',
                    'municipality' => $issue->municipalityRecord?->nameFor(app()->getLocale()),
                    'municipality_id' => $issue->municipality_id,
                    'latitude' => $canSeeExactCommunityCoordinates || $issue->user_id === $user?->id
                        ? $issue->latitude
                        : round((float) $issue->latitude, 3),
                    'longitude' => $canSeeExactCommunityCoordinates || $issue->user_id === $user?->id
                        ? $issue->longitude
                        : round((float) $issue->longitude, 3),
                    'location' => $issue->public_location_description,
                    'description' => Str::limit(strip_tags((string) $issue->public_description), 180),
                    'status' => $issue->status,
                    'status_label' => $this->smartStatusLabel('community_issue', $issue->status),
                    'published_at' => $issue->public_approved_at?->locale(app()->getLocale())->translatedFormat('d M Y'),
                    'source' => 'My Community',
                    'source_label' => __('smart_page.my_community'),
                    'source_key' => 'community',
                    'url' => route('community.public-report', ['report' => $issue]),
                ]);
            }
        }

        if (in_array($layer, ['all', 'community_project'], true)) {
            $projects = CommunityProjectProposal::query()
                ->publiclyVisible()
                ->with('municipality', 'locality')
                ->when($unassignedInstitutionalUser || $unassignedCitizen, fn ($builder) => $builder->whereRaw('1 = 0'))
                ->when($municipalityId, fn ($queryBuilder) => $queryBuilder->where('municipality_id', $municipalityId))
                ->when($category && $category !== 'all', fn ($queryBuilder) => $queryBuilder->where('category', $category))
                ->when($status && $status !== 'all', fn ($queryBuilder) => $queryBuilder->where('status', $status))
                ->when($query !== '', fn ($queryBuilder) => $queryBuilder->where(function ($innerQuery) use ($query): void {
                    $innerQuery->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%")
                        ->orWhere('goals', 'like', "%{$query}%");
                }))
                ->latest('updated_at')
                ->limit(250)
                ->get();

            foreach ($projects as $project) {
                $items->push([
                    'id' => $project->id,
                    'type' => 'community_project',
                    'title' => $project->title,
                    'category' => ucfirst(str_replace('_', ' ', $project->category ?? 'Community project')),
                    'category_label' => $this->smartCategoryLabel('project', (string) $project->category),
                    'municipality' => $project->municipality?->nameFor(app()->getLocale()),
                    'municipality_id' => $project->municipality_id,
                    'location' => $project->locality?->name,
                    'description' => Str::limit(strip_tags((string) $project->description), 180),
                    'status' => $project->status,
                    'status_label' => $this->smartStatusLabel('project', $project->status),
                    'published_at' => $project->updated_at?->locale(app()->getLocale())->translatedFormat('d M Y'),
                    'source' => 'Together Kosovo',
                    'source_label' => __('smart_page.together_kosovo'),
                    'source_key' => 'volunteering',
                    'url' => route('projects.show', ['proposal' => $project]),
                ]);
            }
        }

        if (in_array($layer, ['all', 'volunteer_activity'], true)) {
            $activities = VolunteerActivity::query()
                ->published()
                ->with('municipality')
                ->when($unassignedInstitutionalUser, fn ($builder) => $builder->whereRaw('1 = 0'))
                ->when($municipalityId, fn ($queryBuilder) => $queryBuilder->where(function ($scope) use ($municipalityId): void {
                    $scope->whereNull('municipality_id')->orWhere('municipality_id', $municipalityId);
                }))
                ->when($category && $category !== 'all', fn ($queryBuilder) => $queryBuilder->where('category', $category))
                ->when($status && $status !== 'all', fn ($queryBuilder) => $queryBuilder->where('status', $status))
                ->when($query !== '', fn ($queryBuilder) => $queryBuilder->where(function ($innerQuery) use ($query): void {
                    $innerQuery->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%")
                        ->orWhere('location', 'like', "%{$query}%");
                }))
                ->where(function ($queryBuilder): void {
                    $queryBuilder->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                })
                ->latest('starts_at')
                ->limit(250)
                ->get();

            foreach ($activities as $activity) {
                $items->push([
                    'id' => $activity->id,
                    'type' => 'volunteer_activity',
                    'title' => $activity->title,
                    'category' => ucfirst(str_replace('_', ' ', $activity->category ?? 'Community support')),
                    'category_label' => $this->smartCategoryLabel('activity', (string) $activity->category),
                    'municipality' => $activity->municipality?->nameFor(app()->getLocale()) ?? __('smart.nationwide'),
                    'municipality_id' => $activity->municipality_id,
                    'location' => $activity->location ?: 'Kosovo',
                    'description' => Str::limit(strip_tags((string) $activity->description), 180),
                    'status' => 'upcoming',
                    'status_label' => $this->smartStatusLabel('activity', 'upcoming'),
                    'published_at' => $activity->starts_at?->locale(app()->getLocale())->translatedFormat('d M Y'),
                    'source' => 'Together Kosovo',
                    'source_label' => __('smart_page.together_kosovo'),
                    'source_key' => 'volunteering',
                    'url' => route('volunteering.activities.show', ['activity' => $activity]),
                ]);
            }
        }

        if (in_array($layer, ['all', 'announcement'], true)) {
            $announcements = MunicipalityAnnouncement::query()
                ->visible()
                ->with('municipality')
                ->when($unassignedInstitutionalUser || $unassignedCitizen, fn ($builder) => $builder->whereRaw('1 = 0'))
                ->when($municipalityId, fn ($queryBuilder) => $queryBuilder->where('municipality_id', $municipalityId))
                ->when($category && $category !== 'all', fn ($queryBuilder) => $queryBuilder->where('category', $category))
                ->when($status && $status !== 'all', fn ($queryBuilder) => $queryBuilder->where('is_published', $status === 'published'))
                ->when($query !== '', fn ($queryBuilder) => $queryBuilder->where(function ($innerQuery) use ($query): void {
                    $innerQuery->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%");
                }))
                ->latest('published_at')
                ->limit(250)
                ->get();

            foreach ($announcements as $announcement) {
                $items->push([
                    'id' => $announcement->id,
                    'type' => 'announcement',
                    'title' => $announcement->title,
                    'category' => ucfirst(str_replace('_', ' ', $announcement->category ?? 'Announcement')),
                    'category_label' => $this->smartCategoryLabel('announcement', (string) $announcement->category),
                    'municipality' => $announcement->municipality?->nameFor(app()->getLocale()),
                    'municipality_id' => $announcement->municipality_id,
                    'location' => null,
                    'description' => Str::limit(strip_tags((string) $announcement->description), 180),
                    'status' => 'published',
                    'status_label' => $this->smartStatusLabel('announcement', 'published'),
                    'published_at' => $announcement->published_at?->locale(app()->getLocale())->translatedFormat('d M Y'),
                    'source' => 'Municipal services',
                    'source_label' => __('smart_page.municipal_notices'),
                    'source_key' => 'municipality',
                    'url' => route('community.announcements.index', ['municipality' => $announcement->municipality_id]),
                ]);
            }
        }

        $items = $items->filter(function (array $item) use ($source, $layer): bool {
            if ($source && $source !== 'all' && ($item['source_key'] ?? '') !== $source) {
                return false;
            }

            if ($layer !== 'all' && $item['type'] !== $layer) {
                return false;
            }

            return ! empty($item['title']);
        })->values();

        $summary = [
            'visible_count' => $items->count(),
            'markers' => $items->filter(fn (array $item): bool => $this->hasPublicCoordinates($item))->count(),
            'sources' => $items->pluck('source')->unique()->values()->all(),
            'per_category_limit' => 250,
        ];

        return response()->json([
            'items' => $items,
            'summary' => $summary,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function track(): View
    {
        return $this->placeholder('pages.track');
    }

    public function login(): View
    {
        return $this->placeholder('pages.login');
    }

    public function register(): View
    {
        return $this->placeholder('pages.register');
    }

    public function privacy(): View
    {
        return $this->placeholder('pages.privacy');
    }

    public function terms(): View
    {
        return $this->placeholder('pages.terms');
    }

    public function accessibility(): View
    {
        return $this->placeholder('pages.accessibility');
    }

    public function contact(): View
    {
        return $this->placeholder('pages.contact');
    }

    private function publicCommunityIssues(): Builder
    {
        return PoliceReport::query()
            ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
            ->where('is_public', true)
            ->where('status', '!=', PoliceReport::COMMUNITY_STATUS_INVALID)
            ->whereNotNull('public_approved_at')
            ->whereNotNull('public_title')
            ->whereNotNull('public_description')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180]);
    }

    private function usesAssignedMunicipality(?User $user): bool
    {
        return in_array($user?->role, ['citizen', 'municipal_staff', 'municipal_admin'], true);
    }

    private function hasPublicCoordinates(array $item): bool
    {
        if (! is_numeric($item['latitude'] ?? null) || ! is_numeric($item['longitude'] ?? null)) {
            return false;
        }

        $latitude = (float) $item['latitude'];
        $longitude = (float) $item['longitude'];

        return $latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180;
    }

    private function smartCategoryLabel(string $type, string $category): string
    {
        $translationKey = match ($type) {
            'project' => 'smart_categories.project.'.$category,
            'activity' => 'smart_categories.activity.'.$category,
            'announcement' => 'community_ui.announcement_category.'.$category,
            default => null,
        };

        if ($translationKey !== null) {
            $translation = __($translationKey);
            if ($translation !== $translationKey) {
                return $translation;
            }
        }

        return $category === '' ? __('smart_page.public_information_label') : Str::headline($category);
    }

    private function smartStatusLabel(string $type, string $status): string
    {
        $translationKey = match ($type) {
            'community_issue' => 'community.status.'.$status,
            'project' => 'smart_categories.status.project.'.$status,
            'activity' => 'smart_categories.status.activity.'.$status,
            'announcement' => 'smart_page.published',
            default => null,
        };

        if ($translationKey !== null) {
            $translation = __($translationKey);
            if ($translation !== $translationKey) {
                return $translation;
            }
        }

        return Str::headline($status);
    }

    private function placeholder(string $translationKey): View
    {
        return view('public-placeholder', [
            'page' => __($translationKey),
            'current' => request()->route()?->getName(),
        ]);
    }
}
