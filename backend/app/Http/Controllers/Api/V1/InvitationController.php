<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvitationRequest;
use App\Mail\WorkspaceInvitationMail;
use App\Services\InvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class InvitationController extends Controller
{
    public function __construct(
        private InvitationService $invitationService
    ) {}

    public function store(StoreInvitationRequest $request): JsonResponse
    {
        $workspaceId = $request->header('X-Workspace-Id');

        if (! $workspaceId || ! ctype_digit((string) $workspaceId)) {
            return response()->json([
                'message' => 'A valid X-Workspace-Id header is required.',
            ], 422);
        }

        $workspace = $request->user()
            ->workspaces()
            ->where('workspaces.id', $workspaceId)
            ->firstOrFail();

        $result = $this->invitationService->create(
            $request->user(),
            $workspace,
            $request->validated()
        );

        Mail::to($result['invitation']->email)->queue(
            new WorkspaceInvitationMail(
                $result['invitation'],
                $result['token']
            )
        );

        return response()->json([
            'message' => 'Invitation created successfully.',
            'invitation' => [
                'id' => $result['invitation']->id,
                'email' => $result['invitation']->email,
                'role' => $result['invitation']->role,
                'expires_at' => $result['invitation']->expires_at,
            ],
        ], 201);
    }

    public function accept(Request $request, string $token): JsonResponse
    {
        $invitation = $this->invitationService->accept(
            $request->user(),
            $token
        );

        return response()->json([
            'message' => 'Invitation accepted successfully.',
            'workspace' => [
                'id' => $invitation->workspace->id,
                'name' => $invitation->workspace->name,
                'role' => $invitation->role,
            ],
        ]);
    }
}