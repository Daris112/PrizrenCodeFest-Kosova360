<?php

namespace App\Models;

use App\Support\SupportedLocale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PoliceReport extends Model
{
    protected static function booted(): void
    {
        static::saved(static function (): void {
            Cache::add('analytics:report-version', 1);
            Cache::increment('analytics:report-version');
        });

        static::deleted(static function (): void {
            Cache::add('analytics:report-version', 1);
            Cache::increment('analytics:report-version');
        });
    }

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_INFORMATION_REQUESTED = 'additional_information_requested';

    public const STATUS_REFERRED = 'referred_to_authorized_department';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_INVALID = 'invalid';

    public const REPORT_TYPE_POLICE = 'police';

    public const REPORT_TYPE_COMMUNITY = 'community';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_RECEIVED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_INFORMATION_REQUESTED,
        self::STATUS_REFERRED,
        self::STATUS_CLOSED,
        self::STATUS_INVALID,
    ];

    public const COMMUNITY_STATUS_SUBMITTED = 'community_submitted';

    public const COMMUNITY_STATUS_RECEIVED = 'community_received';

    public const COMMUNITY_STATUS_REVIEW = 'municipal_review';

    public const COMMUNITY_STATUS_ASSIGNED = 'assigned_to_department';

    public const COMMUNITY_STATUS_SCHEDULED = 'work_scheduled';

    public const COMMUNITY_STATUS_IN_PROGRESS = 'community_in_progress';

    public const COMMUNITY_STATUS_RESOLVED = 'community_resolved';

    public const COMMUNITY_STATUS_CLOSED = 'community_closed';

    public const COMMUNITY_STATUS_REJECTED = 'community_rejected';

    public const COMMUNITY_STATUS_INVALID = 'community_invalid';

    public const COMMUNITY_STATUSES = [
        self::COMMUNITY_STATUS_SUBMITTED,
        self::COMMUNITY_STATUS_RECEIVED,
        self::COMMUNITY_STATUS_REVIEW,
        self::COMMUNITY_STATUS_ASSIGNED,
        self::COMMUNITY_STATUS_SCHEDULED,
        self::COMMUNITY_STATUS_IN_PROGRESS,
        self::COMMUNITY_STATUS_RESOLVED,
        self::COMMUNITY_STATUS_CLOSED,
        self::COMMUNITY_STATUS_REJECTED,
        self::COMMUNITY_STATUS_INVALID,
    ];

    /** @var list<string> */
    public const INVALID_STATUSES = [
        self::STATUS_INVALID,
        self::COMMUNITY_STATUS_INVALID,
    ];

    public const CATEGORIES = [
        'theft',
        'vandalism',
        'fraud_scam',
        'cybercrime',
        'public_disturbance',
        'suspicious_activity',
        'traffic_related',
        'traffic_violations',
        'theft_property',
        'threats_harassment',
        'other',
    ];

    protected $fillable = [
        'reference',
        'report_type',
        'community_original_locale',
        'police_original_locale',
        'user_id',
        'assigned_to_user_id',
        'assigned_to_name',
        'category',
        'subcategory',
        'title',
        'description',
        'incident_date',
        'incident_time',
        'municipality',
        'municipality_id',
        'municipality_locality_id',
        'locality_text',
        'street_name',
        'community_category_id',
        'community_subcategory',
        'municipal_department_id',
        'municipal_department_name',
        'latitude',
        'longitude',
        'location_description',
        'additional_context',
        'category_details',
        'status',
        'is_anonymous',
        'anonymous_tracking_hash',
        'public_location_description',
        'public_title',
        'public_description',
        'is_public',
        'public_approved_by_user_id',
        'public_approved_at',
        'ai_processing_consent_at',
        'police_ai_translation_consent_at',
        'submission_key',
        'resolution_details',
        'referred_institution',
    ];

    protected $hidden = [
        'category_details',
        'ai_processing_consent_at',
        'police_ai_translation_consent_at',
        'submission_key',
        'municipal_department_name',
        'assigned_to_name',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'category_details' => 'array',
            'is_anonymous' => 'boolean',
            'is_public' => 'boolean',
            'public_approved_at' => 'datetime',
            'ai_processing_consent_at' => 'datetime',
            'police_ai_translation_consent_at' => 'datetime',
        ];
    }

    public function scopeForMunicipality(Builder $query, Municipality $municipality): Builder
    {
        $labels = collect([
            $municipality->code,
            $municipality->name_en,
            $municipality->name_sq,
            $municipality->name_sr,
        ])->filter()->map(fn (string $label): string => Str::lower(trim($label)))->unique()->values()->all();

        return $query->where(function (Builder $scoped) use ($municipality, $labels): void {
            $scoped->where('municipality_id', $municipality->id)
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('municipality_id')
                    ->whereRaw(
                        'LOWER(TRIM(municipality)) IN ('.implode(', ', array_fill(0, count($labels), '?')).')',
                        $labels,
                    ));
        });
    }

    public function scopeNotInvalidated(Builder $query): Builder
    {
        return $query->whereNotIn('status', self::INVALID_STATUSES);
    }

    public function scopeInvalidated(Builder $query): Builder
    {
        return $query->whereIn('status', self::INVALID_STATUSES);
    }

    public function belongsToMunicipality(Municipality $municipality): bool
    {
        if ($this->municipality_id !== null) {
            return (int) $this->municipality_id === $municipality->id;
        }

        $labels = collect([
            $municipality->code,
            $municipality->name_en,
            $municipality->name_sq,
            $municipality->name_sr,
        ])->filter()->map(fn (string $label): string => Str::lower(trim($label)));

        return $this->municipality !== null
            && $labels->contains(Str::lower(trim($this->municipality)));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PoliceReportAttachment::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(PoliceReportUpdate::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(PoliceReportAction::class);
    }

    public function municipalityRecord(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    public function municipalityDisplayNameFor(string $locale): ?string
    {
        return $this->municipalityRecord?->nameFor($locale) ?? $this->municipalityNameFor($locale);
    }

    public function municipalityNameFor(string $locale): ?string
    {
        if (! in_array($locale, ['en', 'sq'], true)) {
            return filled($this->municipality) ? (string) $this->municipality : $this->municipalityRecord?->nameFor($locale);
        }

        $municipality = $this->municipalityRecord;

        if ($municipality !== null) {
            return $municipality->nameFor($locale);
        }

        if (! filled($this->municipality)) {
            return $this->municipality;
        }

        $label = Str::lower(trim((string) $this->municipality));
        $columns = SupportedLocale::localizedNameColumns('municipalities', ['code']);
        $municipality = Municipality::query()
            ->where(function (Builder $query) use ($label, $columns): void {
                foreach ($columns as $column) {
                    $query->orWhereRaw('LOWER(TRIM('.$column.')) = ?', [$label]);
                }
            })
            ->first();

        return $municipality?->nameFor($locale) ?? $this->municipality;
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(MunicipalityLocality::class, 'municipality_locality_id');
    }

    public function communityCategory(): BelongsTo
    {
        return $this->belongsTo(CommunityCategory::class);
    }

    public function municipalDepartment(): BelongsTo
    {
        return $this->belongsTo(MunicipalDepartment::class);
    }

    public function publicApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'public_approved_by_user_id');
    }

    public function duplicateMatches(): HasMany
    {
        return $this->hasMany(CommunityDuplicateMatch::class, 'report_id');
    }

    public function duplicateMatchesAsCandidate(): HasMany
    {
        return $this->hasMany(CommunityDuplicateMatch::class, 'candidate_report_id');
    }

    public function duplicateWarnings(): HasMany
    {
        return $this->hasMany(CommunityDuplicateMatch::class, 'warning_report_id');
    }
}
