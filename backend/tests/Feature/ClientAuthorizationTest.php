<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceRoleService;
use App\Support\CurrentWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createWorkspaceMember(string $role): array
    {
        $user = User::factory()->create();

        $workspace = Workspace::create([
            'name' => 'Test Workspace',
            'slug' => 'test-workspace-' . $user->id,
            'owner_id' => $user->id,
            'currency' => 'PKR',
            'timezone' => 'Asia/Karachi',
        ]);

        $user->workspaces()->attach($workspace->id, [
            'role' => $role,
        ]);

        app(WorkspaceRoleService::class)->ensureFor($workspace);

        return [$user, $workspace];
    }

    private function createClient(Workspace $workspace): Client
    {
        $currentWorkspace = app(CurrentWorkspace::class);

        $currentWorkspace->set($workspace);

        try {
            return Client::create([
                'name' => 'Existing Test Client',
                'email' => 'client@example.com',
            ]);
        } finally {
            $currentWorkspace->clear();
        }
    }

    public function test_staff_can_create_update_and_delete_clients(): void
    {
        [$user, $workspace] = $this->createWorkspaceMember('staff');

        $this->actingAs($user, 'sanctum')
            ->withHeader('X-Workspace-Id', (string) $workspace->id);

        $response = $this->postJson('/api/v1/clients', [
            'name' => 'Staff Created Client',
            'email' => 'staff-client@example.com',
        ]);

        $response->assertCreated();

        $client = Client::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->where('email', 'staff-client@example.com')
            ->firstOrFail();

        $this->patchJson("/api/v1/clients/{$client->id}", [
            'name' => 'Updated Staff Client',
        ])->assertOk();

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => 'Updated Staff Client',
        ]);

        $this->deleteJson("/api/v1/clients/{$client->id}")
            ->assertOk();

        $this->assertSoftDeleted('clients', [
            'id' => $client->id,
        ]);
    }

    public function test_viewer_can_view_clients_but_cannot_create_update_or_delete_them(): void
    {
        [$user, $workspace] = $this->createWorkspaceMember('viewer');

        $client = $this->createClient($workspace);

        $this->actingAs($user, 'sanctum')
            ->withHeader('X-Workspace-Id', (string) $workspace->id);

        $this->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Existing Test Client',
            ]);

        $this->getJson("/api/v1/clients/{$client->id}")
            ->assertOk();

        $this->postJson('/api/v1/clients', [
            'name' => 'Unauthorized Client',
        ])->assertForbidden();

        $this->patchJson("/api/v1/clients/{$client->id}", [
            'name' => 'Unauthorized Update',
        ])->assertForbidden();

        $this->deleteJson("/api/v1/clients/{$client->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => 'Existing Test Client',
            'deleted_at' => null,
        ]);
    }
}
