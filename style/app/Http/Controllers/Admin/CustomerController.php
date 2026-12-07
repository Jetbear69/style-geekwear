<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService
    ) {}

    public function index(Request $request): View|JsonResponse|Response
    {
        $hasActiveFilters = $request->filled('search')
            || ($request->filled('status') && $request->status !== 'Todos')
            || $request->filled('date_from')
            || $request->filled('date_to');

        $customers = $this->customerService->buildQuery([
            'search' => $request->filled('search') ? $request->search : null,
            'status' => $request->filled('status') && $request->status !== 'Todos' ? $request->status : null,
            'date_from' => $request->filled('date_from') ? $request->date_from : null,
            'date_to' => $request->filled('date_to') ? $request->date_to : null,
        ])->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return response()->view('customers._table', compact('customers', 'hasActiveFilters'));
        }

        return view('customers.index', compact('customers', 'hasActiveFilters'));
    }

    /**
     * Buscar clientes para autocompletado (API JSON).
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json(['customers' => []]);
        }

        return response()->json([
            'customers' => $this->customerService->search($query),
        ]);
    }

    /**
     * Crear un cliente desde el panel administrativo.
     * Origen siempre = TIENDA para registros manuales.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customerService->createCustomer($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Cliente creado correctamente',
            'customer' => $this->customerService->formatCustomerResponse($customer),
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer = $this->customerService->updateCustomer($customer, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Cliente actualizado correctamente',
            'customer' => $this->customerService->formatCustomerResponse($customer),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $fileName = 'clientes_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $query = $this->customerService->buildQuery([
            'search' => $request->filled('search') ? $request->search : null,
            'status' => $request->filled('status') && $request->status !== 'Todos' ? $request->status : null,
            'date_from' => $request->filled('date_from') ? $request->date_from : null,
            'date_to' => $request->filled('date_to') ? $request->date_to : null,
        ]);

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', $request->input('ids')), fn ($id) => is_numeric($id));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        $callback = function () use ($query) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Nombre completo', 'DNI', 'Correo', 'Teléfono', 'Total de pedidos', 'Cantidad total gastada', 'Estado', 'Fecha de registro'], ';');

            foreach ($query->get() as $customer) {
                fputcsv($handle, [
                    $customer->full_name,
                    $customer->dni ?? '',
                    $customer->email,
                    $customer->phone ?? '',
                    $customer->orders_count ?? 0,
                    number_format($customer->total_spent ?? 0, 2),
                    $customer->status,
                    $customer->created_at->format('d/m/Y h:i A'),
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
