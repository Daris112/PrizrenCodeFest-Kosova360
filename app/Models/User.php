<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'preferred_locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    protected $attributes = ['is_active' => true];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notification_preferences' => 'array',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function notificationPreferences(): array
    {
        $stored = $this->getAttribute('notification_preferences');

        $preferences = array_replace([
            'police_reports' => true,
            'community_reports' => true,
            'volunteering' => true,
            'projects' => true,
            'announcements' => true,
            'report_response_emails' => true,
        ], is_array($stored) ? $stored : []);
        if (in_array($this->role, ['municipal_admin', 'municipal_staff', 'super_admin'], true)) {
            $preferences['police_reports'] = false;
        }
        unset($preferences['traffic_tickets']);

        return $preferences;
    }

    public function receivesReportResponseEmail(): bool
    {
        return (bool) ($this->notificationPreferences()['report_response_emails'] ?? true);
    }

    public function receivesInAppNotification(string $category): bool
    {
        if ($category === 'police_reports' && in_array($this->role, ['municipal_admin', 'municipal_staff', 'super_admin'], true)) {
            return false;
        }

        return $this->notificationPreferences()[$category] ?? true;
    }

    public function policeReports(): HasMany
    {
        return $this->hasMany(PoliceReport::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function volunteerProfile(): HasOne
    {
        return $this->hasOne(VolunteerProfile::class);
    }

    public function volunteerRegistrations(): HasMany
    {
        return $this->hasMany(VolunteerRegistration::class);
    }

    public function organizedVolunteerActivities(): HasMany
    {
        return $this->hasMany(VolunteerActivity::class, 'organizer_user_id');
    }

    public function communityProposals(): HasMany
    {
        return $this->hasMany(CommunityProjectProposal::class, 'proposer_user_id');
    }

    public function volunteerAchievements(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerAchievement::class, 'user_achievements')
            ->withPivot('awarded_at')
            ->withTimestamps();
    }

    public function volunteerCertificates(): HasMany
    {
        return $this->hasMany(VolunteerCertificate::class);
    }

    public function civicRewardTransactions(): HasMany
    {
        return $this->hasMany(CivicRewardTransaction::class);
    }

    public function civicRewardRedemptions(): HasMany
    {
        return $this->hasMany(CivicRewardRedemption::class);
    }
}
