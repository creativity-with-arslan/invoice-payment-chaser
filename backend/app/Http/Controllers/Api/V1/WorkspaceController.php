<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkspaceRequest;
use App\Http\Resources\WorkspaceResource;
use App\Services\WorkspaceService;
use App\Support\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class WorkspaceController extends Controller
{
    public function __construct(
        private WorkspaceService $workspaceService
    ) {
    }

    public function store(StoreWorkspaceRequest $request): JsonResponse
    {
        $workspace = $this->workspaceService->create(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Workspace created successfully.',
            'workspace' => new WorkspaceResource($workspace),
        ], 201);
    }

    public function destroy(
        string $workspace,
        CurrentWorkspace $currentWorkspace
    ): JsonResponse {
        $activeWorkspace = $currentWorkspace->get();

        // Only allow deletion of the workspace selected by the
        // authenticated user's X-Workspace-Id header.
        if (
            ! $activeWorkspace
            || (int) $workspace !== (int) $activeWorkspace->id
        ) {
            return response()->json([
                'message' => 'Workspace not found or access denied.',
            ], 404);
        }

        Gate::authorize('delete', $activeWorkspace);

        $this->workspaceService->delete($activeWorkspace);

        return response()->json([
            'message' => 'Workspace deleted successfully.',
        ]);
    }
}
