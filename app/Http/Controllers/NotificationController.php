<?php

namespace App\Http\Controllers;

use App\Models\CommunityProjectProposal;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    private const PREFERENCE_CATEGORIES = [
        'police_reports',
        'community_reports',
        'volunteering',
        'projects',
        'announcements',
        'report_response_emails',
    ];

    public function index(Request $request): View
    {
        $notifications = $this->visibleNotifications($request->user())->latest()->paginate(20);
        $reportReferences = [];
        $activityIds = [];
        $projectIds = [];
        foreach ($notifications->getCollection() as $notification) {
            $data = $notification->data;
            if (isset($data['reference'])) {
                $reportReferences[] = $data['reference'];
            }
            if (isset($data['activity_id'])) {
                $activityIds[] = $data['activity_id'];
            }
            $projectId = $data['project_id'] ?? $data['proposal_id'] ?? null;
            if ($projectId !== null) {
                $projectIds[] = $projectId;
            }
        }
        $reports = PoliceReport::query()->whereIn('reference', array_unique($reportReferences))
            ->when(in_array($request->user()->role, ['municipal_admin', 'municipal_staff', 'super_admin'], true), fn ($query) => $query->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY))
            ->get()->keyBy('reference');
        $activities = VolunteerActivity::query()->whereIn('id', array_unique($activityIds))->get()->keyBy('id');
        $projects = CommunityProjectProposal::query()->whereIn('id', array_unique($projectIds))->get()->keyBy('id');
        $items = $notifications->getCollection()->map(
            fn (DatabaseNotification $notification): array => $this->present(
                $notification,
                $request->user(),
                $reports,
                $activities,
                $projects,
            ),
        );
        $notifications->setCollection($items);

        return view('notifications.index', compact('notifications'));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['count' => $this->visibleNotifications($request->user())->whereNull('read_at')->count()]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->visibleNotifications($request->user())->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->visibleNotifications($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', __('notifications.marked_all_read'));
    }

    public function preferences(Request $request): View
    {
        return view('notifications.preferences', [
            'preferences' => $request->user()->notificationPreferences(),
            'preferencesReady' => Schema::hasColumn('users', 'notification_preferences'),
            'emailDeliveryConfigured' => (bool) config('mail.report_response_delivery_enabled'),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        if (! Schema::hasColumn('users', 'notification_preferences')) {
            return back()->withErrors(['preferences' => __('notifications.migration_required')]);
        }

        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            ...collect(self::PREFERENCE_CATEGORIES)->mapWithKeys(
                fn (string $category): array => ["preferences.{$category}" => ['required', 'boolean']],
            )->all(),
        ]);
        $preferences = $request->user()->notificationPreferences();

        foreach (self::PREFERENCE_CATEGORIES as $category) {
            $preferences[$category] = in_array($request->user()->role, ['municipal_admin', 'municipal_staff', 'super_admin'], true)
                    && $category === 'police_reports'
                ? false
                : (bool) $validated['preferences'][$category];
        }

        $request->user()->forceFill(['notification_preferences' => $preferences])->save();

        return back()->with('success', __('notifications.preferences_saved'));
    }

    private function present(
        DatabaseNotification $notification,
        User $user,
        Collection $reports,
        Collection $activities,
        Collection $projects,
    ): array {
        $data = $notification->data;
        $event = (string) ($data['event'] ?? 'platform.update');
        $category = match (true) {
            str_starts_with($event, 'police_report_') => 'police_reports',
            str_starts_with($event, 'community_report_') => 'community_reports',
            str_starts_with($event, 'activity.') || str_starts_with($event, 'achievement.') => 'volunteering',
            str_starts_with($event, 'campaign.') || str_starts_with($event, 'project.') => 'projects',
            default => 'announcements',
        };
        $description = match ($event) {
            'police_report_submitted' => __('notifications.messages.police_report_submitted'),
            'community_report_submitted' => __('notifications.messages.community_report_submitted'),
            'police_report_status_changed', 'community_report_status_changed' => __('notifications.messages.status_changed', ['status' => Str::headline((string) ($data['status'] ?? 'updated'))]),
            'police_report_action_recorded' => __('police.actions.notifications.recorded', [
                'action' => __('police.actions.types.'.(string) ($data['action_type'] ?? 'investigation')),
            ]),
            'police_report_action_status_changed' => __('police.actions.notifications.status_changed', [
                'action' => __('police.actions.types.'.(string) ($data['action_type'] ?? 'investigation')),
                'status' => __('police.actions.status.'.(string) ($data['status'] ?? 'recorded')),
            ]),
            'police_report_invalidated', 'community_report_invalidated' => __('report_moderation.notification', [
                'reference' => (string) ($data['reference'] ?? ''),
                'reason' => (string) ($data['reason'] ?? ''),
            ]),
            'project.status' => __('together.notifications.project.status', [
                'status' => Str::headline((string) ($data['status'] ?? 'updated')),
            ]),
            'project.submitted' => __('together.projects.submitted_message'),
            default => __('notifications.messages.generic', ['event' => Str::headline(str_replace('.', ' ', $event))]),
        };
        $reference = isset($data['reference']) ? (string) $data['reference'] : null;

        return [
            'id' => $notification->id,
            'category' => __('notifications.categories.'.$category),
            'description' => $description,
            'reference' => $reference,
            'created_at' => $notification->created_at,
            'is_read' => $notification->read_at !== null,
            'url' => $this->relatedUrl($user, $data, $reports, $activities, $projects),
        ];
    }

    private function relatedUrl(
        User $user,
        array $data,
        Collection $reports,
        Collection $activities,
        Collection $projects,
    ): ?string {
        if (isset($data['reference'])) {
            if (in_array($data['event'] ?? null, ['police_report_invalidated', 'community_report_invalidated'], true)) {
                return null;
            }

            $report = $reports->get($data['reference']);

            if (! $report) {
                return null;
            }

            if ($report->report_type === PoliceReport::REPORT_TYPE_POLICE && $user->can('view', $report)) {
                return route('police.reports.show', ['report' => $report->reference]);
            }

            if ($report->report_type === PoliceReport::REPORT_TYPE_COMMUNITY) {
                if ($user->can('viewCommunity', $report)) {
                    return route('community.reports.show', ['report' => $report->reference]);
                }

                if ($report->is_public && $report->public_approved_at !== null) {
                    return route('community.public-report', ['report' => $report]);
                }
            }
        }

        if (isset($data['activity_id'])) {
            $activity = $activities->get($data['activity_id']);
            if ($activity && $activity->status === 'published' && $activity->approved_at !== null) {
                return route('volunteering.activities.show', $activity);
            }
        }

        $projectId = $data['project_id'] ?? $data['proposal_id'] ?? null;
        if ($projectId !== null) {
            $project = $projects->get($projectId);
            if ($project && in_array($project->status, ['approved', 'in_progress', 'completed'], true)) {
                return route('projects.show', $project);
            }
        }

        return null;
    }

    private function visibleNotifications(User $user): MorphMany
    {
        $notifications = $user->notifications();
        $notifications->where(function (Builder $query): void {
            $query->whereNull('data->event')
                ->orWhere('data->event', 'not like', 'traffic_ticket_%');
        });

        if (in_array($user->role, ['municipal_admin', 'municipal_staff'], true)) {
            $notifications->where(function (Builder $query): void {
                $query->whereNull('data->event')->orWhere(function (Builder $events): void {
                    $events->where('data->event', 'not like', 'police_report_%');
                });
            });
        } elseif ($user->role === 'super_admin') {
            $notifications->where(function (Builder $query): void {
                $query->whereNull('data->event')->orWhere(function (Builder $events): void {
                    $events->where('data->event', 'not like', 'police_report_%')
                        ->where('data->event', 'not like', 'community_report_%');
                });
            });
        }

        return $notifications;
    }
}
