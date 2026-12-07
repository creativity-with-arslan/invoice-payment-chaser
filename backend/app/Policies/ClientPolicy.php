<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Can the user view the client list?
     */
    public function viewAny(User $user): bool
    {
        return $user->can('clients.view');
    }

    /**
     * Can the user view an individual client?
     */
    public function view(User $user, Client $client): bool
    {
        return $user->can('clients.view');
    }

    /**
     * Can the user create clients?
     */
    public function create(User $user): bool
    {
        return $user->can('clients.manage');
    }

    /**
     * Can the user update a client?
     */
    public function update(User $user, Client $client): bool
    {
        return $user->can('clients.manage');
    }

    /**
     * Can the user delete a client?
     */
    public function delete(User $user, Client $client): bool
    {
        return $user->can('clients.manage');
    }
}
