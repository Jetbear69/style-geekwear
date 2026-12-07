<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    /**
     * Display the user listing.
     */
    public function index(Request $request): View
    {
        $users = $this->userService->buildQuery(
            $request->input('search'),
            $request->filled('role') ? (int) $request->input('role') : null
        )->paginate(10)
            ->withQueryString();

        $roles = Role::where('name', '!=', 'SERVICE')->orderBy('name')->get(['id', 'name', 'description']);

        $hasActiveFilters = $request->filled('search') || $request->filled('role');

        if ($request->ajax()) {
            return view('users._table', compact('users', 'hasActiveFilters'));
        }

        return view('users.index', compact('users', 'roles', 'hasActiveFilters'));
    }

    /**
     * Store a new user.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $result = $this->userService->createUser($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Usuario creado correctamente',
            'temporary_password' => $result['temporary_password'],
            'user' => $this->userService->formatUserResponse($result['user']),
        ]);
    }

    /**
     * Export users to CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $fileName = 'usuarios_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $query = User::with(['roles' => fn ($q) => $q->select('roles.id', 'roles.name')]);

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
            fputcsv($handle, ['Nombre completo', 'Rol', 'Email', 'Teléfono', 'Estado', 'Fecha de ingreso', 'Última conexión'], ';');

            foreach ($query->get() as $user) {
                fputcsv($handle, [
                    $user->full_name,
                    $user->roles->pluck('display_name')->implode(', '),
                    $user->email,
                    $user->phone ?? '',
                    $user->status === 'ACTIVE' ? 'Activo' : 'Inactivo',
                    $user->created_at?->format('d/m/Y h:i A') ?? '',
                    $user->last_login_at?->format('d/m/Y h:i A') ?? '',
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Update an existing user.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user = $this->userService->updateUser($user, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado correctamente',
            'user' => $this->userService->formatUserResponse($user),
        ]);
    }

    /**
     * Delete a user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->route('admin.users.index')->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $this->userService->deleteUser($user);

        return redirect()->route('admin.users.index')->with('status', 'Usuario eliminado correctamente.');
    }
}
