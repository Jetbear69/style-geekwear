@extends('shop.account.layout')

@section('account_title', 'Configuración')

@section('account_content')
    <section id="profile-form" class="scroll-mt-28 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Información personal</h2>

        <form method="POST" action="{{ route('shop.account.settings.update') }}" enctype="multipart/form-data" class="mt-5">
            @csrf
            @method('PUT')

            {{-- Avatar + cambio de foto juntos, arriba --}}
            <div class="flex flex-wrap items-center gap-6 border-b border-slate-100 pb-5">
                @php
                    $avatar = $customer->profile_photo ? asset($customer->profile_photo) : null;
                    $initials = strtoupper(mb_substr(trim($customer->first_name ?? ''), 0, 1).mb_substr(trim($customer->last_name ?? ''), 0, 1));
                @endphp
                @if($avatar)
                    <img src="{{ $avatar }}" alt="{{ $customer->full_name }}" class="h-16 w-16 shrink-0 rounded-full object-cover ring-2 ring-purple-500/30">
                @else
                    <span class="inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-shop-dark text-lg font-bold text-white">{{ $initials ?: 'C' }}</span>
                @endif
                <div class="min-w-[220px] flex-1">
                    <label for="cfg-photo" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Avatar de perfil <span class="font-medium normal-case text-slate-400">(JPG, PNG o WebP, máx. 2 MB)</span></label>
                    <input type="file" id="cfg-photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-xs text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-shop-dark file:px-4 file:py-1.5 file:text-xs file:font-bold file:text-white focus:outline-none focus:ring-4 transition {{ $errors->has('profile_photo') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('profile_photo')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                    @if($customer->profile_photo)
                        <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-500">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-red-500 focus:ring-red-200">
                            Quitar foto actual
                        </label>
                    @endif
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="cfg-first" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Nombres</label>
                    <input type="text" id="cfg-first" name="first_name" value="{{ old('first_name', $customer->first_name) }}" required minlength="2" maxlength="100" pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' .-]{2,100}" title="Solo letras, espacios, apóstrofes, puntos y guiones." autocomplete="given-name" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('first_name') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('first_name')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cfg-last" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Apellidos</label>
                    <input type="text" id="cfg-last" name="last_name" value="{{ old('last_name', $customer->last_name) }}" required minlength="2" maxlength="100" pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' .-]{2,100}" title="Solo letras, espacios, apóstrofes, puntos y guiones." autocomplete="family-name" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('last_name') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('last_name')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cfg-email" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Correo electrónico</label>
                    <input type="email" id="cfg-email" name="email" value="{{ old('email', $customer->email) }}" required maxlength="150" autocomplete="email" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('email') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cfg-dni" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-shop-dark">DNI</label>
                    <input type="text" id="cfg-dni" name="dni" value="{{ old('dni', $customer->dni) }}" maxlength="8" minlength="8" pattern="[0-9]{8}" inputmode="numeric" placeholder="8 dígitos" title="El DNI debe tener exactamente 8 números." class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:outline-none focus:ring-4 transition {{ $errors->has('dni') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('dni')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="cfg-phone" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Teléfono</label>
                    <input type="tel" id="cfg-phone" name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="20" minlength="6" pattern="[0-9+() -]{6,20}" autocomplete="tel" inputmode="tel" placeholder="999 999 999" title="Solo números y los símbolos + - ( ). Debe tener entre 6 y 15 dígitos." class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:outline-none focus:ring-4 transition {{ $errors->has('phone') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('phone')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-3xl border border-black bg-black px-8 py-3 text-xs font-bold text-white transition hover:text-white">Guardar cambios</button>
                </div>
            </div>
        </form>
    </section>

    <section class="mt-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <h2 class="font-neue text-lg font-black uppercase text-shop-dark">Seguridad de la cuenta</h2>
        @if($customer->password_set_at)
            <p class="mt-1 text-xs text-slate-500">Cambia tu contraseña cuando lo necesites. Nunca la compartas.</p>
        @else
            <p class="mt-1 text-xs text-slate-500">Si te logueaste con Google. Crea una contraseña para poder ingresar también con tu correo.</p>
        @endif
        <form method="POST" action="{{ route('shop.account.password.update') }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            @if($customer->password_set_at)
                <div class="sm:col-span-2">
                    <label for="cfg-current" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Contraseña actual</label>
                    <input type="password" id="cfg-current" name="current_password" required autocomplete="current-password" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('current_password') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                    @error('current_password')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label for="cfg-new" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">{{ $customer->password_set_at ? 'Nueva contraseña' : 'Contraseña' }}</label>
                <input type="password" id="cfg-new" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:outline-none focus:ring-4 transition {{ $errors->has('password') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                @error('password')<p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="cfg-confirm" class="mb-1.5 block text-xs font-bold tracking-wide text-shop-dark">Confirmar contraseña</label>
                <input type="password" id="cfg-confirm" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-[#E5E7EB] bg-white px-3.5 py-2.5 text-sm text-shop-dark focus:border-purple-500 focus:outline-none focus:ring-4 focus:ring-purple-500/15 transition">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="inline-flex items-center justify-center rounded-3xl border border-black bg-white px-8 py-3 text-xs font-bold text-shop-dark transition hover:bg-slate-50">{{ $customer->password_set_at ? 'Actualizar contraseña' : 'Crear contraseña' }}</button>
            </div>
        </form>
    </section>
@endsection
