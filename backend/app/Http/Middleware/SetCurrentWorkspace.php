<?php

namespace App\Http\Middleware;

use App\Support\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspaceId = $request->header('X-Workspace-Id');

        if (! $workspaceId || ! ctype_digit((string) $workspaceId)) {
            return response()->json([
                'message' => 'A valid X-Workspace-Id header is required.',
            ], 400);
        }

        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $workspace = $user->workspaces()
            ->where('workspaces.id', (int) $workspaceId)
            ->first();

        if (! $workspace) {
            return response()->json([
                'message' => 'Workspace not found or access denied.',
            ], 404);
        }

        $currentWorkspace = app(CurrentWorkspace::class);
        $permissionRegistrar = app(PermissionRegistrar::class);

        // Set the active workspace for application tenancy.
        $currentWorkspace->set($workspace);

        // Set the active team for Spatie permissions.
        $permissionRegistrar->setPermissionsTeamId($workspace->id);

        // Clear cached role and permission relationships.
        $user->unsetRelation('roles')->unsetRelation('permissions');

        try {
            return $next($request);
        } finally {
            // Clear Spatie's workspace context.
            $permissionRegistrar->setPermissionsTeamId(null);

            // Clear cached relationships.
            $user->unsetRelation('roles')->unsetRelation('permissions');

            // Clear application workspace context.
            $currentWorkspace->clear();
        }
    }
}
