<?php

namespace App\Http\Controllers;

use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\VolunteerActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MunicipalDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['municipal_staff', 'municipal_admin'], true), 403);
        abort_unless($user->municipality_id !== null, 403);

        $filters = $request->validate([
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
        ]);
        $municipalityId = $user->municipality_id;
        $municipality = $municipalityId === null
            ? null
            : Municipality::query()->where('is_active', true)->findOrFail($municipalityId);

        if (! $municipality) {
            return view('municipal.dashboard', [
                'municipality' => null,
                'stats' => [],
                'recentActivity' => collect(),
                'isMunicipalAdmin' => $user->role === 'municipal_admin',
                'isMunicipalStaff' => $user->role === 'municipal_staff',
            ]);
        }

        $reports = $municipality->reports();
        $stats = [
            'reports_total' => (clone $reports)->count(),
            'reports_new' => (clone $reports)->whereIn('status', [PoliceReport::COMMUNITY_STATUS_SUBMITTED, PoliceReport::COMMUNITY_STATUS_RECEIVED])->count(),
            'reports_processing' => (clone $reports)->whereIn('status', [
                PoliceReport::COMMUNITY_STATUS_REVIEW,
                PoliceReport::COMMUNITY_STATUS_ASSIGNED,
                PoliceReport::COMMUNITY_STATUS_SCHEDULED,
                PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            ])->count(),
            'reports_resolved' => (clone $reports)->whereIn('status', [PoliceReport::COMMUNITY_STATUS_RESOLVED, PoliceReport::COMMUNITY_STATUS_CLOSED])->count(),
            'activities_active' => VolunteerActivity::query()->where('municipality_id', $municipality->id)
                ->published()->where('starts_at', '>', now())->count(),
            'campaigns_active' => CommunityCampaign::query()->where('municipality_id', $municipality->id)
                ->published()->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->count(),
            'projects_ongoing' => in_array($user->role, ['municipal_admin', 'super_admin'], true)
                ? CommunityProjectProposal::query()->where('municipality_id', $municipality->id)->where('status', 'in_progress')->count()
                : null,
            'announcements_published' => MunicipalityAnnouncement::query()->where('municipality_id', $municipality->id)
                ->visible()->count(),
        ];

        $recentActivity = $this->recentActivity($municipality, $user->role === 'municipal_admin' || $user->role === 'super_admin');

        return view('municipal.dashboard', [
            'municipality' => $municipality,
            'stats' => $stats,
            'recentActivity' => $recentActivity,
            'isMunicipalAdmin' => $user->role === 'municipal_admin',
            'isMunicipalStaff' => $user->role === 'municipal_staff',
        ]);
    }

    private function recentActivity(Municipality $municipality, bool $canViewProjects): Collection
    {
        $activity = collect();

        $municipality->reports()->latest()->limit(5)->get(['id', 'reference', 'title', 'status', 'created_at'])
            ->each(fn (PoliceReport $report) => $activity->push([
                'type' => __('municipal.dashboard.community_report'),
                'title' => $report->reference.' · '.$report->title,
                'detail' => __('community.status.'.$report->status),
                'created_at' => $report->created_at,
            ]));

        VolunteerActivity::query()->where('municipality_id', $municipality->id)->latest()->limit(4)
            ->get(['id', 'title', 'status', 'created_at'])->each(fn (VolunteerActivity $record) => $activity->push([
                'type' => __('municipal.dashboard.volunteer_activity'),
                'title' => $record->title,
                'detail' => __('municipal.dashboard.status', ['status' => str($record->status)->headline()]),
                'created_at' => $record->created_at,
            ]));

        CommunityCampaign::query()->where('municipality_id', $municipality->id)->latest()->limit(3)
            ->get(['id', 'title', 'status', 'created_at'])->each(fn (CommunityCampaign $record) => $activity->push([
                'type' => __('municipal.dashboard.campaign'),
                'title' => $record->title,
                'detail' => __('municipal.dashboard.status', ['status' => str($record->status)->headline()]),
                'created_at' => $record->created_at,
            ]));

        if ($canViewProjects) {
            CommunityProjectProposal::query()->where('municipality_id', $municipality->id)->latest()->limit(3)
                ->get(['id', 'title', 'status', 'created_at'])->each(fn (CommunityProjectProposal $record) => $activity->push([
                    'type' => __('municipal.dashboard.project'),
                    'title' => $record->title,
                    'detail' => __('municipal.dashboard.status', ['status' => str($record->status)->headline()]),
                    'created_at' => $record->created_at,
                ]));
        }

        $announcements = MunicipalityAnnouncement::query()->where('municipality_id', $municipality->id)
            ->when(! $canViewProjects, fn ($query) => $query->visible())
            ->latest()->limit(3)
            ->get(['id', 'title', 'is_published', 'published_at', 'created_at']);
        $announcements
            ->each(fn (MunicipalityAnnouncement $record) => $activity->push([
                'type' => __('municipal.dashboard.announcement'),
                'title' => $record->title,
                'detail' => $record->is_published ? __('municipal.dashboard.published') : __('municipal.dashboard.draft'),
                'created_at' => $record->created_at,
            ]));

        return $activity->sortByDesc('created_at')->take(8)->values();
    }
}
