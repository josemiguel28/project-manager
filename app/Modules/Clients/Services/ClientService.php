<?php

namespace App\Modules\Clients\Services;

use App\Modules\Clients\Models\Client;
use App\Modules\Projects\Enums\ProjectStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ClientService
{
    public function getFiltered(string $search, string $statusFilter = 'active', int $perPage = 20): LengthAwarePaginator
    {
        $term = trim($search);

        return Client::query()
            ->withCount('projects')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('company', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function getActiveOptions(?int $includeClientId = null): Collection
    {
        return Client::query()
            ->where(function ($q) use ($includeClientId) {
                $q->where('is_active', true);

                if ($includeClientId !== null) {
                    $q->orWhere('id', $includeClientId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'company', 'is_active']);
    }

    public function findOrFail(int $id): Client
    {
        return Client::query()->findOrFail($id);
    }

    /**
     * @return array{total_clients: int, active_clients: int, with_projects: int}
     */
    public function indexSummary(): array
    {
        $row = Client::query()
            ->selectRaw(
                'COUNT(*) as total_clients,
                 COUNT(CASE WHEN is_active = ? THEN 1 END) as active_clients',
                [true],
            )
            ->first();

        return [
            'total_clients' => (int) ($row?->total_clients ?? 0),
            'active_clients' => (int) ($row?->active_clients ?? 0),
            'with_projects' => Client::query()->has('projects')->count(),
        ];
    }

    /**
     * @return array{projects: Collection, project_count: int, total_contract: float, total_paid: float, pending_to_collect: float}
     */
    public function clientOverview(Client $client): array
    {
        $projects = $client->projects()
            ->withSum('approvedExtras', 'amount')
            ->withSum('expenses', 'amount')
            ->withSum('payments', 'amount')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $totalContract = 0.0;
        $totalPaid = 0.0;

        foreach ($projects as $project) {
            if ($project->status === ProjectStatus::Cancelled) {
                continue;
            }

            $totalContract += (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
            $totalPaid += (float) ($project->payments_sum_amount ?? 0);
        }

        return [
            'projects' => $projects,
            'project_count' => $projects->count(),
            'total_contract' => $totalContract,
            'total_paid' => $totalPaid,
            'pending_to_collect' => max(0.0, $totalContract - $totalPaid),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, ?int $id = null): Client
    {
        $payload = [
            'name' => trim((string) $data['name']),
            'company' => ($data['company'] ?? '') !== '' ? trim((string) $data['company']) : null,
            'email' => ($data['email'] ?? '') !== '' ? strtolower(trim((string) $data['email'])) : null,
            'phone' => ($data['phone'] ?? '') !== '' ? trim((string) $data['phone']) : null,
            'address' => ($data['address'] ?? '') !== '' ? trim((string) $data['address']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if ($id !== null) {
            $client = Client::query()->findOrFail($id);
            $client->update($payload);

            // Mantener client_name sincronizado en sus proyectos para consistencia visual
            $client->projects()->update(['client_name' => $client->name]);

            return $client;
        }

        return Client::query()->create($payload);
    }

    public function toggleActive(int $id): Client
    {
        $client = Client::query()->findOrFail($id);
        $client->update(['is_active' => ! $client->is_active]);

        return $client;
    }

    public function delete(int $id): void
    {
        Client::query()->findOrFail($id)->delete();
    }
}
