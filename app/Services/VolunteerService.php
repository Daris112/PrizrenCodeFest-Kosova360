<?php

namespace App\Services;

use App\Models\ActivityAttendance;
use App\Models\AttendanceAudit;
use App\Models\User;
use App\Models\VolunteerAchievement;
use App\Models\VolunteerActivity;
use App\Models\VolunteerCertificate;
use App\Models\VolunteerRegistration;
use App\Notifications\TogetherKosovoNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VolunteerService
{
    public function __construct(private readonly CivicRewardsService $civicRewards) {}

    public function register(User $user, VolunteerActivity $activity): VolunteerRegistration
    {
        return DB::transaction(function () use ($user, $activity): VolunteerRegistration {
            $lockedActivity = VolunteerActivity::query()->lockForUpdate()->findOrFail($activity->id);
            abort_unless($user->can('register', $lockedActivity), 403);

            $registration = VolunteerRegistration::query()
                ->where('volunteer_activity_id', $lockedActivity->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($registration?->status === 'registered') {
                throw ValidationException::withMessages([
                    'activity' => __('together.activities.already_registered'),
                ]);
            }

            if ($lockedActivity->max_participants !== null) {
                $registeredCount = $lockedActivity->registrations()->where('status', 'registered')->count();
                if ($registeredCount >= $lockedActivity->max_participants) {
                    throw ValidationException::withMessages([
                        'activity' => __('together.activities.full'),
                    ]);
                }
            }

            if ($registration) {
                $registration->update(['status' => 'registered', 'registered_at' => now(), 'cancelled_at' => null]);
            } else {
                $registration = $lockedActivity->registrations()->create([
                    'user_id' => $user->id,
                    'status' => 'registered',
                    'registered_at' => now(),
                ]);
            }

            $lockedActivity->organizer->notify(new TogetherKosovoNotification('activity.registration', [
                'activity_id' => $lockedActivity->id,
                'activity_title' => $lockedActivity->title,
            ]));
            $user->notify(new TogetherKosovoNotification('activity.registered', [
                'activity_id' => $lockedActivity->id,
                'activity_title' => $lockedActivity->title,
            ]));

            return $registration;
        });
    }

    public function cancelRegistration(User $user, VolunteerRegistration $registration): void
    {
        DB::transaction(function () use ($user, $registration): void {
            $locked = VolunteerRegistration::query()->lockForUpdate()->findOrFail($registration->id);
            abort_unless($locked->user_id === $user->id, 403);
            abort_unless($locked->status === 'registered', 409);

            $activity = VolunteerActivity::query()->lockForUpdate()->findOrFail($locked->volunteer_activity_id);
            abort_unless($activity->starts_at->isFuture(), 409);

            $locked->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $user->notify(new TogetherKosovoNotification('activity.cancelled', [
                'activity_id' => $activity->id,
                'activity_title' => $activity->title,
            ]));
        });
    }

    public function recordAttendance(VolunteerActivity $activity, User $actor, array $rows): void
    {
        DB::transaction(function () use ($activity, $actor, $rows): void {
            $lockedActivity = VolunteerActivity::query()->lockForUpdate()->findOrFail($activity->id);
            abort_unless($actor->can('manage', $lockedActivity), 403);
            abort_if($lockedActivity->ends_at->isFuture(), 409, __('together.attendance.not_ended'));

            $ids = collect($rows)->pluck('registration_id');
            if ($ids->count() !== $ids->unique()->count()) {
                throw ValidationException::withMessages(['attendance' => __('together.attendance.duplicate_rows')]);
            }

            foreach ($rows as $row) {
                $registration = VolunteerRegistration::query()
                    ->where('volunteer_activity_id', $lockedActivity->id)
                    ->where('status', 'registered')
                    ->with('user')
                    ->lockForUpdate()
                    ->findOrFail($row['registration_id']);
                $attendance = ActivityAttendance::query()
                    ->where('volunteer_registration_id', $registration->id)
                    ->lockForUpdate()
                    ->first();

                if ($attendance?->is_verified) {
                    continue;
                }

                $attended = (bool) $row['attended'];
                $minutes = $attended ? (int) ($row['verified_minutes'] ?? $lockedActivity->duration_minutes) : null;
                if ($minutes !== null && $minutes > $lockedActivity->duration_minutes) {
                    throw ValidationException::withMessages([
                        'attendance' => __('together.attendance.exceeds_activity_duration'),
                    ]);
                }

                if (! $attendance) {
                    $attendance = new ActivityAttendance(['volunteer_registration_id' => $registration->id]);
                }

                $before = $attendance->exists ? $attendance->only(['attended', 'is_verified', 'verified_minutes']) : null;
                $attendance->fill([
                    'attended' => $attended,
                    'is_verified' => true,
                    'verified_minutes' => $minutes,
                    'verified_by_user_id' => $actor->id,
                    'verified_at' => now(),
                ]);
                $attendance->save();
                AttendanceAudit::create([
                    'activity_attendance_id' => $attendance->id,
                    'actor_user_id' => $actor->id,
                    'before_state' => $before,
                    'after_state' => $attendance->only(['attended', 'is_verified', 'verified_minutes']),
                    'action' => $before === null ? 'verified' : 'corrected',
                ]);

                if ($attended && $lockedActivity->status === 'completed') {
                    $this->issueActivityCertificate($registration, $lockedActivity, (int) $minutes);
                    $this->awardEligibleAchievements($registration->user);
                }
                if ($attended) {
                    $this->civicRewards->awardAttendance($attendance, $actor);
                    $registration->user->notify(new TogetherKosovoNotification('activity.attendance_verified', [
                        'activity_id' => $lockedActivity->id,
                        'activity_title' => $lockedActivity->title,
                        'verified_minutes' => $minutes,
                    ]));
                }
            }
        });
    }

    public function completeActivity(VolunteerActivity $activity, User $actor): void
    {
        DB::transaction(function () use ($activity, $actor): void {
            $lockedActivity = VolunteerActivity::query()->lockForUpdate()->findOrFail($activity->id);
            abort_unless($actor->can('manage', $lockedActivity), 403);
            abort_unless($lockedActivity->ends_at->isPast(), 409);
            abort_unless($lockedActivity->status === 'published', 409);

            $lockedActivity->update(['status' => 'completed']);
            $this->civicRewards->awardOrganizer($lockedActivity, $actor);
            $attendances = ActivityAttendance::query()
                ->where('is_verified', true)
                ->where('attended', true)
                ->whereHas('registration', fn ($query) => $query->where('volunteer_activity_id', $lockedActivity->id))
                ->with('registration.user')
                ->get();

            foreach ($attendances as $attendance) {
                $this->civicRewards->awardAttendance($attendance, $actor);
                $this->issueActivityCertificate(
                    $attendance->registration,
                    $lockedActivity,
                    (int) $attendance->verified_minutes
                );
                $this->awardEligibleAchievements($attendance->registration->user);
            }
        });
    }

    private function issueActivityCertificate(VolunteerRegistration $registration, VolunteerActivity $activity, int $minutes): void
    {
        VolunteerCertificate::firstOrCreate(
            ['user_id' => $registration->user_id, 'volunteer_activity_id' => $activity->id],
            [
                'reference' => 'PCV-'.Str::upper(Str::random(12)),
                'title' => $activity->title,
                'verified_minutes' => $minutes,
                'issued_at' => now(),
            ]
        );
    }

    private function awardEligibleAchievements(User $user): void
    {
        $attended = ActivityAttendance::query()
            ->where('is_verified', true)
            ->where('attended', true)
            ->whereHas('registration', fn ($query) => $query->where('user_id', $user->id))
            ->with('registration.activity')
            ->get();
        $totalMinutes = $attended->sum('verified_minutes');
        $attendedCategories = $attended->pluck('registration.activity.category')->unique();

        foreach (VolunteerAchievement::query()->where('is_active', true)->get() as $achievement) {
            if ($achievement->required_minutes !== null && $totalMinutes < $achievement->required_minutes) {
                continue;
            }

            if ($achievement->category === 'first_activity' && $attended->isEmpty()) {
                continue;
            }

            if ($achievement->category && $achievement->category !== 'first_activity' && ! $attendedCategories->contains($achievement->category)) {
                continue;
            }

            $inserted = DB::table('user_achievements')->insertOrIgnore([
                'user_id' => $user->id,
                'volunteer_achievement_id' => $achievement->id,
                'awarded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted === 1) {
                VolunteerCertificate::firstOrCreate(
                    ['user_id' => $user->id, 'volunteer_achievement_id' => $achievement->id],
                    [
                        'reference' => 'PCV-'.Str::upper(Str::random(12)),
                        'title' => $achievement->name,
                        'verified_minutes' => min($totalMinutes, 65535),
                        'issued_at' => now(),
                    ]
                );
                $user->notify(new TogetherKosovoNotification('achievement.awarded', [
                    'achievement' => $achievement->name,
                ]));
            }
        }
    }
}
