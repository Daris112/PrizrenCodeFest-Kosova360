<?php

namespace App\Services;

use App\Models\CommunityProjectProposal;
use App\Models\ProjectProgressUpdate;
use App\Models\User;
use App\Notifications\TogetherKosovoNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommunityProjectService
{
    public function __construct(private readonly CivicRewardsService $civicRewards) {}

    private const TRANSITIONS = [
        'submitted' => ['under_review', 'information_requested', 'approved', 'rejected'],
        'under_review' => ['information_requested', 'approved', 'rejected'],
        'information_requested' => ['under_review', 'rejected'],
        'approved' => ['in_progress', 'completed'],
        'in_progress' => ['completed'],
        'completed' => [],
        'rejected' => [],
    ];

    public function submit(User $user, array $data, ?string $photoPath): CommunityProjectProposal
    {
        return DB::transaction(function () use ($user, $data, $photoPath): CommunityProjectProposal {
            $proposal = CommunityProjectProposal::create([
                ...$data,
                'proposer_user_id' => $user->id,
                'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(8)),
                'photo_path' => $photoPath,
                'status' => 'submitted',
            ]);
            $proposal->statusHistory()->create([
                'actor_user_id' => $user->id,
                'new_status' => 'submitted',
                'public_message' => __('together.projects.submitted_message'),
            ]);
            $user->notify(new TogetherKosovoNotification('project.submitted', [
                'proposal_id' => $proposal->id,
                'status' => $proposal->status,
            ]));

            return $proposal;
        });
    }

    public function review(CommunityProjectProposal $proposal, User $actor, array $data): void
    {
        DB::transaction(function () use ($proposal, $actor, $data): void {
            $locked = CommunityProjectProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            abort_unless($actor->can('review', $locked), 403);
            $newStatus = $data['status'];
            if (! in_array($newStatus, self::TRANSITIONS[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => __('together.projects.invalid_transition'),
                ]);
            }

            $previousStatus = $locked->status;
            $locked->update([
                'status' => $newStatus,
                'reviewed_by_user_id' => $actor->id,
                'reviewed_at' => now(),
            ]);
            if ($newStatus === 'completed') {
                $this->civicRewards->awardProject($locked, $actor);
            }
            $locked->statusHistory()->create([
                'actor_user_id' => $actor->id,
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'public_message' => $data['public_message'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
            ]);

            if ($newStatus === 'approved' || $newStatus === 'rejected' || $newStatus === 'information_requested') {
                $locked->proposer->notify(new TogetherKosovoNotification('project.status', [
                    'proposal_id' => $locked->id,
                    'status' => $newStatus,
                    'message' => $data['public_message'] ?? null,
                ]));
            }
        });
    }

    public function addProgress(CommunityProjectProposal $proposal, User $actor, array $data, ?string $photoPath): ProjectProgressUpdate
    {
        return DB::transaction(function () use ($proposal, $actor, $data, $photoPath): ProjectProgressUpdate {
            $locked = CommunityProjectProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            abort_unless($actor->can('progress', $locked), 403);
            abort_unless(in_array($locked->status, ['approved', 'in_progress'], true), 409);
            $update = $locked->progressUpdates()->create([
                ...$data,
                'author_user_id' => $actor->id,
                'photo_path' => $photoPath,
                'is_public' => (bool) ($data['is_public'] ?? false),
            ]);
            if ($update->is_public) {
                $locked->supporters()->get()->each(function (User $supporter) use ($locked, $update): void {
                    $supporter->notify(new TogetherKosovoNotification('project.progress', [
                        'proposal_id' => $locked->id,
                        'update_title' => $update->title,
                    ]));
                });
            }

            return $update;
        });
    }
}
