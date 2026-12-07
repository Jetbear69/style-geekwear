<x-guest-layout>

    <div class="mb-4 text-sm text-slate-500">
        Ingresá tu nueva contraseña a continuación.
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="space-y-2">
            <label for="email" class="block text-sm font-medium text-slate-700">Correo electrónico</label>

            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email', $request->email) }}"
                required
                autofocus
                autocomplete="username"
                class="
                    w-full
                    h-12
                    rounded-xl
                    border
                    border-[#E5E7EB]
                    bg-white
                    text-slate-900
                    placeholder-slate-400
                    px-5
                    shadow-[0_1px_2px_rgba(15,23,42,0.04)]
                    transition
                    focus:border-[#7C3AED]
                    focus:ring-4
                    focus:ring-[#7C3AED]/15
                    focus:bg-white
                "
            >

            @error('email')
                <p class="text-sm text-red-500 mt-2">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5 space-y-2">
            <label for="password" class="block text-sm font-medium text-slate-700">Contraseña</label>

            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="new-password"
                class="
                    w-full
                    h-12
                    rounded-xl
                    border
                    border-[#E5E7EB]
                    bg-white
                    text-slate-900
                    placeholder-slate-400
                    px-5
                    shadow-[0_1px_2px_rgba(15,23,42,0.04)]
                    transition
                    focus:border-[#7C3AED]
                    focus:ring-4
                    focus:ring-[#7C3AED]/15
                    focus:bg-white
                "
            >

            @error('password')
                <p class="text-sm text-red-500 mt-2">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5 space-y-2">
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirmar contraseña</label>

            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                required
                autocomplete="new-password"
                class="
                    w-full
                    h-12
                    rounded-xl
                    border
                    border-[#E5E7EB]
                    bg-white
                    text-slate-900
                    placeholder-slate-400
                    px-5
                    shadow-[0_1px_2px_rgba(15,23,42,0.04)]
                    transition
                    focus:border-[#7C3AED]
                    focus:ring-4
                    focus:ring-[#7C3AED]/15
                    focus:bg-white
                "
            >

            @error('password_confirmation')
                <p class="text-sm text-red-500 mt-2">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="
                w-full
                h-12
                mt-8
                rounded-xl
                bg-black
                text-white
                font-semibold
                shadow-[0_12px_30px_rgba(0,0,0,0.15)]
                transition-all duration-300
                hover:!bg-gradient-to-r hover:!from-purple-900 hover:!via-purple-800 hover:!to-purple-700
            "
        >
            Restablecer contraseña
        </button>
    </form>
</x-guest-layout>
