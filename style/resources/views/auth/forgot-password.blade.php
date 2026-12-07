<x-guest-layout>

    <div class="mb-4 text-sm text-slate-500">
        ¿Olvidaste tu contraseña? No hay problema. Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.
    </div>

    @if (session('status'))
        <script>
            (function() {
                const status = @json(session('status'));
                if (typeof showToast === 'function') {
                    const message = status === 'passwords.sent' || status === 'We have emailed your password reset link!'
                        ? 'Te enviamos un enlace de restablecimiento de contraseña.'
                        : status;
                    showToast(message, 'success');
                }
            })();
        </script>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div class="space-y-2">
            <label class="block text-sm font-medium text-slate-700">
                Correo electrónico
            </label>

            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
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

            @error('email')
                <p class="text-sm text-red-500 mt-2">
                    {{ $message }}
                </p>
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
                shadow-[0_12px_30px_rgba(0,0,0,0.15)] transition-all duration-300 hover:!bg-gradient-to-r hover:!from-purple-900 hover:!via-purple-800 hover:!to-purple-700
            ">
            Enviar enlace de restablecimiento
        </button>
    </form>
</x-guest-layout>
