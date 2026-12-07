<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceRoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkspaceWithMember(string $memberRole): array
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $workspace = Workspace::create([
            'name' => 'Authorization Test Workspace',
            'slug' => 'authorization-test-' . uniqid(),
            'owner_id' => $owner->id,
            'currency' => 'PKR',
            'timezone' => 'Asia/Karachi',
        ]);

        $workspace->users()->attach($owner->id, [
            'role' => 'owner',
        ]);

        $workspace->users()->attach($member->id, [
            'role' => $memberRole,
        ]);

        app(WorkspaceRoleService::class)->ensureFor($workspace);

        return [$owner, $member, $workspace];
    }

    public function test_owner_can_delete_their_workspace(): void
    {
        [$owner, $member, $workspace] =
            $this->createWorkspaceWithMember('staff');

        $this->actingAs($owner, 'sanctum')
            ->withHeader('X-Workspace-Id', (string) $workspace->id)
            ->deleteJson("/api/v1/workspaces/{$workspace->id}")
            ->assertOk()
            ->assertJson([
                'message' => 'Workspace deleted successfully.',
            ]);

        $this->assertDatabaseMissing('workspaces', [
            'id' => $workspace->id,
        ]);

        $this->assertDatabaseMissing('workspace_user', [
            'workspace_id' => $workspace->id,
        ]);

        $this->assertDatabaseMissing('roles', [
            'workspace_id' => $workspace->id,
        ]);
    }

    public function test_admin_staff_and_viewer_cannot_delete_a_workspace(): void
    {
        foreach (['admin', 'staff', 'viewer'] as $role) {
            [$owner, $member, $workspace] =
                $this->createWorkspaceWithMember($role);

            $this->actingAs($member, 'sanctum')
                ->withHeader('X-Workspace-Id', (string) $workspace->id)
                ->deleteJson("/api/v1/workspaces/{$workspace->id}")
                ->assertForbidden();

            $this->assertDatabaseHas('workspaces', [
                'id' => $workspace->id,
            ]);
        }
    }

    public function test_user_cannot_delete_another_workspace_by_changing_url(): void
    {
        $user = User::factory()->create();
        $otherOwner = User::factory()->create();

        $workspaceA = Workspace::create([
            'name' => 'User Workspace',
            'slug' => 'user-workspace-' . uniqid(),
            'owner_id' => $user->id,
            'currency' => 'PKR',
            'timezone' => 'Asia/Karachi',
        ]);

        $workspaceB = Workspace::create([
            'name' => 'Other Workspace',
            'slug' => 'other-workspace-' . uniqid(),
            'owner_id' => $otherOwner->id,
            'currency' => 'USD',
            'timezone' => 'UTC',
        ]);

        $workspaceA->users()->attach($user->id, [
            'role' => 'owner',
        ]);

        $workspaceB->users()->attach($otherOwner->id, [
            'role' => 'owner',
        ]);

        $workspaceB->users()->attach($user->id, [
            'role' => 'staff',
        ]);

        $roleService = app(WorkspaceRoleService::class);

        $roleService->ensureFor($workspaceA);
        $roleService->ensureFor($workspaceB);

        $this->actingAs($user, 'sanctum')
            ->withHeader('X-Workspace-Id', (string) $workspaceA->id)
            ->deleteJson("/api/v1/workspaces/{$workspaceB->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('workspaces', [
            'id' => $workspaceA->id,
        ]);

        $this->assertDatabaseHas('workspaces', [
            'id' => $workspaceB->id,
        ]);
    }
}
