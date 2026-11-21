<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

            return $workspace;
        });
    }
}