<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class InvitationService
{
    public function create(
        User $inviter,
        Workspace $workspace,
        array $data
    ): array {
        return DB::transaction(function () use (
            $inviter,
            $workspace,
            $data
        ) {
            // Confirm the inviter's role in this workspace.
            $membership = $workspace->users()
                ->where('users.id', $inviter->id)
                ->first();

            if (
                ! $membership ||
                ! in_array($membership->pivot->role, ['owner', 'admin'], true)
            ) {
                abort(403, 'You are not allowed to invite members to this workspace.');
            }

            // Check whether this email already belongs to a workspace member.
            $existingUser = User::where('email', $data['email'])->first();

            if (
                $existingUser &&
                $workspace->users()
                    ->where('users.id', $existingUser->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' => ['This user is already a member of the workspace.'],
                ]);
            }

            // Do not create another active invitation for the same email.
            $pendingInvitation = Invitation::where('workspace_id', $workspace->id)
                ->where('email', $data['email'])
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->exists();

            if ($pendingInvitation) {
                throw ValidationException::withMessages([
                    'email' => ['A pending invitation already exists for this email.'],
                ]);
            }

            // Generate a secret token. Only its hash is stored in the database.
            $plainToken = Str::random(64);

            $invitation = Invitation::create([
                'workspace_id' => $workspace->id,
                'email' => $data['email'],
                'role' => $data['role'],
                'token' => hash('sha256', $plainToken),
                'invited_by' => $inviter->id,
                'expires_at' => now()->addDays(7),
            ]);

            return [
                'invitation' => $invitation,
                'token' => $plainToken,
            ];
        });
    }

    public function findValidInvitation(string $plainToken): Invitation
    {
        $invitation = Invitation::where(
            'token',
            hash('sha256', $plainToken)
        )->first();

        if (! $invitation) {
            abort(404, 'Invitation not found.');
        }

        if ($invitation->accepted_at !== null) {
            abort(410, 'This invitation has already been accepted.');
        }

        if ($invitation->expires_at->isPast()) {
            abort(410, 'This invitation has expired.');
        }

        return $invitation;
    }

    public function accept(User $user, string $plainToken): Invitation
{
    return DB::transaction(function () use ($user, $plainToken) {
        $invitation = Invitation::where(
            'token',
            hash('sha256', $plainToken)
        )
            ->lockForUpdate()
            ->first();

        if (! $invitation) {
            abort(404, 'Invitation not found.');
        }

        if ($invitation->accepted_at !== null) {
            abort(410, 'This invitation has already been accepted.');
        }

        if ($invitation->expires_at->isPast()) {
            abort(410, 'This invitation has expired.');
        }

        if (
            strtolower($user->email) !==
            strtolower($invitation->email)
        ) {
            abort(403, 'This invitation was sent to a different email address.');
        }

        $alreadyMember = $invitation->workspace
            ->users()
            ->where('users.id', $user->id)
            ->exists();

        if ($alreadyMember) {
            abort(409, 'You are already a member of this workspace.');
        }

        $invitation->workspace->users()->attach($user->id, [
            'role' => $invitation->role,
        ]);

        $invitation->update([
            'accepted_at' => now(),
        ]);

        return $invitation->load('workspace');
    });
}
}
