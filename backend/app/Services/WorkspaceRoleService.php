<?php

namespace App\Services;

use App\Models\Workspace;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class WorkspaceRoleService
{
    public function ensureFor(Workspace $workspace): void
    {
        $registrar = app(PermissionRegistrar::class);

        $registrar->setPermissionsTeamId($workspace->id);

        try {
            $permissionNames = [
                'clients.view',
                'clients.manage',
                'invoices.view',
                'invoices.create',
                'invoices.update',
                'invoices.delete',
                'invoices.send',
                'payments.record',
                'reminders.manage',
                'members.manage',
                'settings.manage',
                'billing.manage',
                'ai.use',
                'workspace.delete',
            ];

            $permissions = collect($permissionNames)
                ->map(fn (string $name) => Permission::firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]));

            $registrar->forgetCachedPermissions();

            $rolePermissions = [
                'owner' => $permissionNames,

                'admin' => [
                    'clients.view',
                    'clients.manage',
                    'invoices.view',
                    'invoices.create',
                    'invoices.update',
                    'invoices.delete',
                    'invoices.send',
                    'payments.record',
                    'reminders.manage',
                    'members.manage',
                    'settings.manage',
                    'ai.use',
                ],

                'staff' => [
                    'clients.view',
                    'clients.manage',
                    'invoices.view',
                    'invoices.create',
                    'invoices.update',
                    'invoices.send',
                    'payments.record',
                ],

                'viewer' => [
                    'clients.view',
                    'invoices.view',
                ],
            ];

            $roles = collect();

            foreach ($rolePermissions as $roleName => $names) {
                $role = Role::firstOrCreate([
                    'workspace_id' => $workspace->id,
                    'name' => $roleName,
                    'guard_name' => 'web',
                ]);

                $role->syncPermissions(
                    $permissions->whereIn('name', $names)
                );

                $roles->put($roleName, $role);
            }

            $members = $workspace->users()->get();

            foreach ($members as $member) {
                $membershipRole = $member->pivot->role;

                if (! $roles->has($membershipRole)) {
                    throw new LogicException(
                        "Unsupported workspace role: {$membershipRole}"
                    );
                }

                $member->unsetRelation('roles');
                $member->unsetRelation('permissions');

                $member->syncRoles(
                    $roles->get($membershipRole)
                );
            }
        } finally {
            $registrar->setPermissionsTeamId(null);
            $registrar->forgetCachedPermissions();
        }
    }
}
