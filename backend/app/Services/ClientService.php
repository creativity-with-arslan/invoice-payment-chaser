<?php

namespace App\Services;

use App\Models\Client;
use App\Support\CurrentWorkspace;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ClientService
{
    public function __construct(
        private readonly CurrentWorkspace $currentWorkspace
    ) {
    }

    public function list(array $filters = []): LengthAwarePaginator
    {
        $query = Client::query();

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    public function create(array $data): Client
    {
        $workspace = $this->currentWorkspace->get();

        $data['default_currency'] = strtoupper(
            $data['default_currency'] ?? $workspace->currency
        );

        return Client::create($data);
    }

    public function update(Client $client, array $data): Client
    {
        if (isset($data['default_currency'])) {
            $data['default_currency'] = strtoupper(
                $data['default_currency']
            );
        }

        $client->update($data);

        return $client->refresh();
    }

    public function delete(Client $client): void
    {
        $client->delete();
    }
}
