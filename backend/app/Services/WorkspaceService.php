<?php

namespace App\Services;

use App\Events\WorkspaceCreated;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class WorkspaceService
{
    public function create(User $user, array $data): Workspace
    {
        return DB::transaction(function () use ($user, $data) {
            $baseSlug = Str::slug($data['name']);

            if ($baseSlug === '') {
                $baseSlug = 'workspace';
            }

            $workspace = Workspace::create([
                'name' => $data['name'],
                'slug' => $baseSlug . '-' . Str::lower(Str::random(6)),
                'owner_id' => $user->id,
                'currency' => $data['currency'],
                'timezone' => $data['timezone'] ?? 'UTC',
                'plan' => 'free',
            ]);

            $workspace->users()->attach($user->id, [
                'role' => 'owner',
            ]);

            WorkspaceCreated::dispatch($workspace);

            return $workspace;
        });
    }

    public function delete(Workspace $workspace): void
    {
        DB::transaction(function () use ($workspace) {
            // Remove this workspace's roles first.
            // Spatie cascades their role-permission and model-role records.
            Role::query()
                ->where('workspace_id', $workspace->id)
                ->delete();

            // Workspace foreign keys cascade to memberships,
            // invitations, and clients.
            $workspace->delete();
        });
    }
}
