<?php

namespace App\Services;

use App\Jobs\DetectCommunityReportDuplicates;
use App\Jobs\TranslateCommunityReport;
use App\Models\CommunityCategory;
use App\Models\CommunityDuplicateMatch;
use App\Models\CommunityRoutingRule;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Notifications\PoliceReportSubmitted;
use App\Support\SupportedLocale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CommunityReportService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     * @param  array<int, UploadedFile>  $videos
     */
    public function create(User $citizen, array $data, array $photos, array $videos = [], array $duplicateMatches = []): PoliceReport
    {
        $existingSubmission = PoliceReport::query()
            ->where('user_id', $citizen->id)
            ->where('submission_key', $data['submission_key'])
            ->first();

        if ($existingSubmission !== null) {
            return $existingSubmission;
        }

        $category = CommunityCategory::query()->findOrFail($data['community_category_id']);
        $municipality = Municipality::query()->findOrFail($data['municipality_id']);
        $routingRule = CommunityRoutingRule::query()
            ->where('municipality_id', $municipality->id)
            ->where('community_category_id', $category->id)
            ->where('is_active', true)
            ->first();
        $reference = $this->uniqueReference();
        $storedPaths = [];

        try {
            $report = DB::transaction(function () use ($citizen, $data, $photos, $videos, $duplicateMatches, $category, $municipality, $routingRule, $reference, &$storedPaths): PoliceReport {
                $report = PoliceReport::create([
                    'reference' => $reference,
                    'submission_key' => $data['submission_key'],
                    'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
                    'community_original_locale' => SupportedLocale::normalize($data['report_language'] ?? null),
                    'user_id' => $citizen->id,
                    'category' => $category->slug,
                    'community_subcategory' => $data['community_subcategory'],
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'incident_date' => $data['incident_date'] ?? null,
                    'incident_time' => $data['incident_time'] ?? null,
                    'municipality_id' => $municipality->id,
                    'municipality' => $municipality->name_sq,
                    'municipality_locality_id' => $data['municipality_locality_id'] ?? null,
                    'locality_text' => $data['locality_text'] ?? null,
                    'street_name' => $data['street_name'] ?? null,
                    'community_category_id' => $category->id,
                    'municipal_department_id' => $routingRule?->municipal_department_id,
                    'referred_institution' => $routingRule?->external_institution,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'location_description' => $data['location_description'] ?? null,
                    'additional_context' => $data['additional_context'] ?? null,
                    'category_details' => $data['category_details'] ?? null,
                    'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
                    'is_anonymous' => false,
                    'ai_processing_consent_at' => (bool) ($data['ai_processing_consent'] ?? false) ? now() : null,
                ]);

                foreach ($duplicateMatches as $duplicateMatch) {
                    $candidateReportId = (int) ($duplicateMatch['candidate_report_id'] ?? 0);
                    if ($candidateReportId < 1 || $candidateReportId === $report->id) {
                        continue;
                    }

                    $candidateIsStillVisibleToCitizen = PoliceReport::query()
                        ->whereKey($candidateReportId)
                        ->where('report_type', PoliceReport::REPORT_TYPE_COMMUNITY)
                        ->where('municipality_id', $municipality->id)
                        ->where(function (Builder $visibility) use ($citizen): void {
                            $visibility->where(function (Builder $public): void {
                                $public->where('is_public', true)
                                    ->whereNotNull('public_approved_at')
                                    ->whereNotNull('public_title')
                                    ->whereNotNull('public_description');
                            })->orWhere('user_id', $citizen->id);
                        })
                        ->exists();

                    if (! $candidateIsStillVisibleToCitizen) {
                        continue;
                    }

                    [$firstReportId, $secondReportId] = $report->id < $candidateReportId
                        ? [$report->id, $candidateReportId]
                        : [$candidateReportId, $report->id];
                    $match = CommunityDuplicateMatch::query()->firstOrNew([
                        'report_id' => $firstReportId,
                        'candidate_report_id' => $secondReportId,
                    ]);
                    $match->fill([
                        'municipality_id' => $municipality->id,
                        'category_score' => $duplicateMatch['category_score'] ?? 0,
                        'text_score' => $duplicateMatch['text_score'] ?? 0,
                        'semantic_score' => $duplicateMatch['semantic_score'] ?? null,
                        'geographic_score' => $duplicateMatch['geographic_score'] ?? null,
                        'locality_score' => $duplicateMatch['locality_score'] ?? null,
                        'temporal_score' => $duplicateMatch['temporal_score'] ?? 0,
                        'details_score' => $duplicateMatch['details_score'] ?? 0,
                        'overall_score' => $duplicateMatch['overall_score'] ?? 0,
                        'distance_meters' => $duplicateMatch['distance_meters'] ?? null,
                        'similarity_level' => $duplicateMatch['similarity_level'] ?? 'low',
                        'explanation' => $duplicateMatch['explanation'] ?? [],
                        'ai_status' => $duplicateMatch['ai_status'] ?? 'not_requested',
                        'review_status' => 'pending',
                        'warning_report_id' => $report->id,
                        'citizen_warned_at' => now(),
                        'citizen_proceeded_at' => now(),
                    ])->save();
                }

                foreach ($photos as $photo) {
                    $path = $photo->store('community-reports/'.$report->reference, 'local');
                    if ($path === false) {
                        throw new \RuntimeException('A community report photo could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $report->attachments()->create([
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($photo->getClientOriginalName())) ?? 'photo', 255, ''),
                        'mime_type' => $photo->getMimeType() ?? 'application/octet-stream',
                        'size' => $photo->getSize(),
                    ]);
                }

                foreach ($videos as $video) {
                    $path = $video->store('community-reports/'.$report->reference, 'local');
                    if ($path === false) {
                        throw new \RuntimeException('A community report video could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($video->getRealPath()) ?: 'application/octet-stream';
                    $report->attachments()->create([
                        'disk' => 'local',
                        'path' => $path,
                        'original_name' => Str::limit(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($video->getClientOriginalName())) ?? 'video', 255, ''),
                        'mime_type' => $mimeType,
                        'size' => $video->getSize(),
                    ]);
                }

                $report->updates()->create([
                    'new_status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
                    'description' => __('community.timeline.submitted'),
                    'is_internal' => false,
                    'action' => 'status',
                    'municipal_department_id' => $routingRule?->municipal_department_id,
                ]);
                $citizen->notify(new PoliceReportSubmitted($report));

                return $report;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        if ($report->ai_processing_consent_at !== null) {
            try {
                TranslateCommunityReport::dispatch($report->id);
            } catch (Throwable $exception) {
                Log::warning('Community report translation could not be queued.', ['report_id' => $report->id, 'exception' => $exception::class]);
            }
        }
        try {
            DetectCommunityReportDuplicates::dispatch($report->id);
        } catch (Throwable $exception) {
            Log::warning('Community duplicate detection could not be queued.', ['report_id' => $report->id, 'exception' => $exception::class]);
        }

        return $report;
    }

    private function uniqueReference(): string
    {
        do {
            $reference = 'CM-'.now()->format('Y').'-'.Str::upper(Str::random(12));
        } while (PoliceReport::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
