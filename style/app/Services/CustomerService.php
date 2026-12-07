<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerService
{
    /**
     * Create a new customer (admin panel).
     */
    public function createCustomer(array $validated): Customer
    {
        return Customer::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'dni' => $validated['dni'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make(Str::random(16)),
            'phone' => $validated['phone'] ?? null,
            'status' => 'ACTIVE',
        ]);
    }

    /**
     * Update an existing customer.
     */
    public function updateCustomer(Customer $customer, array $validated): Customer
    {
        $customer->update([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'dni' => $validated['dni'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'],
        ]);

        return $customer;
    }

    /**
     * Format a customer for JSON responses.
     */
    public function formatCustomerResponse(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'full_name' => $customer->full_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'status' => $customer->status,
            'created_at' => $customer->created_at->format('d/m/Y h:i A'),
            'updated_at' => $customer->updated_at->format('d/m/Y h:i A'),
        ];
    }

    /**
     * Build the query for customer listing with optional filters.
     */
    public function buildQuery(array $filters = []): \Illuminate\Database\Eloquent\Builder
    {
        return Customer::query()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => function ($query) {
                $query->where('payment_status', 'PAID');
            }], 'total')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('dni', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            }))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s === 'Activo' ? 'ACTIVE' : ($s === 'Inactivo' ? 'INACTIVE' : strtoupper($s))))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest();
    }

    /**
     * Search customers for autocomplete (API JSON).
     */
    public function search(string $query): array
    {
        return Customer::query()
            ->where(function ($q) use ($query) {
                $q->where('first_name', 'like', "%{$query}%")
                    ->orWhere('last_name', 'like', "%{$query}%")
                    ->orWhere('dni', 'like', "%{$query}%")
                    ->orWhere('phone', 'like', "%{$query}%");
            })
            ->where('status', 'ACTIVE')
            ->select('id', 'first_name', 'last_name', 'dni', 'email', 'phone')
            ->limit(10)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'full_name' => $c->full_name,
                'first_name' => $c->first_name,
                'last_name' => $c->last_name,
                'dni' => $c->dni,
                'email' => $c->email,
                'phone' => $c->phone,
            ])
            ->toArray();
    }
}
