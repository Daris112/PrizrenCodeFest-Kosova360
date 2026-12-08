<?php

namespace App\Http\Controllers;

use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    private const TYPES = ['all', 'reports', 'activities', 'projects', 'announcements', 'municipalities'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
            'type' => ['nullable', 'string', 'in:'.implode(',', self::TYPES)],
        ]);
        $term = trim($filters['q'] ?? '');
        if (mb_strlen($term) < 2) {
            $term = '';
        }
        $type = $filters['type'] ?? 'all';
        $results = collect();
        $paginator = null;

        if (mb_strlen($term) >= 2 && $type !== 'all') {
            $paginator = $this->paginator($type, $term, $request->user());
            $results = $paginator->getCollection();
        } elseif (mb_strlen($term) >= 2) {
            foreach (array_slice(self::TYPES, 1) as $resultType) {
                $results = $results->merge(
                    $this->query($resultType, $term, $request->user())->limit(4)->get()
                        ->map(fn (object $item): array => $this->present($item)),
                );
            }
        }

        return view('search.index', compact('term', 'type', 'results', 'paginator'));
    }

    public function suggestions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $term = trim($filters['q']);
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => [], 'search_url' => route('search.index')]);
        }
        $results = collect();

        foreach (array_slice(self::TYPES, 1) as $type) {
            $results = $results->merge($this->query($type, $term, $request->user())->limit(3)->get());
        }

        return response()->json([
            'results' => $results->map(fn (object $item): array => $this->present($item))->values(),
            'search_url' => route('search.index', ['q' => $term]),
        ]);
    }

    private function paginator(string $type, string $term, ?User $user): LengthAwarePaginator
    {
        return $this->query($type, $term, $user)
            ->paginate(15)
            ->withQueryString()
            ->through(fn (object $item): array => $this->present($item));
    }

    private function query(string $type, string $term, ?User $user): Builder
    {
        $like = '%'.$term.'%';

        return match ($type) {
            'reports' => $this->reportQuery($term, $user),
            'activities' => VolunteerActivity::query()
                ->published()
                ->where('starts_at', '>=', now())
                ->when($user?->role === 'citizen', fn (Builder $query) => $query->where(function (Builder $local) use ($user): void {
                    $local->whereNull('municipality_id');
                    if ($user->municipality_id !== null) {
                        $local->orWhere('municipality_id', $user->municipality_id);
                    }
                }))
                ->with('municipality')
                ->where(fn (Builder $query) => $query->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('municipality', fn (Builder $municipality) => $municipality->where('name_en', 'like', $like)
                        ->orWhere('name_sq', 'like', $like)
                        ->orWhere('name_sr', 'like', $like)
                        ->orWhere('name_bs', 'like', $like)
                        ->orWhere('name_tr', 'like', $like)))
                ->orderBy('starts_at'),
            'projects' => CommunityProjectProposal::query()
                ->publiclyVisible()
                ->when($user?->role === 'citizen', fn (Builder $query) => $user->municipality_id === null
                    ? $query->whereRaw('1 = 0')
                    : $query->where('municipality_id', $user->municipality_id))
                ->with('municipality')
                ->where(fn (Builder $query) => $query->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('goals', 'like', $like)
                    ->orWhereHas('municipality', fn (Builder $municipality) => $municipality->where('name_en', 'like', $like)
                        ->orWhere('name_sq', 'like', $like)
                        ->orWhere('name_sr', 'like', $like)
                        ->orWhere('name_bs', 'like', $like)
                        ->orWhere('name_tr', 'like', $like)))
                ->latest('updated_at'),
            'announcements' => MunicipalityAnnouncement::query()
                ->visible()
                ->when($user?->role === 'citizen', fn (Builder $query) => $user->municipality_id === null
                    ? $query->whereRaw('1 = 0')
                    : $query->where('municipality_id', $user->municipality_id))
                ->with('municipality')
                ->where(fn (Builder $query) => $query->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('municipality', fn (Builder $municipality) => $municipality->where('name_en', 'like', $like)
                        ->orWhere('name_sq', 'like', $like)
                        ->orWhere('name_sr', 'like', $like)
                        ->orWhere('name_bs', 'like', $like)
                        ->orWhere('name_tr', 'like', $like)))
                ->latest('published_at'),
            'municipalities' => Municipality::query()
                ->where('is_active', true)
                ->when($user?->role === 'citizen', fn (Builder $query) => $query->whereKey($user->municipality_id ?? -1))
                ->where(fn (Builder $query) => $query->where('name_en', 'like', $like)
                    ->orWhere('name_sq', 'like', $like)
                    ->orWhere('name_sr', 'like', $like)
                    ->orWhere('name_bs', 'like', $like)
                    ->orWhere('name_tr', 'like', $like))
                ->orderBy('name_en'),
            default => PoliceReport::query()->whereRaw('1 = 0'),
        };
    }

    private function reportQuery(string $term, ?User $user): Builder
    {
        if ($user?->role === 'super_admin') {
            return PoliceReport::query()->whereRaw('1 = 0');
        }

        $like = '%'.$term.'%';
        $query = PoliceReport::query()->notInvalidated()->where(function (Builder $access) use ($user, $like): void {
            $access->where(function (Builder $public) use ($like): void {
                $public->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                    ->where('is_public', true)
                    ->where('status', '!=', PoliceReport::COMMUNITY_STATUS_INVALID)
                    ->whereNotNull('public_approved_at')
                    ->where(function (Builder $matching) use ($like): void {
                        $matching->where('public_title', 'like', $like)
                            ->orWhere('public_description', 'like', $like)
                            ->orWhere('public_location_description', 'like', $like);
                    });
            });

            if (! $user) {
                return;
            }

            $access->orWhere(function (Builder $owned) use ($user, $like): void {
                $owned->where('user_id', $user->id)
                    ->where('is_anonymous', false)
                    ->where(function (Builder $types) use ($user): void {
                        $types->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY);
                        if ($user->role === 'citizen') {
                            $types->orWhere('report_type', PoliceReport::REPORT_TYPE_POLICE);
                        }
                    })
                    ->where(function (Builder $matching) use ($like): void {
                        $matching->where('reference', 'like', $like)
                            ->orWhere('title', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    });
            });

            if (in_array($user->role, ['police_staff', 'police_admin', 'super_admin'], true)) {
                $access->orWhere(function (Builder $police) use ($user, $like): void {
                    $police->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
                        ->when($user->role === 'police_admin', function (Builder $scope) use ($user): void {
                            if ($user->municipality === null) {
                                $scope->whereRaw('1 = 0');
                            } else {
                                $scope->forMunicipality($user->municipality);
                            }
                        })
                        ->when($user->role === 'police_staff', fn (Builder $scope) => $scope->where('assigned_to_user_id', $user->id))
                        ->where(fn (Builder $matching) => $matching->where('reference', 'like', $like)
                            ->orWhere('title', 'like', $like)
                            ->orWhere('description', 'like', $like));
                });
            }

            if ($user->role === 'super_admin'
                || (in_array($user->role, ['municipal_staff', 'municipal_admin'], true) && $user->municipality_id !== null)) {
                $access->orWhere(function (Builder $community) use ($user, $like): void {
                    $community->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                        ->when(
                            $user->role !== 'super_admin',
                            fn (Builder $scope) => $scope->where('municipality_id', $user->municipality_id),
                        )
                        ->where(fn (Builder $matching) => $matching->where('reference', 'like', $like)
                            ->orWhere('title', 'like', $like)
                            ->orWhere('description', 'like', $like));
                });
            }
        })->with(['municipalityRecord', 'communityCategory']);

        return $query->latest();
    }

    private function present(object $item): array
    {
        if ($item instanceof PoliceReport) {
            $isPublicCommunity = $item->report_type === PoliceReport::REPORT_TYPE_COMMUNITY
                && $item->is_public
                && $item->status !== PoliceReport::COMMUNITY_STATUS_INVALID
                && $item->public_approved_at !== null;

            return [
                'type' => 'reports',
                'category' => $isPublicCommunity ? __('search.categories.community_report') : __('search.categories.report'),
                'title' => $isPublicCommunity ? ($item->public_title ?: __('search.categories.community_report')) : $item->title,
                'description' => $isPublicCommunity
                    ? Str::limit(strip_tags((string) $item->public_description), 140)
                    : $item->reference.' · '.Str::headline((string) $item->status),
                'url' => $isPublicCommunity
                    ? route('community.public-report', ['report' => $item])
                    : ($item->report_type === PoliceReport::REPORT_TYPE_POLICE
                        ? route('police.reports.show', ['report' => $item->reference])
                        : route('community.reports.show', ['report' => $item->reference])),
            ];
        }

        if ($item instanceof VolunteerActivity) {
            return [
                'type' => 'activities',
                'category' => __('search.categories.activity'),
                'title' => $item->title,
                'description' => $item->municipality?->nameFor(app()->getLocale()).' · '.$item->starts_at->translatedFormat('M j, Y'),
                'url' => route('volunteering.activities.show', $item),
            ];
        }

        if ($item instanceof CommunityProjectProposal) {
            return [
                'type' => 'projects',
                'category' => __('search.categories.project'),
                'title' => $item->title,
                'description' => $item->municipality?->nameFor(app()->getLocale()).' · '.Str::headline($item->status),
                'url' => route('projects.show', $item),
            ];
        }

        if ($item instanceof MunicipalityAnnouncement) {
            return [
                'type' => 'announcements',
                'category' => __('search.categories.announcement'),
                'title' => $item->title,
                'description' => $item->municipality?->nameFor(app()->getLocale()).' · '.Str::limit(strip_tags($item->description), 120),
                'url' => route('community.announcements.index', ['municipality' => $item->municipality_id]),
            ];
        }

        return [
            'type' => 'municipalities',
            'category' => __('search.categories.municipality'),
            'title' => $item->nameFor(app()->getLocale()),
            'description' => __('search.municipality_description'),
            'url' => route('community.municipality', ['municipality' => $item->code]),
        ];
    }
}
