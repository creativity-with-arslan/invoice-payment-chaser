<?php

namespace Tests\Feature;
use App\Services\WorkspaceRoleService;
use App\Models\Client;
use App\Models\User;
use App\Models\Workspace;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_another_workspace_clients_even_when_member_of_both_workspaces(): void
    {
        // Create a user.
        $user = User::factory()->create();

        // Create two workspaces owned by the same user.
        $workspaceA = Workspace::create([
            'name' => 'Workspace A',
            'slug' => 'workspace-a',
            'owner_id' => $user->id,
            'currency' => 'PKR',
            'timezone' => 'Asia/Karachi',
        ]);

        $workspaceB = Workspace::create([
            'name' => 'Workspace B',
            'slug' => 'workspace-b',
            'owner_id' => $user->id,
            'currency' => 'USD',
            'timezone' => 'UTC',
        ]);

        // Make the user a member of both workspaces.
        $user->workspaces()->attach($workspaceA->id, [
            'role' => 'owner',
        ]);

        $user->workspaces()->attach($workspaceB->id, [
            'role' => 'owner',
        ]);
$roleService = app(WorkspaceRoleService::class);

$roleService->ensureFor($workspaceA);
$roleService->ensureFor($workspaceB);
        // Create a client inside Workspace A.
        $currentWorkspace = app(CurrentWorkspace::class);
        $currentWorkspace->set($workspaceA);

        $client = Client::create([
            'name' => 'Workspace A Private Client',
            'email' => 'private@example.com',
        ]);

        $currentWorkspace->clear();

        // Authenticate as the user.
        $this->actingAs($user, 'sanctum');

        // Switch to Workspace B.
        $this->withHeader(
            'X-Workspace-Id',
            (string) $workspaceB->id
        );

        // Workspace B cannot view Workspace A's client.
        $this->getJson("/api/v1/clients/{$client->id}")
            ->assertNotFound();

        // Workspace B cannot update Workspace A's client.
        $this->patchJson("/api/v1/clients/{$client->id}", [
            'name' => 'Unauthorized Client Update',
        ])->assertNotFound();

        // Workspace B cannot delete Workspace A's client.
        $this->deleteJson("/api/v1/clients/{$client->id}")
            ->assertNotFound();

        // Workspace B cannot see Workspace A's client in its list.
        $this->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Confirm the original client still exists and was not changed.
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'workspace_id' => $workspaceA->id,
            'name' => 'Workspace A Private Client',
            'deleted_at' => null,
        ]);

        // Switch back to Workspace A.
        $this->withHeader(
            'X-Workspace-Id',
            (string) $workspaceA->id
        );

        // Workspace A can still access its own client.
        $this->getJson("/api/v1/clients/{$client->id}")
            ->assertOk()
            ->assertJsonPath(
                'data.name',
                'Workspace A Private Client'
            );
    }
}
