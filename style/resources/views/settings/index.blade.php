<x-app-layout>

<div class="w-full min-h-full flex flex-col gap-4">

    @include('modals.new-user-modal')
    @include('modals.edit-user-modal')

    {{-- ENCABEZADO --}}
    <div>
        <h1 class="text-2xl font-semibold text-[#111827]">Configuración</h1>
        <p class="mt-1 text-sm text-[#6B7280]">Administra la configuración de la tienda y los usuarios del sistema</p>
    </div>

    {{-- DOS COLUMNAS ARRIBA: INFORMACIÓN DE LA TIENDA | COMPROBANTE DE COMPRA --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        {{-- SECCIÓN IZQUIERDA: INFORMACIÓN DE LA TIENDA --}}
        <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5" x-data="storeSettings({{ json_encode($storeSettings) }})">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Información de la tienda</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Administra los datos principales de la tienda Style</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nombre de la tienda</label>
                    <input type="text" x-model="storeName" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Correo de contacto</label>
                    <input type="email" x-model="storeEmail" maxlength="150" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Teléfono</label>
                    <input type="tel" x-model="storePhone" @input="normalizePhone()" maxlength="9" inputmode="numeric" pattern="\d{9}" placeholder="999999999" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Dirección</label>
                    <input type="text" x-model="storeAddress" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Descripción</label>
                    <textarea x-model="storeDescription" rows="2" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition resize-none"></textarea>
                </div>
            </div>

            {{-- REDES SOCIALES --}}
            <div class="mt-4">
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">TikTok</label>
                        <input type="text" x-model="storeTiktok" placeholder="@usuario" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Facebook</label>
                        <input type="text" x-model="storeFacebook" placeholder="@usuario" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Instagram</label>
                        <input type="text" x-model="storeInstagram" placeholder="@usuario" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                    </div>
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <button @click="saveStoreSettings()" :disabled="saving" class="text-xs bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-4 py-2 font-semibold hover:bg-[#374151] transition flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="saving ? 'Guardando...' : 'Guardar cambios'"></span>
                </button>
            </div>
        </div>

        {{-- SECCIÓN DERECHA: COMPROBANTE DE COMPRA --}}
        <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5" x-data="receiptSettings({{ json_encode($receiptSettings) }})">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Comprobante de compra</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Configura la información que aparecerá en el comprobante PDF de tus pedidos</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Nombre comercial</label>
                    <input type="text" x-model="receiptBusinessName" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">RUC / Identificación fiscal</label>
                    <input type="text" x-model="receiptTaxId" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Dirección del negocio</label>
                    <input type="text" x-model="receiptAddress" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Teléfono</label>
                    <input type="tel" x-model="receiptPhone" @input="normalizePhone()" maxlength="9" inputmode="numeric" pattern="\d{9}" placeholder="999999999" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Correo</label>
                    <input type="email" x-model="receiptEmail" maxlength="150" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Mensaje al finalizar</label>
                    <textarea x-model="receiptFooter" rows="2" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition resize-none" placeholder="Gracias por tu compra. ¡Esperamos verte nuevamente!"></textarea>
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <button @click="saveReceiptSettings()" :disabled="saving" class="text-xs bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-4 py-2 font-semibold hover:bg-[#374151] transition flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="saving ? 'Guardando...' : 'Guardar cambios'"></span>
                </button>
            </div>
        </div>

    </div>

    {{-- SECCIÓN COMPLETA: META DE INGRESOS --}}
    <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5" x-data="incomeTargetSettings({{ json_encode($incomeTargetSettings) }})">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">Meta de ingresos</h3>
                <p class="text-xs text-gray-500 mt-0.5">Configura los montos objetivo por período</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Meta de hoy</label>
                <input type="text" inputmode="decimal" x-model="dayTarget" @input="validateDecimal($event, 'dayTarget')" placeholder="0.00" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Meta de la semana</label>
                <input type="text" inputmode="decimal" x-model="weekTarget" @input="validateDecimal($event, 'weekTarget')" placeholder="0.00" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Meta del mes</label>
                <input type="text" inputmode="decimal" x-model="monthTarget" @input="validateDecimal($event, 'monthTarget')" placeholder="0.00" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Meta del año</label>
                <input type="text" inputmode="decimal" x-model="yearTarget" @input="validateDecimal($event, 'yearTarget')" placeholder="0.00" class="w-full text-xs rounded-lg px-3 py-2 border border-gray-200 bg-gray-50 text-gray-700 focus:outline-none focus:border-[#7C3AED]/50 focus:ring-1 focus:ring-[#7C3AED]/20 transition">
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button @click="saveIncomeTargets()" :disabled="saving" class="text-xs bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-4 py-2 font-semibold hover:bg-[#374151] transition flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                <span x-text="saving ? 'Guardando...' : 'Guardar cambios'"></span>
            </button>
        </div>
    </div>

    {{-- SECCIÓN DE USUARIOS (ABAJO, TODO EL ANCHO) --}}
    <div class="bg-white rounded-xl border border-gray-200/70 shadow-[0_1px_3px_rgba(0,0,0,0.04)] p-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">Usuarios</h3>
                <p class="text-xs text-gray-500 mt-0.5">Administra las cuentas que tienen acceso al sistema</p>
            </div>
            <button @click="$dispatch('open-user-modal')" type="button" class="text-xs bg-[#1F2937] text-white border border-[#1F2937] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#374151] flex items-center gap-1.5 transition">
                <x-lucide-circle-plus class="w-4 h-4"/>
                Nuevo usuario
            </button>
        </div>

        {{-- Tabla de usuarios con bordes iguales a las demás tablas del proyecto --}}
        <div class="overflow-x-auto border rounded-2xl">
            <table class="w-full text-xs">
                <thead>
                    <tr class="text-left text-[#6B7280] bg-gray-50 border-b border-[#F3F4F6]">
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Nombre</th>
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Rol</th>
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Correo</th>
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Teléfono</th>
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Estado</th>
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Fecha de ingreso</th>
                        <th class="py-2 px-4 font-semibold text-xs border-r border-[#F3F4F6]">Última conexión</th>
                        <th class="py-2 px-4 font-semibold text-xs text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $users = App\Models\User::with('roles')->orderBy('created_at', 'desc')->limit(5)->get();
                        $roleColors = [
                            'ADMIN' => 'bg-red-100 text-red-700',
                            'MANAGER' => 'bg-blue-100 text-blue-700',
                            'WAREHOUSE' => 'bg-amber-100 text-amber-700',
                            'SALES' => 'bg-emerald-100 text-emerald-700',
                        ];
                    @endphp
                    @foreach($users as $user)
                        <tr class="border-b border-[#F9FAFB] hover:bg-[#FAFBFC] transition">
                            <td class="py-2.5 px-4 font-semibold text-[#111827] border-r border-[#F9FAFB]">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-[#D7D0C4] flex items-center justify-center shrink-0 overflow-hidden">
                                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->full_name }}" class="w-full h-full object-cover">
                                    </div>
                                    {{ $user->full_name }}
                                </div>
                            </td>
                            <td class="py-2.5 px-4 text-gray-600 border-r border-[#F9FAFB]">
                                @php
                                    $role = $user->roles->first();
                                    $roleColor = $role ? ($roleColors[$role->name] ?? 'bg-gray-100 text-gray-600') : 'bg-gray-100 text-gray-500';
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-semibold {{ $roleColor }}">
                                    {{ $role?->display_name ?? 'Sin rol' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 text-gray-700 border-r border-[#F9FAFB]">
                                {{ $user->email }}
                            </td>
                            <td class="py-2.5 px-4 text-gray-700 border-r border-[#F9FAFB]">
                                {{ $user->phone ?? '—' }}
                            </td>
                            <td class="py-2.5 px-4 border-r border-[#F9FAFB]">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $user->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $user->status === 'ACTIVE' ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 text-gray-700 border-r border-[#F9FAFB]">
                                <span class="text-xs">{{ $user->created_at?->format('d/m/Y h:i a') }}</span>
                            </td>
                            <td class="py-2.5 px-4 text-gray-500 border-r border-[#F9FAFB]">
                                <span class="text-xs">{{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->locale('es')->diffForHumans() : '—' }}</span>
                            </td>
                            <td class="py-2.5 px-4 text-center">
                                <button type="button" @click="$dispatch('open-edit-user-modal', {
                                    userId: {{ $user->id }},
                                    firstName: {{ json_encode($user->first_name) }},
                                    lastName: {{ json_encode($user->last_name) }},
                                    email: {{ json_encode($user->email) }},
                                    phone: {{ json_encode($user->phone) }},
                                    roleId: {{ json_encode($user->roles->first()?->id) }},
                                    status: {{ json_encode($user->status) }}
                                })" class="p-1.5 rounded-lg text-gray-500 hover:text-[#7C3AED] hover:bg-[#F5F3FF] transition" title="Editar">
                                    <x-lucide-square-pen class="w-4 h-4" />
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</x-app-layout>