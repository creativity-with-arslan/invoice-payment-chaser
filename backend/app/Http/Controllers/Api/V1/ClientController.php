<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreClientRequest;
use App\Http\Requests\Api\V1\UpdateClientRequest;
use App\Http\Resources\Api\V1\ClientResource;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ClientController extends Controller
{
    public function __construct(
        private readonly ClientService $clientService
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Client::class);

        $clients = $this->clientService->list([
            'search' => $request->query('search'),
        ]);

        return ClientResource::collection($clients);
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        Gate::authorize('create', Client::class);

        $client = $this->clientService->create(
            $request->validated()
        );

        return (new ClientResource($client))
            ->response()
            ->setStatusCode(201);
    }

    public function show(string $client): ClientResource
    {
        $record = Client::query()->findOrFail($client);

        Gate::authorize('view', $record);

        return new ClientResource($record);
    }

    public function update(
        UpdateClientRequest $request,
        string $client
    ): ClientResource {
        $record = Client::query()->findOrFail($client);

        Gate::authorize('update', $record);

        $updatedClient = $this->clientService->update(
            $record,
            $request->validated()
        );

        return new ClientResource($updatedClient);
    }

    public function destroy(string $client): JsonResponse
    {
        $record = Client::query()->findOrFail($client);

        Gate::authorize('delete', $record);

        $this->clientService->delete($record);

        return response()->json([
            'message' => 'Client deleted successfully.',
        ]);
    }
}
