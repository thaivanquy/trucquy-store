<?php

namespace App\Services\Admin;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CustomerService
{
    public function list(array $filters = []): LengthAwarePaginator|Collection
    {
        $query = Customer::query()->with(['province:code,name', 'ward:code,name']);

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (!empty($filters['customer_group'])) {
            $query->where('customer_group', $filters['customer_group']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        $sortBy = $filters['sort_by'] ?? 'id';
        $sortDirection = strtolower($filters['sort_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (in_array($sortBy, ['name', 'id', 'created_at', 'code', 'points', 'total_spent', 'total_orders'])) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            $query->orderBy('id', 'desc');
        }

        if (!empty($filters['all']) && filter_var($filters['all'], FILTER_VALIDATE_BOOLEAN)) {
            return $query->get();
        }

        $perPage = (int) ($filters['per_page'] ?? 20);
        $perPage = max(1, min($perPage, 100));
        $page = isset($filters['page']) ? (int) $filters['page'] : null;

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function stats(): array
    {
        return [
            'total' => Customer::count(),
            'active' => Customer::where('is_active', true)->count(),
            'vip' => Customer::where('customer_group', 'vip')->count(),
            'total_debt' => (float) Customer::sum('debt'),
        ];
    }

    public function find(int $id): Customer
    {
        return Customer::with(['province:code,name', 'ward:code,name'])->findOrFail($id);
    }

    public function create(array $data): Customer
    {
        $data['name'] = trim($data['name']);

        if (empty($data['code'])) {
            $data['code'] = Customer::generateCustomerCode();
        }

        if (empty($data['customer_group'])) {
            $data['customer_group'] = 'retail';
        }

        return Customer::create($data)->load(['province:code,name', 'ward:code,name']);
    }

    public function update(Customer $customer, array $data): Customer
    {
        if (!empty($data['name'])) {
            $data['name'] = trim($data['name']);
        }

        $customer->update($data);

        return $customer->fresh(['province:code,name', 'ward:code,name']);
    }

    public function delete(Customer $customer): bool
    {
        return (bool) $customer->delete();
    }

    public function toggleStatus(Customer $customer): Customer
    {
        $customer->is_active = !$customer->is_active;
        $customer->save();

        return $customer;
    }
}
