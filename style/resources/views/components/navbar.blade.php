<nav class="relative z-[60] bg-white rounded-2xl border border-[#E4E5F2] shadow-sm h-14 flex items-center justify-between px-6 mb-3 shrink-0">

    <button type="button" @click="sidebarOpen = !sidebarOpen"
        class="p-2 rounded-lg text-gray-700 hover:bg-purple-50 hover:text-purple-700 transition"
        title="Mostrar u ocultar menú lateral">
        <x-lucide-panel-left class="w-5 h-5" />
    </button>


    {{-- Zona derecha --}}
    <div class="flex items-center gap-6">


        {{-- Notificaciones --}}
        <div
            x-data="notificationBell"
            @payments-updated.window="fetchCount()"
            class="relative">

            <button
                @click="toggle()"
                class="relative rounded-lg p-2 text-gray-700 hover:bg-purple-50 hover:text-purple-700 transition">

                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>

                <span
                    x-show="count > 0"
                    x-text="count"
                    x-transition
                    class="absolute
                           -top-1
                           -right-1
                           flex
                           items-center
                           justify-center
                           min-w-[16px]
                           h-4
                           px-1
                           rounded-full
                           bg-red-400
                           text-white
                           text-[10px]
                           font-bold
                           leading-none">
                </span>

            </button>

            {{-- Dropdown --}}
            <div
                x-show="open"
                @click.away="open = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-1"
                class="absolute
                       right-0
                       mt-2
                       w-80
                       rounded-2xl
                       bg-white
                       border
                       border-[#E5E7EB]
                       shadow-[0_20px_50px_rgba(15,23,42,0.12)]
                       overflow-hidden
                       z-[70]"
                style="display: none;">

                {{-- Header --}}
                <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">Notificaciones</h3>
                    <span
                        x-show="count > 0"
                        x-text="count + ' pendientes'"
                        class="text-[10px] font-medium text-[#7C3AED] bg-[#F5F3FF] px-2 py-0.5 rounded-full">
                    </span>
                </div>

                {{-- Loading --}}
                <div x-show="loading" class="px-4 py-8 text-center">
                    <svg class="animate-spin h-5 w-5 text-[#7C3AED] mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <p class="text-xs text-gray-400 mt-2">Cargando...</p>
                </div>

                {{-- Empty state --}}
                <div
                    x-show="!loading && notifications.length === 0"
                    class="px-4 py-8 text-center"
                    style="display: none;">
                    <svg class="w-8 h-8 text-gray-300 mx-auto mb-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    <p class="text-xs text-gray-400">Sin notificaciones activas</p>
                </div>

                {{-- Notification list --}}
                <div
                    x-show="!loading && notifications.length > 0"
                    class="max-h-80 overflow-y-auto"
                    style="display: none;">

                    <template x-for="n in notifications" :key="n.id">
                        <button
                            @click="clickNotification(n)"
                            class="w-full text-left px-4 py-3 border-b border-gray-50 hover:bg-[#F5F3FF] transition border-l-3"
                            :class="n.read_at ? 'bg-white' : 'bg-[#F5F3FF]', getNotificationBorderClass(n.type)">

                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 shrink-0" :class="getNotificationIconColor(n.type)">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-gray-900 truncate" x-text="n.title"></p>
                                    <p class="text-[11px] text-gray-500 mt-0.5 line-clamp-2" x-text="n.message"></p>
                                    <p class="text-[10px] text-gray-400 mt-1" x-text="n.time_ago"></p>
                                </div>
                                <div x-show="!n.read_at" class="w-2 h-2 rounded-full bg-[#7C3AED] shrink-0 mt-1.5"></div>
                            </div>

                        </button>
                    </template>

                </div>

            </div>

        </div>


        {{-- Usuario --}}
        <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-3 rounded-2xl px-3 py-1 border border-transparent transition hover:border-gray-100">

            {{-- Avatar --}}
            <div
                class="w-10
                       h-10
                       rounded-full
                       bg-gray-100
                       flex
                       items-center
                       justify-center
                       text-[#6B7280]
                       font-semibold
                       text-sm overflow-hidden shrink-0">

                @if(auth()->user()->profile_photo)

                    <img
                        id="navbar-user-avatar"
                        src="{{ auth()->user()->profile_photo_url }}"
                        class="w-full h-full rounded-full object-cover"
                        alt="Avatar">

                @else

                    <img
                        id="navbar-user-avatar"
                        src="{{ asset('images/default-avatar.jpg') }}"
                        class="w-full h-full rounded-full object-cover"
                        alt="Avatar por defecto">

                @endif

            </div>

            {{-- Info --}}
            <div class="flex flex-col items-start min-w-0">
                <p class="text-sm font-semibold text-gray-900 truncate">
                    {{ auth()->user()->first_name }}
                </p>
                <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[9px] font-semibold text-red-700">
                    {{ auth()->user()->roles->first()->display_name ?? 'SIN ROL' }}
                </span>
            </div>

        </a>

    </div>

</nav>
