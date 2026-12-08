<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordActivityAttendanceRequest;
use App\Http\Requests\RegisterForActivityRequest;
use App\Http\Requests\ReviewCommunityProjectRequest;
use App\Http\Requests\StoreActivityUpdateRequest;
use App\Http\Requests\StoreCommunityCampaignRequest;
use App\Http\Requests\StoreCommunityProjectRequest;
use App\Http\Requests\StoreProjectProgressRequest;
use App\Http\Requests\StoreVolunteerActivityRequest;
use App\Http\Requests\StoreVolunteerProfileRequest;
use App\Http\Requests\UpdateVolunteerActivityRewardRequest;
use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\ProjectProgressUpdate;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Models\VolunteerCertificate;
use App\Models\VolunteerProfile;
use App\Models\VolunteerRegistration;
use App\Notifications\TogetherKosovoNotification;
use App\Services\CivicRewardsService;
use App\Services\CommunityProjectService;
use App\Services\VolunteerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TogetherKosovoController extends Controller
{
    public function __construct(
        private readonly VolunteerService $volunteers,
        private readonly CommunityProjectService $projects,
        private readonly CivicRewardsService $civicRewards,
    ) {}

    public function index(Request $request): View
    {
        $citizen = $request->user()?->role === 'citizen';
        $municipalityId = $citizen ? $request->user()->municipality_id : null;

        return view('together.index', [
            'citizenMunicipality' => $citizen ? $request->user()->municipality : null,
            'needsMunicipality' => $citizen && $request->user()->municipality_id === null,
            'activities' => VolunteerActivity::query()->published()->where('starts_at', '>', now())
                ->when($citizen, fn ($query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipalityId))
                ->with('municipality')->withCount(['registrations' => fn ($query) => $query->where('status', 'registered')])
                ->orderBy('starts_at')->limit(3)->get(),
            'campaigns' => CommunityCampaign::query()->published()->whereDate('ends_on', '>=', today())
                ->when($citizen, fn ($query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipalityId))
                ->with('municipality')->orderBy('starts_on')->limit(3)->get(),
            'totals' => [
                'activities' => VolunteerActivity::query()->published()->where('starts_at', '>', now())
                    ->when($citizen, fn ($query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipalityId))->count(),
                'verified_hours' => (int) floor(DB::table('activity_attendances')->where('is_verified', true)->where('attended', true)->sum('verified_minutes') / 60),
                'municipalities' => Municipality::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function activities(Request $request): View
    {
        $citizen = $request->user()?->role === 'citizen';
        $municipality = $citizen ? $request->user()->municipality : null;
        $filters = $request->validate([
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'category' => ['nullable', 'string', 'in:'.implode(',', VolunteerActivity::CATEGORIES)],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'availability' => ['nullable', 'in:available,full'],
            'organizer' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:soonest,latest'],
        ]);

        $activities = VolunteerActivity::query()->published()->where('starts_at', '>', now())
            ->with('municipality')
            ->when($citizen, fn ($query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipality?->id))
            ->withCount(['registrations' => fn ($query) => $query->where('status', 'registered')])
            ->when(! $citizen && ($filters['municipality'] ?? null), fn ($query, $id) => $query->where('municipality_id', $id))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('starts_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('starts_at', '<=', $date))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(function ($search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('title', 'like', $like)->orWhere('description', 'like', $like);
            }))
            ->when($filters['organizer'] ?? null, fn ($query, $organizer) => $query->whereHas(
                'organizer',
                fn ($related) => $related->where('name', 'like', '%'.$organizer.'%'),
            ))
            ->when(($filters['availability'] ?? null) === 'available', fn ($query) => $query->where(function ($availability): void {
                $availability->whereNull('max_participants')
                    ->orWhereRaw('(select count(*) from volunteer_registrations where volunteer_registrations.volunteer_activity_id = volunteer_activities.id and volunteer_registrations.status = ?) < volunteer_activities.max_participants', ['registered']);
            }))
            ->when(($filters['availability'] ?? null) === 'full', fn ($query) => $query
                ->whereNotNull('max_participants')
                ->whereRaw('(select count(*) from volunteer_registrations where volunteer_registrations.volunteer_activity_id = volunteer_activities.id and volunteer_registrations.status = ?) >= volunteer_activities.max_participants', ['registered']))
            ->when(($filters['sort'] ?? 'soonest') === 'latest', fn ($query) => $query->latest('starts_at'), fn ($query) => $query->orderBy('starts_at'))
            ->paginate(12)
            ->withQueryString();

        return view('together.activities.index', [
            'activities' => $activities,
            'municipalities' => $citizen ? collect() : Municipality::query()->where('is_active', true)->orderBy('name_en')->get(),
            'categories' => VolunteerActivity::CATEGORIES,
            'filters' => $filters,
            'citizenMunicipality' => $municipality,
            'needsMunicipality' => $citizen && ! $municipality,
        ]);
    }

    public function showActivity(VolunteerActivity $activity): View
    {
        abort_unless($activity->status === 'published' && $activity->approved_at !== null, 404);
        $this->authorizeCitizenContentMunicipality($activity->municipality_id, true);
        $activity->load(['municipality', 'campaigns', 'updates' => fn ($query) => $query->where('is_public', true)->latest()]);
        $activity->loadCount(['registrations' => fn ($query) => $query->where('status', 'registered')]);

        $registration = auth()->check()
            ? $activity->registrations()->with('attendance')->where('user_id', auth()->id())->first()
            : null;

        return view('together.activities.show', compact('activity', 'registration'));
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $profile = $user->volunteerProfile;
        $registrations = $user->volunteerRegistrations()->with(['activity.municipality', 'attendance'])
            ->latest('registered_at')->paginate(10);
        $certificates = $user->volunteerCertificates()->latest('issued_at')->get();
        $minutes = DB::table('activity_attendances')
            ->join('volunteer_registrations', 'volunteer_registrations.id', '=', 'activity_attendances.volunteer_registration_id')
            ->where('volunteer_registrations.user_id', $user->id)
            ->where('activity_attendances.is_verified', true)
            ->where('activity_attendances.attended', true)
            ->sum('activity_attendances.verified_minutes');

        return view('together.dashboard', [
            'profile' => $profile,
            'citizenMunicipality' => $user->role === 'citizen' ? $user->municipality : null,
            'needsMunicipality' => $user->role === 'citizen' && $user->municipality_id === null,
            'registrations' => $registrations,
            'certificates' => $certificates,
            'achievements' => $user->volunteerAchievements()->orderByPivot('awarded_at', 'desc')->get(),
            'verifiedMinutes' => (int) $minutes,
            'notifications' => $user->notifications()->latest()->limit(10)->get(),
        ]);
    }

    public function markNotificationRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }

    public function saveProfile(StoreVolunteerProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $profile = $request->user()->volunteerProfile;
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('together/profiles', 'local');
        }
        unset($data['photo']);
        $data['is_public'] = (bool) ($data['is_public'] ?? false);
        $data['interests'] = $data['interests'] ?? [];

        $request->user()->volunteerProfile()->updateOrCreate(['user_id' => $request->user()->id], $data);
        if ($profile?->photo_path && isset($data['photo_path'])) {
            Storage::disk('local')->delete($profile->photo_path);
        }

        return back()->with('success', __('together.profile.saved'));
    }

    public function volunteers(): View
    {
        $profiles = VolunteerProfile::query()
            ->where('is_public', true)
            ->with(['user', 'municipality'])
            ->latest()
            ->paginate(24);

        return view('together.volunteers.index', compact('profiles'));
    }

    public function showVolunteer(User $volunteer): View
    {
        $profile = $volunteer->volunteerProfile;
        abort_unless($profile?->is_public === true, 404);
        $minutes = DB::table('activity_attendances')
            ->join('volunteer_registrations', 'volunteer_registrations.id', '=', 'activity_attendances.volunteer_registration_id')
            ->where('volunteer_registrations.user_id', $volunteer->id)
            ->where('activity_attendances.is_verified', true)
            ->where('activity_attendances.attended', true)
            ->sum('activity_attendances.verified_minutes');

        return view('together.volunteers.show', [
            'volunteer' => $volunteer,
            'profile' => $profile->load('municipality'),
            'achievements' => $volunteer->volunteerAchievements()->orderByPivot('awarded_at', 'desc')->get(),
            'verifiedMinutes' => (int) $minutes,
        ]);
    }

    public function profilePhoto(Request $request, User $volunteer): StreamedResponse
    {
        $profile = $volunteer->volunteerProfile;
        abort_unless($profile?->photo_path, 404);
        abort_unless($profile->is_public || $request->user()?->id === $volunteer->id, 404);

        return Storage::disk('local')->response($profile->photo_path);
    }

    public function organizerDashboard(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->can('create', VolunteerActivity::class), 403);
        $municipalityContext = $user->role === 'super_admin'
            ? $request->validate(['municipality_id' => ['nullable', 'integer', 'exists:municipalities,id']])['municipality_id'] ?? null
            : null;

        $activities = VolunteerActivity::query()
            ->when($user->role === 'super_admin' && $municipalityContext !== null, fn ($query) => $query->where('municipality_id', $municipalityContext))
            ->when($user->role !== 'super_admin', function ($query) use ($user): void {
                $query->where(function ($scope) use ($user): void {
                    $scope->where('organizer_user_id', $user->id);
                    if ($user->municipality_id !== null) {
                        $scope->orWhere('municipality_id', $user->municipality_id);
                    }
                });
            })
            ->with('municipality')
            ->withCount(['registrations' => fn ($query) => $query->where('status', 'registered')])
            ->latest()->paginate(15);

        $pending = in_array($user->role, ['municipal_admin', 'super_admin'], true)
            ? VolunteerActivity::query()->where('status', 'pending_review')
                ->when($user->role === 'municipal_admin', fn ($query) => $query->where('municipality_id', $user->municipality_id))
                ->when($user->role === 'super_admin' && $municipalityContext !== null, fn ($query) => $query->where('municipality_id', $municipalityContext))
                ->where('organizer_user_id', '!=', $user->id)
                ->with('municipality', 'organizer')->latest()->get()
            : collect();

        $campaigns = CommunityCampaign::query()
            ->when($user->role === 'super_admin' && $municipalityContext !== null, fn ($query) => $query->where('municipality_id', $municipalityContext))
            ->when($user->role !== 'super_admin', function ($query) use ($user): void {
                $query->where(function ($scope) use ($user): void {
                    $scope->where('organizer_user_id', $user->id);
                    if ($user->municipality_id !== null) {
                        $scope->orWhere('municipality_id', $user->municipality_id);
                    }
                });
            })
            ->with('municipality')->latest()->get();
        $pendingCampaigns = in_array($user->role, ['municipal_admin', 'super_admin'], true)
            ? CommunityCampaign::query()->where('status', 'pending_review')
                ->when($user->role === 'municipal_admin', fn ($query) => $query->where('municipality_id', $user->municipality_id))
                ->when($user->role === 'super_admin' && $municipalityContext !== null, fn ($query) => $query->where('municipality_id', $municipalityContext))
                ->where('organizer_user_id', '!=', $user->id)
                ->with(['municipality', 'organizer'])->latest()->get()
            : collect();

        return view('together.organizer.index', compact('activities', 'pending', 'campaigns', 'pendingCampaigns', 'municipalityContext'));
    }

    public function createActivity(Request $request): View
    {
        abort_unless($request->user()->can('create', VolunteerActivity::class), 403);
        $municipalityContext = in_array($request->user()->role, ['municipal_admin', 'municipal_staff'], true)
            ? $request->user()->municipality_id
            : ($request->user()->role === 'super_admin'
                ? ($request->validate(['municipality_id' => ['nullable', 'integer', 'exists:municipalities,id']])['municipality_id'] ?? null)
                : null);

        return view('together.activities.create', [
            'municipalities' => Municipality::query()->where('is_active', true)
                ->when(in_array($request->user()->role, ['municipal_admin', 'municipal_staff'], true), fn ($query) => $query->whereKey($municipalityContext))
                ->orderBy('name_en')->get(),
            'municipalityContext' => $municipalityContext,
            'activity' => null,
        ]);
    }

    public function storeActivity(StoreVolunteerActivityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $coverPath = $request->file('cover')?->store('together/activity-covers', 'local');
        unset($data['cover']);
        $user = $request->user();
        $data['volunteer_reward_enabled'] = (bool) ($data['volunteer_reward_enabled'] ?? false);
        if (! $data['volunteer_reward_enabled']) {
            $data['volunteer_reward_points'] = 0;
            $data['volunteer_reward_description'] = null;
            $data['volunteer_reward_conditions'] = null;
        }
        if (in_array($user->role, ['municipal_staff', 'municipal_admin'], true)) {
            $data['municipality_id'] = $user->municipality_id;
        }
        $activity = VolunteerActivity::create([
            ...$data,
            'organizer_user_id' => $user->id,
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(8)),
            'cover_path' => $coverPath,
            'status' => 'pending_review',
            'adult_supervision_required' => (bool) ($data['adult_supervision_required'] ?? false),
        ]);

        return redirect()->route('volunteering.organizer')->with('success', __('together.activities.submitted'));
    }

    public function updateActivityReward(UpdateVolunteerActivityRewardRequest $request, VolunteerActivity $activity): RedirectResponse
    {
        $data = $request->validated();
        $enabled = (bool) $data['volunteer_reward_enabled'];
        $activity->update([
            'volunteer_reward_enabled' => $enabled,
            'volunteer_reward_points' => $enabled ? (int) $data['volunteer_reward_points'] : 0,
            'volunteer_reward_description' => $enabled ? ($data['volunteer_reward_description'] ?? null) : null,
            'volunteer_reward_conditions' => $enabled ? ($data['volunteer_reward_conditions'] ?? null) : null,
        ]);

        return back()->with('success', 'Volunteer reward settings updated.');
    }

    public function approveActivity(Request $request, VolunteerActivity $activity): RedirectResponse
    {
        abort_unless($request->user()->can('approve', $activity), 403);
        abort_unless($activity->status === 'pending_review', 409);

        DB::transaction(function () use ($request, $activity): void {
            $locked = VolunteerActivity::query()->lockForUpdate()->findOrFail($activity->id);
            abort_unless($locked->status === 'pending_review', 409);
            $locked->update([
                'status' => 'published',
                'approved_by_user_id' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $locked->organizer->notify(new TogetherKosovoNotification('activity.approved', [
                'activity_id' => $locked->id,
                'activity_title' => $locked->title,
            ]));
        });

        return back()->with('success', __('together.activities.approved'));
    }

    public function register(RegisterForActivityRequest $request, VolunteerActivity $activity): RedirectResponse
    {
        $this->authorizeCitizenContentMunicipality($activity->municipality_id, true);
        $this->volunteers->register($request->user(), $activity);

        return back()->with('success', __('together.activities.registration_success'));
    }

    public function cancelRegistration(Request $request, VolunteerRegistration $registration): RedirectResponse
    {
        $this->volunteers->cancelRegistration($request->user(), $registration);

        return back()->with('success', __('together.activities.cancelled'));
    }

    public function attendance(VolunteerActivity $activity, Request $request): View
    {
        abort_unless($request->user()->can('manage', $activity), 403);
        $activity->load(['registrations' => fn ($query) => $query->where('status', 'registered')->with(['user', 'attendance'])]);

        return view('together.organizer.attendance', compact('activity'));
    }

    public function recordAttendance(RecordActivityAttendanceRequest $request, VolunteerActivity $activity): RedirectResponse
    {
        $this->volunteers->recordAttendance($activity, $request->user(), $request->validated('attendance'));

        return back()->with('success', __('together.attendance.saved'));
    }

    public function completeActivity(Request $request, VolunteerActivity $activity): RedirectResponse
    {
        $this->volunteers->completeActivity($activity, $request->user());

        return back()->with('success', __('together.activities.completed'));
    }

    public function storeActivityUpdate(StoreActivityUpdateRequest $request, VolunteerActivity $activity): RedirectResponse
    {
        $update = $activity->updates()->create([
            ...$request->validated(),
            'author_user_id' => $request->user()->id,
            'is_public' => (bool) $request->validated('is_public', false),
        ]);
        if ($update->is_public) {
            $activity->registrations()->where('status', 'registered')->with('user')->get()
                ->each(fn (VolunteerRegistration $registration) => $registration->user->notify(
                    new TogetherKosovoNotification('activity.update', [
                        'activity_id' => $activity->id,
                        'activity_title' => $activity->title,
                    ])
                ));
        }

        return back()->with('success', __('together.activities.update_saved'));
    }

    public function activityCover(VolunteerActivity $activity): StreamedResponse
    {
        abort_unless(in_array($activity->status, ['published', 'completed'], true) && $activity->cover_path, 404);
        $this->authorizeCitizenContentMunicipality($activity->municipality_id, true);

        return Storage::disk('local')->response($activity->cover_path);
    }

    public function certificates(Request $request, VolunteerCertificate $certificate): View
    {
        abort_unless($certificate->user_id === $request->user()->id || $request->user()->role === 'super_admin', 403);
        $certificate->load(['user', 'activity', 'achievement']);

        return view('together.certificates.show', compact('certificate'));
    }

    public function campaigns(Request $request): View
    {
        $citizen = $request->user()?->role === 'citizen';
        $municipality = $citizen ? $request->user()->municipality : null;
        $campaigns = CommunityCampaign::query()->published()->whereDate('ends_on', '>=', today())
            ->when($citizen, fn ($query) => $this->scopeNationwideOrCitizenMunicipality($query, $municipality?->id))
            ->with('municipality')->withCount('activities')->orderBy('starts_on')->paginate(12);

        return view('together.campaigns.index', compact('campaigns') + [
            'citizenMunicipality' => $municipality,
            'needsMunicipality' => $citizen && ! $municipality,
        ]);
    }

    public function showCampaign(CommunityCampaign $campaign): View
    {
        abort_unless($campaign->status === 'published' && $campaign->approved_at !== null, 404);
        $this->authorizeCitizenContentMunicipality($campaign->municipality_id, true);
        $campaign->load(['municipality', 'activities' => fn ($query) => $query->published()->orderBy('starts_at')]);
        if (request()->user()?->role === 'citizen') {
            $campaign->load(['activities' => fn ($query) => $query->published()
                ->where(function ($local): void {
                    $local->whereNull('municipality_id')->orWhere('municipality_id', request()->user()->municipality_id);
                })->orderBy('starts_at')]);
        }

        return view('together.campaigns.show', compact('campaign'));
    }

    public function campaignCover(CommunityCampaign $campaign): StreamedResponse
    {
        abort_unless($campaign->status === 'published' && $campaign->approved_at !== null && $campaign->cover_path, 404);
        $this->authorizeCitizenContentMunicipality($campaign->municipality_id, true);

        return Storage::disk('local')->response($campaign->cover_path);
    }

    public function createCampaign(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['volunteer_organizer', 'municipal_staff', 'municipal_admin', 'super_admin'], true), 403);
        abort_unless(! in_array($request->user()->role, ['municipal_staff', 'municipal_admin'], true)
            || $request->user()->municipality_id !== null, 403);

        $municipalityContext = in_array($request->user()->role, ['municipal_staff', 'municipal_admin'], true)
            ? $request->user()->municipality_id
            : ($request->user()->role === 'super_admin'
                ? ($request->validate(['municipality_id' => ['nullable', 'integer', 'exists:municipalities,id']])['municipality_id'] ?? null)
                : null);

        return view('together.campaigns.create', [
            'municipalities' => Municipality::query()->where('is_active', true)
                ->when(in_array($request->user()->role, ['municipal_admin', 'municipal_staff'], true), fn ($query) => $query->whereKey($municipalityContext))
                ->orderBy('name_en')->get(),
            'municipalityContext' => $municipalityContext,
            'activities' => VolunteerActivity::query()->published()
                ->when($request->user()->role === 'super_admin', fn ($query) => $query, function ($query) use ($request): void {
                    if ($request->user()->role === 'municipal_admin') {
                        $query->where('municipality_id', $request->user()->municipality_id);
                    } else {
                        $query->where('organizer_user_id', $request->user()->id);
                    }
                })->get(),
        ]);
    }

    public function storeCampaign(StoreCommunityCampaignRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $activityIds = $data['activity_ids'] ?? [];
        $coverPath = $request->file('cover')?->store('together/campaign-covers', 'local');
        unset($data['cover'], $data['activity_ids']);
        if (in_array($request->user()->role, ['municipal_staff', 'municipal_admin'], true)) {
            $data['municipality_id'] = $request->user()->municipality_id;
        }
        $campaign = CommunityCampaign::create([
            ...$data,
            'organizer_user_id' => $request->user()->id,
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(8)),
            'cover_path' => $coverPath,
            'status' => 'pending_review',
        ]);
        $campaign->activities()->sync($activityIds);

        return redirect()->route('volunteering.campaigns')->with('success', __('together.campaigns.submitted'));
    }

    public function approveCampaign(Request $request, CommunityCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->organizer_user_id !== $request->user()->id
            && ($request->user()->role === 'super_admin'
                || ($request->user()->role === 'municipal_admin'
                && $request->user()->municipality_id !== null
                && $request->user()->municipality_id === $campaign->municipality_id)), 403);
        abort_unless($campaign->status === 'pending_review', 409);
        DB::transaction(function () use ($request, $campaign): void {
            $locked = CommunityCampaign::query()->lockForUpdate()->findOrFail($campaign->id);
            abort_unless($locked->status === 'pending_review', 409);
            $locked->update([
                'status' => 'published',
                'approved_by_user_id' => $request->user()->id,
                'approved_at' => now(),
            ]);
            $locked->organizer->notify(new TogetherKosovoNotification('campaign.approved', [
                'campaign_id' => $locked->id,
                'campaign_title' => $locked->title,
            ]));
            $this->civicRewards->awardCampaignParticipants($locked, $request->user());
        });

        return back()->with('success', __('together.campaigns.approved'));
    }

    public function projectsIndex(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'municipality' => ['nullable', 'integer', 'exists:municipalities,id'],
            'category' => ['nullable', 'string', 'max:48'],
            'status' => ['nullable', 'string', 'in:approved,in_progress,completed'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);
        $projects = CommunityProjectProposal::query()
            ->publiclyVisible()
            ->with('municipality')
            ->withCount('supporters')
            ->when(request()->user()?->role === 'citizen', fn ($query) => $this->scopeCitizenMunicipality($query, request()->user()->municipality_id))
            ->when(request()->user()?->role !== 'citizen' && ($filters['municipality'] ?? null), fn ($query, $id) => $query->where('municipality_id', $id))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(function ($search) use ($term): void {
                $like = '%'.$term.'%';
                $search->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('goals', 'like', $like);
            }))
            ->when(($filters['sort'] ?? 'newest') === 'oldest', fn ($query) => $query->oldest(), fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        return view('together.projects.index', [
            'projects' => $projects,
            'municipalities' => request()->user()?->role === 'citizen'
                ? collect()
                : Municipality::query()->where('is_active', true)->orderBy('name_en')->get(),
            'filters' => $filters,
            'citizenMunicipality' => request()->user()?->role === 'citizen' ? request()->user()->municipality : null,
            'needsMunicipality' => request()->user()?->role === 'citizen' && request()->user()->municipality_id === null,
        ]);
    }

    public function createProject(Request $request): View
    {
        abort_unless($request->user()->role !== 'municipal_staff', 403);
        abort_unless($request->user()->role !== 'municipal_admin' || $request->user()->municipality_id !== null, 403);
        $municipalityId = $request->user()->role === 'municipal_admin'
            ? $request->user()->municipality_id
            : null;

        return view('together.projects.create', [
            'municipalities' => Municipality::query()->where('is_active', true)
                ->when($municipalityId, fn ($query, int $id) => $query->whereKey($id))
                ->orderBy('name_en')->get(),
        ]);
    }

    public function storeProject(StoreCommunityProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->user()->role === 'municipal_admin') {
            $data['municipality_id'] = $request->user()->municipality_id;
        }
        $photoPath = $request->file('photo')?->store('together/project-proposals', 'local');
        unset($data['photo']);
        $proposal = $this->projects->submit($request->user(), $data, $photoPath);

        return redirect()->route('projects.show', $proposal)->with('success', __('together.projects.submitted'));
    }

    public function showProject(Request $request, CommunityProjectProposal $proposal): View
    {
        $publiclyVisible = in_array($proposal->status, ['approved', 'in_progress', 'completed'], true);
        $isCitizenOwner = $request->user()?->role === 'citizen'
            && $proposal->proposer_user_id === $request->user()->id;
        abort_unless($publiclyVisible || $request->user()?->can('view', $proposal), 404);
        if (! $publiclyVisible && $request->user()?->role === 'citizen') {
            abort_unless($isCitizenOwner, 404);
        }
        if (! $isCitizenOwner) {
            $this->authorizeCitizenContentMunicipality($proposal->municipality_id);
        }
        $proposal->load([
            'municipality',
            'locality',
            'proposer',
            'statusHistory' => fn ($query) => $query->whereNotNull('public_message')->latest(),
            'progressUpdates' => fn ($query) => $query->where('is_public', true)->latest(),
        ]);
        $proposal->loadCount('supporters');
        $isSupporter = auth()->check() && $proposal->supporters()->where('user_id', auth()->id())->exists();

        return view('together.projects.show', compact('proposal', 'isSupporter'));
    }

    public function toggleProjectSupport(Request $request, CommunityProjectProposal $proposal): RedirectResponse
    {
        $this->authorizeCitizenContentMunicipality($proposal->municipality_id);
        if ($request->user()->role === 'citizen') {
            abort_unless(in_array($proposal->status, ['approved', 'in_progress', 'completed'], true), 404);
        }
        abort_if($proposal->proposer_user_id === $request->user()->id, 403, __('together.projects.cannot_support_own'));
        abort_unless(in_array($proposal->status, ['submitted', 'under_review', 'approved', 'in_progress', 'completed'], true), 409);
        DB::transaction(function () use ($request, $proposal): void {
            $locked = CommunityProjectProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $existing = $locked->supporters()->where('user_id', $request->user()->id)->exists();
            if ($existing) {
                $locked->supporters()->detach($request->user()->id);
            } else {
                $locked->supporters()->attach($request->user()->id);
                $locked->proposer->notify(new TogetherKosovoNotification('project.supported', [
                    'proposal_id' => $locked->id,
                    'project_title' => $locked->title,
                ]));
            }
        });

        return back()->with('success', __('together.projects.support_updated'));
    }

    public function reviewQueue(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['municipal_admin', 'super_admin'], true), 403);
        $municipalityContext = $request->user()->role === 'super_admin'
            ? $request->validate(['municipality_id' => ['nullable', 'integer', 'exists:municipalities,id']])['municipality_id'] ?? null
            : null;
        $projects = CommunityProjectProposal::query()
            ->whereIn('status', ['submitted', 'under_review', 'information_requested'])
            ->when($request->user()->role !== 'super_admin', fn ($query) => $query->where('municipality_id', $request->user()->municipality_id))
            ->when($request->user()->role === 'super_admin' && $municipalityContext !== null, fn ($query) => $query->where('municipality_id', $municipalityContext))
            ->with(['municipality', 'proposer'])->withCount('supporters')->latest()->paginate(15);

        return view('together.projects.review-queue', compact('projects'));
    }

    public function reviewProject(ReviewCommunityProjectRequest $request, CommunityProjectProposal $proposal): RedirectResponse
    {
        $this->projects->review($proposal, $request->user(), $request->validated());

        return back()->with('success', __('together.projects.review_saved'));
    }

    public function storeProjectProgress(StoreProjectProgressRequest $request, CommunityProjectProposal $proposal): RedirectResponse
    {
        $data = $request->validated();
        $photoPath = $request->file('photo')?->store('together/project-progress', 'local');
        unset($data['photo']);
        $this->projects->addProgress($proposal, $request->user(), $data, $photoPath);

        return back()->with('success', __('together.projects.progress_saved'));
    }

    public function projectPhoto(Request $request, CommunityProjectProposal $proposal): StreamedResponse
    {
        if ($proposal->proposer_user_id !== $request->user()?->id) {
            $this->authorizeCitizenContentMunicipality($proposal->municipality_id);
        }
        $isVisible = $proposal->status !== 'draft';
        $isApproved = in_array($proposal->status, ['approved', 'in_progress', 'completed'], true);
        abort_unless($isApproved || $proposal->proposer_user_id === $request->user()?->id
            || ($request->user() && $request->user()->can('review', $proposal)), 404);
        abort_unless($proposal->photo_path, 404);

        return Storage::disk('local')->response($proposal->photo_path);
    }

    public function progressPhoto(Request $request, CommunityProjectProposal $proposal, ProjectProgressUpdate $update): StreamedResponse
    {
        if ($proposal->proposer_user_id !== $request->user()?->id) {
            $this->authorizeCitizenContentMunicipality($proposal->municipality_id);
        }
        abort_unless($update->community_project_proposal_id === $proposal->id, 404);
        $isVisible = $update->is_public && in_array($proposal->status, ['approved', 'in_progress', 'completed'], true);
        abort_unless($isVisible || $proposal->proposer_user_id === $request->user()?->id
            || ($request->user() && $request->user()->can('review', $proposal)), 404);
        abort_unless($update->photo_path, 404);

        return Storage::disk('local')->response($update->photo_path);
    }

    private function scopeCitizenMunicipality($query, ?int $municipalityId)
    {
        return $municipalityId === null
            ? $query->whereRaw('1 = 0')
            : $query->where('municipality_id', $municipalityId);
    }

    private function scopeNationwideOrCitizenMunicipality($query, ?int $municipalityId)
    {
        return $query->where(function ($local) use ($municipalityId): void {
            $local->whereNull('municipality_id');
            if ($municipalityId !== null) {
                $local->orWhere('municipality_id', $municipalityId);
            }
        });
    }

    private function authorizeCitizenContentMunicipality(?int $contentMunicipalityId, bool $allowNationwide = false): void
    {
        $user = request()->user();
        if ($user?->role !== 'citizen') {
            return;
        }

        abort_unless(($user->municipality_id !== null && $user->municipality_id === $contentMunicipalityId)
            || ($allowNationwide && $contentMunicipalityId === null), 404);
    }
}
