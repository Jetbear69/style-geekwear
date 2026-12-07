{{-- Users table partial (for AJAX) --}}
@php
    $roleColors = [
        'ADMIN' => 'bg-red-50 text-red-600',
        'MANAGER' => 'bg-blue-50 text-blue-600',
        'WAREHOUSE' => 'bg-amber-50 text-amber-600',
        'SALES' => 'bg-emerald-50 text-emerald-600',
    ];
@endphp
<div class="bg-white rounded-2xl border border-gray-200/70 shadow-[0_2px_8px_rgba(0,0,0,0.04)] overflow-hidden flex-1 flex flex-col">
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead>
                <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-gray-200">
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs w-10 border-r border-gray-200">
                        <input type="checkbox" @click.prevent="toggleAll()" :checked="selectAll" class="user-checkbox w-3.5 h-3.5 rounded border-gray-300 text-[#C8A24C] focus:ring-[#C8A24C]">
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            Nombre completo
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><path d="M20 11v6"/><path d="M20 13h2"/><path d="M3 21v-2a4 4 0 0 1 4-4h6 4 4 0 0 1 2.072.578"/><circle cx="10" cy="7" r="4"/><circle cx="20" cy="19" r="2"/></svg>
                            Rol
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg>
                            Email
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/></svg>
                            Teléfono
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12z"/><path d="M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
                            Estado
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            Fecha de ingreso
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs border-r border-gray-200">
                        <div class="flex items-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            Última conexión
                        </div>
                    </th>
                    <th class="pb-3 pt-4 px-5 font-semibold text-xs text-right">
                        <div class="flex items-center justify-center gap-1.5">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="1"/></svg>
                            Acción
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-b border-gray-100 last:border-0 hover:bg-gray-50/50 transition">
                        <td class="py-3 px-5 border-r border-gray-100">
                            <input type="checkbox" class="user-checkbox w-3.5 h-3.5 rounded border-gray-300 text-[#C8A24C] focus:ring-[#C8A24C]" value="{{ $user->id }}" @click="setTimeout(() => updateSelectedCount(), 0)">
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#D7D0C4] flex items-center justify-center shrink-0 overflow-hidden">
                                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->full_name }}" class="w-full h-full object-cover">
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#090C17] truncate">{{ $user->full_name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            <div class="flex flex-wrap gap-1">
                                @foreach($user->roles as $role)
                                    @php $colorClass = $roleColors[$role->name] ?? 'bg-gray-100 text-gray-600'; @endphp
                                    <span class="text-[10px] font-medium px-2 py-1 rounded-md {{ $colorClass }}">{{ $role->display_name }}</span>
                                @endforeach
                                @if($user->roles->isEmpty())
                                    <span class="text-[10px] text-gray-400">Sin rol</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            <span class="text-xs">{{ $user->email }}</span>
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            <span class="text-xs">{{ $user->phone ?? '—' }}</span>
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            @if($user->status === 'ACTIVE')
                                <span class="inline-flex items-center gap-1 text-[10px] font-medium px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Activo
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[10px] font-medium px-2.5 py-1 rounded-full bg-red-50 text-red-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Inactivo
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            <span class="text-xs">{{ $user->created_at->format('d/m/Y h:i a') }}</span>
                        </td>
                        <td class="py-3 px-5 border-r border-gray-100">
                            <span class="text-xs text-gray-500">{{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->locale('es')->diffForHumans() : '—' }}</span>
                        </td>
                        <td class="py-3 px-5">
                            <div class="flex items-center justify-center gap-1">
                                <button type="button" class="p-1.5 rounded-lg text-gray-500 hover:text-[#C8A24C] hover:bg-[#F8F4EC] transition" title="Editar"
                                    @click="$dispatch('open-edit-user-modal', {
                                        userId: {{ $user->id }},
                                        firstName: {{ json_encode($user->first_name) }},
                                        lastName: {{ json_encode($user->last_name) }},
                                        email: {{ json_encode($user->email) }},
                                        phone: {{ json_encode($user->phone) }},
                                        roleId: {{ json_encode($user->roles->first()?->id) }},
                                        status: {{ json_encode($user->status) }}
                                    })">
                                    <x-lucide-square-pen class="w-4 h-4" />
                                </button>
                                <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" x-data
                                    @submit.prevent="typeof showConfirm === 'function'
                                        ? showConfirm({
                                            title: '¿Eliminar este usuario?',
                                            message: 'Esta acción no se puede deshacer.',
                                            acceptLabel: 'Eliminar',
                                            cancelLabel: 'Cancelar',
                                        }).then(ok => { if (ok) { hideConfirm(); $el.submit(); } })
                                        : $el.submit()">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-gray-500 hover:text-red-500 hover:bg-red-50 transition" title="Eliminar">
                                        <x-lucide-trash class="w-4 h-4" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-6">
                            <div class="flex flex-col items-center justify-center">
                                @if($hasActiveFilters)
                                    <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mb-2">
                                        <x-lucide-search class="w-6 h-6 text-gray-400" />
                                    </div>
                                    <p class="text-xs font-semibold text-[#090C17] mb-0.5">No se encontraron coincidencias</p>
                                    <p class="text-[11px] text-gray-400">Intenta con otro filtro</p>
                                @else
                                    <div class="w-12 h-12 rounded-full bg-[#F5F3FF] flex items-center justify-center mb-2">
                                        <x-lucide-users class="w-6 h-6 text-[#7C3AED]" />
                                    </div>
                                    <p class="text-xs font-semibold text-[#090C17] mb-0.5">No hay usuarios registrados</p>
                                    <p class="text-[11px] text-gray-400">Comienza creando un nuevo usuario</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="flex items-center justify-between px-4 py-2.5 border-t border-gray-100 mt-auto -mb-4 lg:-mb-5 bg-white rounded-b-2xl">
        <p class="text-[11px] text-gray-400">Mostrando {{ $users->firstItem() }}–{{ $users->lastItem() }} de {{ $users->total() }} usuarios</p>
        <div class="flex items-center gap-1">
            {{ $users->links('vendor.pagination.style') }}
        </div>
    </div>
</div>
