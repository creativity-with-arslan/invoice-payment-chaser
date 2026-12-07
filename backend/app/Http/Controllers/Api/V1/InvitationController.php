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

    /**
     * List invitations for the active workspace.
     */
    public function index(Request $request): JsonResponse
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

        $invitations = $this->invitationService->listFor(
            $request->user(),
            $workspace
        );

        return response()->json([
            'invitations' => $invitations->map(function ($invitation) {
                $status = 'pending';

                if ($invitation->accepted_at !== null) {
                    $status = 'accepted';
                } elseif ($invitation->expires_at->isPast()) {
                    $status = 'expired';
                }

                return [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                    'status' => $status,
                    'expires_at' => $invitation->expires_at,
                    'accepted_at' => $invitation->accepted_at,
                    'created_at' => $invitation->created_at,
                    'inviter_name' => $invitation->inviter?->name,
                ];
            }),
        ]);
    }

    /**
     * Create and email a workspace invitation.
     */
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

    /**
     * Accept an invitation using its original email token.
     */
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
