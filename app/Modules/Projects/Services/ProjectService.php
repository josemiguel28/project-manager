<?php

namespace App\Modules\Projects\Services;

use App\Modules\Clients\Models\Client;
use App\Modules\Projects\Enums\ProjectExpenseCategory;
use App\Modules\Projects\Enums\ProjectNoteType;
use App\Modules\Projects\Enums\ProjectPaymentMethod;
use App\Modules\Projects\Enums\ProjectStatus;
use App\Modules\Projects\Models\Project;
use App\Modules\Projects\Models\ProjectExpense;
use App\Modules\Projects\Models\ProjectExtra;
use App\Modules\Projects\Models\ProjectNote;
use App\Modules\Projects\Models\ProjectPayment;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProjectService
{
    public function getFiltered(string $search, string $statusFilter, int $perPage = 15): LengthAwarePaginator
    {
        $term = trim($search);

        return Project::query()
            ->with('client:id,name,company')
            ->withSum('approvedExtras', 'amount')
            ->withSum('expenses', 'amount')
            ->withSum('payments', 'amount')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('client_name', 'like', "%{$term}%")
                        ->orWhere('location', 'like', "%{$term}%");
                });
            })
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return array{active_count: int, completed_count: int, total_contract: float, total_collected: float, total_expenses: float}
     */
    public function indexSummary(): array
    {
        $projects = Project::query()
            ->withSum('approvedExtras', 'amount')
            ->withSum('expenses', 'amount')
            ->withSum('payments', 'amount')
            ->get(['id', 'status', 'contract_amount']);

        $activeCount = 0;
        $completedCount = 0;
        $totalContract = 0.0;
        $totalCollected = 0.0;
        $totalExpenses = 0.0;

        foreach ($projects as $project) {
            if ($project->status === ProjectStatus::Active) {
                $activeCount++;
            }
            if ($project->status === ProjectStatus::Completed) {
                $completedCount++;
            }

            if ($project->status !== ProjectStatus::Cancelled) {
                $totalContract += (float) ($project->contract_amount ?? 0) + (float) ($project->approved_extras_sum_amount ?? 0);
                $totalCollected += (float) ($project->payments_sum_amount ?? 0);
                $totalExpenses += (float) ($project->expenses_sum_amount ?? 0);
            }
        }

        return [
            'active_count' => $activeCount,
            'completed_count' => $completedCount,
            'total_contract' => $totalContract,
            'total_collected' => $totalCollected,
            'total_expenses' => $totalExpenses,
        ];
    }

    public function findOrFail(int $id): Project
    {
        return Project::query()->with('client:id,name,company,is_active')->findOrFail($id);
    }

    /**
     * @return Collection<int, Project>
     */
    public function getActivePreview(int $limit = 4): Collection
    {
        return Project::query()
            ->with('client:id,name')
            ->withSum('approvedExtras', 'amount')
            ->withSum('payments', 'amount')
            ->where('status', ProjectStatus::Active)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveProject(array $data, ?int $id = null): Project
    {
        $status = $data['status'] instanceof ProjectStatus
            ? $data['status']
            : ProjectStatus::from((string) $data['status']);

        $completedAt = ($data['completed_at'] ?? '') !== '' ? $data['completed_at'] : null;

        if ($status === ProjectStatus::Completed && ! $completedAt) {
            $completedAt = now()->format('Y-m-d');
        } elseif ($status !== ProjectStatus::Completed) {
            $completedAt = null;
        }

        $clientId = ($data['client_id'] ?? '') !== '' ? (int) $data['client_id'] : null;
        $clientName = trim((string) ($data['client_name'] ?? ''));

        if ($clientId !== null) {
            $client = Client::query()->withTrashed()->findOrFail($clientId);
            $clientName = $client->name;
        }

        $payload = [
            'client_id' => $clientId,
            'name' => trim((string) $data['name']),
            'client_name' => $clientName,
            'location' => ($data['location'] ?? '') !== '' ? trim((string) $data['location']) : null,
            'description' => ($data['description'] ?? '') !== '' ? trim((string) $data['description']) : null,
            'contract_amount' => ($data['contract_amount'] ?? '') !== '' ? $data['contract_amount'] : null,
            'estimated_budget' => ($data['estimated_budget'] ?? '') !== '' ? $data['estimated_budget'] : null,
            'status' => $status,
            'started_at' => ($data['started_at'] ?? '') !== '' ? $data['started_at'] : null,
            'estimated_end_at' => ($data['estimated_end_at'] ?? '') !== '' ? $data['estimated_end_at'] : null,
            'completed_at' => $completedAt,
        ];

        if ($id !== null) {
            $project = Project::query()->findOrFail($id);

            if ($project->isClosed()) {
                throw new DomainException('Este proyecto está cerrado. Reábrelo para realizar cambios.');
            }

            $project->update($payload);

            return $project;
        }

        return Project::query()->create($payload);
    }

    public function deleteProject(int $id): void
    {
        Project::query()->findOrFail($id)->delete();
    }

    public function changeStatus(int $projectId, ProjectStatus $status): Project
    {
        $project = Project::query()->findOrFail($projectId);

        if ($project->isClosed() && $status !== ProjectStatus::Active) {
            throw new DomainException('Este proyecto está cerrado. Reábrelo primero para cambiar su estado.');
        }

        $data = ['status' => $status];

        if ($status === ProjectStatus::Completed) {
            $data['completed_at'] = $project->completed_at?->format('Y-m-d') ?? now()->format('Y-m-d');
        } else {
            $data['completed_at'] = null;
        }

        $project->update($data);

        return $project;
    }

    public function reopenProject(int $projectId): Project
    {
        $project = Project::query()->findOrFail($projectId);
        $project->update([
            'status' => ProjectStatus::Active,
            'completed_at' => null,
        ]);

        return $project;
    }

    /**
     * @return array{
     *   base_contract: float,
     *   approved_extras: float,
     *   pending_extras: float,
     *   total_contract: float,
     *   estimated_budget: float|null,
     *   total_paid: float,
     *   pending_to_collect: float,
     *   paid_percent: float|null,
     *   total_expenses: float,
     *   cash_balance: float,
     *   projected_profit: float|null,
     *   budget_used_percent: float|null,
     *   expenses_by_category: array<string, float>
     * }
     */
    public function summary(Project $project): array
    {
        $baseContract = (float) ($project->contract_amount ?? 0);
        $approvedExtras = (float) $project->extras()->where('is_approved', true)->sum('amount');
        $pendingExtras = (float) $project->extras()->where('is_approved', false)->sum('amount');
        $totalContract = $baseContract + $approvedExtras;
        $estimatedBudget = $project->estimated_budget !== null ? (float) $project->estimated_budget : null;

        $totalPaid = (float) $project->payments()->sum('amount');
        $totalExpenses = (float) $project->expenses()->sum('amount');

        $pendingToCollect = $totalContract > 0 ? max(0.0, $totalContract - $totalPaid) : 0.0;
        $paidPercent = $totalContract > 0 ? round(($totalPaid / $totalContract) * 100, 1) : null;
        $projectedProfit = $totalContract > 0 ? ($totalContract - $totalExpenses) : null;
        $budgetUsedPercent = ($estimatedBudget !== null && $estimatedBudget > 0)
            ? round(($totalExpenses / $estimatedBudget) * 100, 1)
            : null;

        $expensesByCategory = $project->expenses()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->pluck('total', 'category')
            ->map(fn ($total) => (float) $total)
            ->all();

        return [
            'base_contract' => $baseContract,
            'approved_extras' => $approvedExtras,
            'pending_extras' => $pendingExtras,
            'total_contract' => $totalContract,
            'estimated_budget' => $estimatedBudget,
            'total_paid' => $totalPaid,
            'pending_to_collect' => $pendingToCollect,
            'paid_percent' => $paidPercent,
            'total_expenses' => $totalExpenses,
            'cash_balance' => $totalPaid - $totalExpenses,
            'projected_profit' => $projectedProfit,
            'budget_used_percent' => $budgetUsedPercent,
            'expenses_by_category' => $expensesByCategory,
        ];
    }

    public function getExpenses(int $projectId, string $categoryFilter = 'all'): Collection
    {
        return ProjectExpense::query()
            ->where('project_id', $projectId)
            ->when($categoryFilter !== 'all', fn ($q) => $q->where('category', $categoryFilter))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveExpense(int $projectId, array $data, ?int $expenseId = null): ProjectExpense
    {
        $project = $this->ensureOpenProject($projectId);

        $category = $data['category'] instanceof ProjectExpenseCategory
            ? $data['category']
            : ProjectExpenseCategory::from((string) $data['category']);

        $payload = [
            'expense_date' => $data['expense_date'],
            'category' => $category,
            'description' => trim((string) $data['description']),
            'amount' => $data['amount'],
            'reference' => ($data['reference'] ?? '') !== '' ? trim((string) $data['reference']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
        ];

        if ($expenseId !== null) {
            $expense = ProjectExpense::query()->where('project_id', $project->id)->findOrFail($expenseId);
            $expense->update($payload);

            return $expense;
        }

        return $project->expenses()->create($payload);
    }

    public function deleteExpense(int $projectId, int $expenseId): void
    {
        $project = $this->ensureOpenProject($projectId);

        ProjectExpense::query()->where('project_id', $project->id)->findOrFail($expenseId)->delete();
    }

    public function getPayments(int $projectId): Collection
    {
        return ProjectPayment::query()
            ->where('project_id', $projectId)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function savePayment(int $projectId, array $data, ?int $paymentId = null): ProjectPayment
    {
        $project = $this->ensureOpenProject($projectId);

        $method = $data['method'] instanceof ProjectPaymentMethod
            ? $data['method']
            : ProjectPaymentMethod::from((string) $data['method']);

        $payload = [
            'payment_date' => $data['payment_date'],
            'concept' => trim((string) $data['concept']),
            'amount' => $data['amount'],
            'method' => $method,
            'reference' => ($data['reference'] ?? '') !== '' ? trim((string) $data['reference']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
        ];

        if ($paymentId !== null) {
            $payment = ProjectPayment::query()->where('project_id', $project->id)->findOrFail($paymentId);
            $payment->update($payload);

            return $payment;
        }

        return $project->payments()->create($payload);
    }

    public function deletePayment(int $projectId, int $paymentId): void
    {
        $project = $this->ensureOpenProject($projectId);

        ProjectPayment::query()->where('project_id', $project->id)->findOrFail($paymentId)->delete();
    }

    public function getExtras(int $projectId): Collection
    {
        return ProjectExtra::query()
            ->where('project_id', $projectId)
            ->orderByDesc('extra_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveExtra(int $projectId, array $data, ?int $extraId = null): ProjectExtra
    {
        $project = $this->ensureOpenProject($projectId);

        $payload = [
            'extra_date' => $data['extra_date'],
            'description' => trim((string) $data['description']),
            'amount' => $data['amount'],
            'is_approved' => (bool) ($data['is_approved'] ?? true),
            'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
        ];

        if ($extraId !== null) {
            $extra = ProjectExtra::query()->where('project_id', $project->id)->findOrFail($extraId);
            $extra->update($payload);

            return $extra;
        }

        return $project->extras()->create($payload);
    }

    public function toggleExtraApproved(int $projectId, int $extraId): ProjectExtra
    {
        $project = $this->ensureOpenProject($projectId);
        $extra = ProjectExtra::query()->where('project_id', $project->id)->findOrFail($extraId);
        $extra->update(['is_approved' => ! $extra->is_approved]);

        return $extra;
    }

    public function deleteExtra(int $projectId, int $extraId): void
    {
        $project = $this->ensureOpenProject($projectId);

        ProjectExtra::query()->where('project_id', $project->id)->findOrFail($extraId)->delete();
    }

    public function getNotes(int $projectId, string $typeFilter = 'all'): Collection
    {
        return ProjectNote::query()
            ->where('project_id', $projectId)
            ->when($typeFilter !== 'all', fn ($q) => $q->where('type', $typeFilter))
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveNote(int $projectId, array $data, ?int $noteId = null): ProjectNote
    {
        $project = $this->ensureOpenProject($projectId);

        $type = $data['type'] instanceof ProjectNoteType
            ? $data['type']
            : ProjectNoteType::from((string) $data['type']);

        $payload = [
            'entry_date' => $data['entry_date'],
            'type' => $type,
            'content' => trim((string) $data['content']),
        ];

        if ($noteId !== null) {
            $note = ProjectNote::query()->where('project_id', $project->id)->findOrFail($noteId);
            $note->update($payload);

            return $note;
        }

        return $project->notes()->create($payload);
    }

    public function deleteNote(int $projectId, int $noteId): void
    {
        $project = $this->ensureOpenProject($projectId);

        ProjectNote::query()->where('project_id', $project->id)->findOrFail($noteId)->delete();
    }

    protected function ensureOpenProject(int $projectId): Project
    {
        $project = Project::query()->findOrFail($projectId);

        if ($project->isClosed()) {
            throw new DomainException('Este proyecto está cerrado. Reábrelo para realizar cambios.');
        }

        return $project;
    }
}
