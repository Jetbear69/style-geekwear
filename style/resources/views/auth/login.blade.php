<x-guest-layout>

    @if (session('status'))
        <script>
            (function() {
                const status = @json(session('status'));
                if (typeof showToast === 'function') {
                    const message = status === 'passwords.reset' || status === 'Your password has been reset!'
                        ? 'Tu contraseña fue restablecida correctamente.'
                        : status;
                    showToast(message, 'success');
                }
            })();
        </script>
    @endif

    <form method="POST" action="{{ route('login') }}">

        @csrf

        <div class="space-y-2">

            <label class="block text-sm font-medium text-slate-700">

                Usuario o correo

            </label>

            <input
                type="text"
                name="login"
                value="{{ old('login', $rememberedLogin ?? '') }}"
                required
                autofocus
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
                ">

            @error('login')

                <p class="text-sm text-red-500 mt-2">

                    {{ $message }}

                </p>

            @enderror

        </div>

        <div class="mt-5 space-y-2">

            <label class="block text-sm font-medium text-slate-700">

                Contraseña

            </label>

            <input
                type="password"
                name="password"
                required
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
                ">

        </div>

        <div class="mt-5 flex items-center justify-between gap-4 px-1 py-1">

            <label class="flex items-center gap-3 text-sm text-slate-600 cursor-pointer select-none">

                <input
                    type="checkbox"
                    name="remember"
                    @checked(old('remember', ! empty($rememberedLogin)))
                    class="h-4 w-4 rounded border-[#E5E7EB] text-[#7C3AED] focus:ring-[#7C3AED]">

                Recordarme

            </label>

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
                shadow-[0_12px_30px_rgba(0,0,0,0.15)] transition-all duration-300 hover:!bg-gradient-to-r hover:!from-purple-900 hover:!via-purple-800 hover:!to-purple-700
            ">

            Iniciar sesión

        </button>

        <div class="mt-6">

            <a
                href="{{ route('password.request') }}"
                class="
                    text-sm
                    font-semibold
                    text-slate-500
                    hover:text-[#7C3AED]
                    transition
                ">

                ¿Olvidaste tu contraseña?

            </a>

        </div>

    </form>

</x-guest-layout>
