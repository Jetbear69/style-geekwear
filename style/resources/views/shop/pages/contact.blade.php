@extends('layouts.shop')

@section('content')
    {{-- Banner principal --}}
    <section class="relative bg-black text-white md:h-[500px] overflow-hidden">
        <img src="{{ asset('images/shop/banner-contacto.jpg') }}" alt="Contacto Style Geek Wear" class="absolute inset-y-0 right-0 w-full md:w-1/2 h-auto object-contain opacity-90" />
        <div class="absolute inset-0 bg-gradient-to-r from-black via-black/95 to-transparent"></div>
        <div class="relative z-10 mx-auto flex min-h-[340px] max-w-7xl items-center px-4 py-16 sm:px-6 md:min-h-[420px] lg:px-8">
            <div class="max-w-xl">
                <h1 class="font-neue text-4xl sm:text-6xl font-black uppercase leading-[0.95] md:text-8xl">Contáctanos</h1>
                <p class="mt-5 max-w-lg text-base leading-7 text-slate-200 md:text-lg">¿Tienes alguna consulta, duda o necesitas ayuda con tu pedido? Escríbenos, estaremos encantados de ayudarte.</p>
            </div>
        </div>
    </section>

    {{-- Sección principal --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 md:py-20 lg:px-8">
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            {{-- Formulario (izquierda, 2/3 en desktop, primero en móvil) --}}
            <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8 lg:col-span-2">
                <h2 class="font-neue text-3xl sm:text-4xl md:text-5xl font-black uppercase text-shop-dark">Escríbenos<br>tu consulta</h2>
                <p class="mt-3 text-sm leading-6 text-gray-600">Completa el formulario y te responderemos a tu correo electrónico.*</p>

                @if(session('contact_success'))
                    <div data-contact-server-success class="mt-6 flex items-start gap-3 rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900" role="status">
                        <x-lucide-check-circle-2 class="mt-0.5 h-5 w-5 shrink-0 text-teal-500" />
                        <p>{{ session('contact_success') }}</p>
                    </div>
                @endif

                @if(session('contact_error'))
                    <div data-contact-server-error class="mt-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                        <x-lucide-alert-circle class="mt-0.5 h-5 w-5 shrink-0 text-red-500" />
                        <p>{{ session('contact_error') }}</p>
                    </div>
                @endif

                <form id="contact-form" method="POST" action="{{ route('shop.contact.send') }}" novalidate class="mt-6 space-y-5">
                    @csrf
                    {{-- Honeypot anti-spam --}}
                    <div class="hidden" aria-hidden="true">
                        <label>Empresa<input type="text" name="company" id="contact-company" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div>
                        <label for="contact-name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-shop-dark">Nombre completo <span class="text-purple-500">*</span></label>
                        <input type="text" id="contact-name" name="name" value="{{ old('name') }}" required minlength="2" maxlength="80" autocomplete="name" inputmode="text" placeholder="Tu nombre completo" aria-describedby="error-name" class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:outline-none focus:ring-4 transition {{ $errors->has('name') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                        <p id="error-name" @if(!$errors->has('name')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('name'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <label for="contact-email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-shop-dark">Correo electrónico <span class="text-purple-500">*</span></label>
                        <input type="email" id="contact-email" name="email" value="{{ old('email') }}" required maxlength="120" autocomplete="email" placeholder="tucorreo@email.com" aria-describedby="error-email" class="w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:outline-none focus:ring-4 transition {{ $errors->has('email') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                        <p id="error-email" @if(!$errors->has('email')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('email'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <span id="contact-subject-label" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-shop-dark">Asunto <span class="text-purple-500">*</span></span>
                    <div x-data="{ open: false, subject: @js(old('subject', '')), options: [{ value: 'producto', label: 'Consulta sobre un producto' }, { value: 'pedido', label: 'Consulta sobre un pedido' }, { value: 'envios', label: 'Información sobre envíos' }, { value: 'cambios', label: 'Cambios o problemas con un producto' }, { value: 'otro', label: 'Otro motivo' }] }" @click.outside="open = false" class="relative">
                        <input type="hidden" name="subject" x-model="subject">
                        <button type="button" data-subject-button @click="open = !open" @keydown.escape.window="open = false" aria-haspopup="listbox" aria-labelledby="contact-subject-label" aria-describedby="error-subject" x-bind:aria-expanded="open ? 'true' : 'false'" class="inline-flex w-full items-center justify-between gap-3 rounded-lg border bg-white px-3 py-2.5 text-left text-sm text-shop-dark transition hover:border-purple-500 focus:outline-none focus:ring-4 {{ $errors->has('subject') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">
                            <span x-text="options.find(option => option.value === subject)?.label || 'Selecciona un motivo...'"></span>
                            <x-lucide-chevron-down class="h-4 w-4 shrink-0 text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180 text-purple-600' : ''" />
                        </button>
                        <div x-show="open" x-cloak x-transition role="listbox" class="absolute left-0 right-0 top-full z-30 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                            <template x-for="option in options" :key="option.value">
                                <button type="button" role="option" data-subject-option @click="subject = option.value; open = false" class="flex w-full items-center justify-between whitespace-nowrap px-3 py-2 text-left text-sm text-slate-600 transition hover:bg-purple-500/10 hover:text-purple-600" :class="subject === option.value ? 'bg-purple-500/10 font-semibold text-purple-600' : ''">
                                    <span x-text="option.label"></span>
                                    <x-lucide-check class="h-4 w-4" x-show="subject === option.value" />
                                </button>
                            </template>
                        </div>
                    </div>
                        <p id="error-subject" @if(!$errors->has('subject')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('subject'){{ $message }}@enderror</p>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="contact-message" class="block text-xs font-bold uppercase tracking-wide text-shop-dark">Mensaje <span class="text-purple-500">*</span></label>
                            <span id="contact-message-count" class="text-[11px] font-medium text-slate-400">0 / 1000</span>
                        </div>
                        <textarea id="contact-message" name="message" rows="6" required minlength="10" maxlength="1000" placeholder="Cuéntanos tu consulta con el mayor detalle posible..." aria-describedby="error-message" class="w-full resize-y rounded-lg border bg-white px-3 py-2.5 text-sm text-shop-dark placeholder:text-slate-400 focus:outline-none focus:ring-4 transition {{ $errors->has('message') ? 'border-red-400 focus:border-red-400 focus:ring-red-100' : 'border-[#E5E7EB] focus:border-purple-500 focus:ring-purple-500/15' }}">{{ old('message') }}</textarea>
                        <p id="error-message" @if(!$errors->has('message')) hidden @endif class="mt-1.5 text-xs font-medium text-red-500">@error('message'){{ $message }}@enderror</p>
                    </div>

                    <button type="submit" id="contact-submit" class="relative inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-teal-500 px-8 py-3 text-md font-bold text-white transition-colors duration-300 hover:text-white disabled:cursor-not-allowed disabled:opacity-70">
                        <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="contact-submit-fill" class="aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span></span>
                        <span class="relative z-10 inline-flex items-center gap-2"><x-lucide-send class="h-4 w-4" /><span id="contact-submit-label">Enviar mensaje</span></span>
                    </button>
                    <p class="text-xs italic leading-5 text-slate-400">*Tener en cuenta que responderemos los correos electrónicos en el lapso de 24 horas. Si necesita una respuesta más rápida, puedes contactarnos por WhatsApp.</p>
                </form>
            </div>

            {{-- Columna derecha (1/3 en desktop, debajo en móvil) --}}
            <div class="space-y-6 lg:sticky lg:top-24">
                {{-- Tarjeta WhatsApp con fondo banner-whatsapp.jpg --}}
                <div class="relative overflow-hidden rounded-3xl shadow-sm">
                    <img src="{{ asset('images/shop/banner-whatsapp.jpg') }}" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full object-cover" />
                    <div class="absolute inset-0 bg-black/65"></div>
                    <div class="relative p-6 text-white sm:p-7">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-green-500 text-white">
                            <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor"><path d="M 12.011719 2 C 6.5057187 2 2.0234844 6.478375 2.0214844 11.984375 C 2.0204844 13.744375 2.4814687 15.462563 3.3554688 16.976562 L 2 22 L 7.2324219 20.763672 C 8.6914219 21.559672 10.333859 21.977516 12.005859 21.978516 L 12.009766 21.978516 C 17.514766 21.978516 21.995047 17.499141 21.998047 11.994141 C 22.000047 9.3251406 20.962172 6.8157344 19.076172 4.9277344 C 17.190172 3.0407344 14.683719 2.001 12.011719 2 z M 12.009766 4 C 14.145766 4.001 16.153109 4.8337969 17.662109 6.3417969 C 19.171109 7.8517969 20.000047 9.8581875 19.998047 11.992188 C 19.996047 16.396187 16.413812 19.978516 12.007812 19.978516 C 10.674812 19.977516 9.3544062 19.642812 8.1914062 19.007812 L 7.5175781 18.640625 L 6.7734375 18.816406 L 4.8046875 19.28125 L 5.2851562 17.496094 L 5.5019531 16.695312 L 5.0878906 15.976562 C 4.3898906 14.768562 4.0204844 13.387375 4.0214844 11.984375 C 4.0234844 7.582375 7.6067656 4 12.009766 4 z M 8.4765625 7.375 C 8.3095625 7.375 8.0395469 7.4375 7.8105469 7.6875 C 7.5815469 7.9365 6.9355469 8.5395781 6.9355469 9.7675781 C 6.9355469 10.995578 7.8300781 12.182609 7.9550781 12.349609 C 8.0790781 12.515609 9.68175 15.115234 12.21875 16.115234 C 14.32675 16.946234 14.754891 16.782234 15.212891 16.740234 C 15.670891 16.699234 16.690438 16.137687 16.898438 15.554688 C 17.106437 14.971687 17.106922 14.470187 17.044922 14.367188 C 16.982922 14.263188 16.816406 14.201172 16.566406 14.076172 C 16.317406 13.951172 15.090328 13.348625 14.861328 13.265625 C 14.632328 13.182625 14.464828 13.140625 14.298828 13.390625 C 14.132828 13.640625 13.655766 14.201187 13.509766 14.367188 C 13.363766 14.534188 13.21875 14.556641 12.96875 14.431641 C 12.71875 14.305641 11.914938 14.041406 10.960938 13.191406 C 10.218937 12.530406 9.7182656 11.714844 9.5722656 11.464844 C 9.4272656 11.215844 9.5585938 11.079078 9.6835938 10.955078 C 9.7955938 10.843078 9.9316406 10.663578 10.056641 10.517578 C 10.180641 10.371578 10.223641 10.267562 10.306641 10.101562 C 10.389641 9.9355625 10.347156 9.7890625 10.285156 9.6640625 C 10.223156 9.5390625 9.737625 8.3065 9.515625 7.8125 C 9.328625 7.3975 9.131125 7.3878594 8.953125 7.3808594 C 8.808125 7.3748594 8.6425625 7.375 8.4765625 7.375 z"></path></svg>
                        </span>
                        <p class="mt-4 text-xs font-bold uppercase tracking-[0.22em] text-teal-500">Contacto directo por:</p>
                        <h3 class="mt-1 font-neue text-3xl font-black">WhatsApp</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-200">Escríbenos y recibe una atención más rápida y personalizada.*</p>
                        @if($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" id="contact-whatsapp-btn" class="relative mt-5 inline-flex w-full items-center justify-center overflow-hidden rounded-3xl border border-black bg-teal-500 px-6 py-3 text-sm font-semibold text-white transition-colors duration-300 hover:text-white">
                                <span class="absolute inset-0 flex items-center justify-center overflow-hidden"><span id="contact-whatsapp-fill" class="aspect-square w-full rounded-full bg-shop-purple transition-transform duration-300 ease-out translate-y-full"></span></span>
                                <span class="relative z-10 inline-flex items-center gap-2"><x-lucide-send class="h-4 w-4" />Chatear Ahora</span>
                            </a>
                        @else
                            <p class="mt-5 rounded-xl bg-white/10 p-3 text-xs leading-5 text-slate-200">WhatsApp pendiente de configuración. Define el teléfono de la tienda en Ajustes para habilitar el botón.</p>
                            <span class="mt-3 inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-3xl bg-teal-500 px-6 py-3 text-sm font-semibold text-white/80">Chatear por WhatsApp <span aria-hidden="true">→</span></span>
                        @endif
                    </div>
                </div>

                {{-- Tarjeta horario --}}
                <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="flex items-center">
                        <span class="inline-flex h-9 w-9 items-center text-shop-dark"><x-lucide-clock class="h-4 w-4" /></span>
                        <h3 class="font-neue text-lg font-black uppercase text-shop-dark">Horario de atención</h3>
                    </div>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3"><span class="font-semibold text-shop-dark">Lunes a viernes</span><span class="text-slate-500">8:00 - 20:00</span></li>
                        <li class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3"><span class="font-semibold text-shop-dark">Sábados</span><span class="text-slate-500">9:00 - 13:00</span></li>
                    </ul>
                    <p class="mt-4 text-xs italic leading-5 text-slate-500">*Los mensajes recibidos por Whatsapp seran respondidos en el lapso de 30 minutos dependiendo de la disponibilidad del equipo de atención.</p>
                </div>

                {{-- Tarjeta redes --}}
                <div class="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                    <h3 class="font-neue text-lg font-black uppercase text-shop-dark">Nuestras redes sociales</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-600">No te pierdas nuestras novedades, lanzamientos y más contenido geek.</p>
                    <div class="mt-4 flex items-center gap-3">
                        <a href="#" aria-label="Facebook" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-black text-white transition hover:bg-purple-600"><svg viewBox="0 0 32 32" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M 19.253906 2 C 15.311906 2 13 4.0821719 13 8.8261719 L 13 13 L 8 13 L 8 18 L 13 18 L 13 30 L 18 30 L 18 18 L 22 18 L 23 13 L 18 13 L 18 9.671875 C 18 7.884875 18.582766 7 20.259766 7 L 23 7 L 23 2.2050781 C 22.526 2.1410781 21.144906 2 19.253906 2 z"></path></svg></a>
                        <a href="#" aria-label="Instagram" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-black text-white transition hover:bg-purple-600"><svg viewBox="0 0 48 48" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M 16.5 5 C 10.16639 5 5 10.16639 5 16.5 L 5 31.5 C 5 37.832757 10.166209 43 16.5 43 L 31.5 43 C 37.832938 43 43 37.832938 43 31.5 L 43 16.5 C 43 10.166209 37.832757 5 31.5 5 L 16.5 5 z M 16.5 8 L 31.5 8 C 36.211243 8 40 11.787791 40 16.5 L 40 31.5 C 40 36.211062 36.211062 40 31.5 40 L 16.5 40 C 11.787791 40 8 36.211243 8 31.5 L 8 16.5 C 8 11.78761 11.78761 8 16.5 8 z M 34 12 C 32.895 12 32 12.895 32 14 C 32 15.105 32.895 16 34 16 C 35.105 16 36 15.105 36 14 C 36 12.895 35.105 12 34 12 z M 24 14 C 18.495178 14 14 18.495178 14 24 C 14 29.504822 18.495178 34 24 34 C 29.504822 34 34 29.504822 34 24 C 34 18.495178 29.504822 14 24 14 z M 24 17 C 27.883178 17 31 20.116822 31 24 C 31 27.883178 27.883178 31 24 31 C 20.116822 31 17 27.883178 17 24 C 17 20.116822 20.116822 17 24 17 z"></path></svg></a>
                        <a href="#" aria-label="TikTok" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-black text-white transition hover:bg-purple-600"><svg viewBox="0 0 2859 3333" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M2081 0c55 473 319 755 778 785v532c-266 26-499-61-770-225v995c0 1264-1378 1659-1932 753-356-583-138-1606 1004-1647v561c-87 14-180 36-265 65-254 86-398 247-358 531 77 544 1075 705 992-358V1h551z"></path></svg></a>
                        <a href="#" aria-label="YouTube" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-black text-white transition hover:bg-purple-600"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M23.5 7.2s-.2-1.6-.9-2.3c-.9-.9-1.9-.9-2.4-1C16.9 3.6 12 3.6 12 3.6s-4.9 0-8.2.3c-.5.1-1.5.1-2.4 1-.7.7-.9 2.3-.9 2.3S.3 9.1.3 11v1.8c0 1.9.2 3.8.2 3.8s.2 1.6.9 2.3c.9.9 2 .9 2.6 1 1.9.2 8 .3 8 .3s4.9 0 8.2-.3c.5-.1 1.5-.1 2.4-1 .7-.7.9-2.3.9-2.3s.2-1.9.2-3.8V11c0-1.9-.2-3.8-.2-3.8zM9.8 15.1V8.4l6.2 3.4-6.2 3.3z"/></svg></a>
                    </div>
                    <p class="font-dancing mt-4 text-3xl font-bold text-teal-500">¡Únete a la comunidad!</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Preguntas frecuentes --}}
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 md:pb-20 lg:px-8">
        <h2 class="font-neue text-3xl sm:text-4xl md:text-5xl font-black uppercase text-shop-dark">Respuestas<br>sin dar vueltas</h2>
        <p class="mt-3 max-w-2xl leading-6 text-gray-600">Encuentra aquí las respuestas a las preguntas más frecuentes.</p>
        <div class="mt-8 space-y-4" id="contact-faq">
            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                <button type="button" class="faq-toggle flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-md font-semibold text-shop-dark transition hover:text-purple-500" aria-expanded="false">
                    <span>¿Cómo reviso el estado de mi pedido?</span>
                    <x-lucide-plus class="faq-icon h-5 w-5 shrink-0 text-purple-600 transition-transform duration-300" aria-hidden="true" />
                </button>
                <div class="faq-panel grid grid-rows-[0fr] transition-all duration-300 ease-out">
                    <div class="overflow-hidden"><p class="px-5 pb-5 text-sm leading-6 text-gray-600">Inicia sesión y entra a <span class="font-semibold text-shop-dark">Cuenta / Mis pedidos</span> para ver el estado actualizado de tu compra. Si aún no tienes cuenta o tu pedido no aparece, escríbenos por el formulario o WhatsApp con tu número de pedido.</p></div>
                </div>
            </div>
            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                <button type="button" class="faq-toggle flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-md font-semibold text-shop-dark transition hover:text-purple-500" aria-expanded="false">
                    <span>¿Cuánto tarda el envío a provincia?</span>
                    <x-lucide-plus class="faq-icon h-5 w-5 shrink-0 text-purple-600 transition-transform duration-300" aria-hidden="true" />
                </button>
                <div class="faq-panel grid grid-rows-[0fr] transition-all duration-300 ease-out">
                    <div class="overflow-hidden"><p class="px-5 pb-5 text-sm leading-6 text-gray-600">Realizamos envíos a todo el Perú. El plazo exacto a provincia está <span class="font-semibold text-shop-dark">pendiente de confirmación</span>: depende del destino y del courier. Escríbenos con tu ciudad y te confirmamos el tiempo estimado antes de comprar.</p></div>
                </div>
            </div>
            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                <button type="button" class="faq-toggle flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-md font-semibold text-shop-dark transition hover:text-purple-500" aria-expanded="false">
                    <span>¿Qué métodos de pago aceptan?</span>
                    <x-lucide-plus class="faq-icon h-5 w-5 shrink-0 text-purple-600 transition-transform duration-300" aria-hidden="true" />
                </button>
                <div class="faq-panel grid grid-rows-[0fr] transition-all duration-300 ease-out">
                    <div class="overflow-hidden"><p class="px-5 pb-5 text-sm leading-6 text-gray-600">Aceptamos <span class="font-semibold text-shop-dark">Yape, Plin y tarjeta (Visa, Mastercard y American Express)</span>. Al confirmar tu pedido verás las opciones disponibles.</p></div>
                </div>
            </div>
            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                <button type="button" class="faq-toggle flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-md font-semibold text-shop-dark transition hover:text-purple-500" aria-expanded="false">
                    <span>¿Qué hago si recibí un producto con problemas?</span>
                    <x-lucide-plus class="faq-icon h-5 w-5 shrink-0 text-purple-600 transition-transform duration-300" aria-hidden="true" />
                </button>
                <div class="faq-panel grid grid-rows-[0fr] transition-all duration-300 ease-out">
                    <div class="overflow-hidden"><p class="px-5 pb-5 text-sm leading-6 text-gray-600">Escríbenos por el formulario o WhatsApp con tu número de pedido y fotos del producto. Lo revisamos contigo y te indicamos el siguiente paso. Las condiciones exactas de cambios están <span class="font-semibold text-shop-dark">pendientes de confirmación</span> en las políticas de la tienda.</p></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Beneficios --}}
    <section class="bg-teal-500 text-shop-dark rounded-t-3xl">
        <div class="max-w-7xl mx-auto grid grid-cols-1 items-stretch md:grid-cols-3">
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-24 w-24 shrink-0" fill="currentColor" aria-hidden="true">
                    <path d="M89.334 47.69 79.145 36.229a2.963 2.963 0 0 0-1.97-.885h-9.356v-6.467c0-3.053-2.1-5.537-4.681-5.537H31.866c-2.581 0-4.681 2.484-4.681 5.537v30.23c0 1.758 1.245 3.188 2.774 3.188h7.277c.563 2.495 2.794 4.365 5.457 4.365s4.893-1.87 5.457-4.365h17.669v-1h2v1h7.542c.563 2.495 2.794 4.365 5.457 4.365s4.894-1.87 5.457-4.365h1.089c1.453 0 2.636-1.183 2.636-2.636V49.441c0-.644-.236-1.266-.666-1.751ZM86.773 47.819H74.619a.463.463 0 0 1-.463-.462v-5.44c0-.255.208-.463.463-.463h6.495l5.659 6.365ZM42.693 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM48.232 60.295c-.376-2.724-2.713-4.831-5.539-4.831s-5.163 2.107-5.539 4.831h-7.195c-.366 0-.774-.487-.774-1.188v-30.23c0-1.95 1.203-3.537 2.681-3.537h31.272c1.479 0 2.681 1.587 2.681 3.537v22.065H38.095a1 1 0 1 0 0 2h27.724v7.353H48.232ZM80.817 64.66a3.598 3.598 0 1 1 0-7.197 3.598 3.598 0 0 1 0 7.197ZM87.364 60.295h-1.007c-.376-2.724-2.714-4.831-5.54-4.831s-5.163 2.107-5.539 4.831h-7.46V37.344h9.356c.182 0 .354.078.476.214l1.686 1.896h-4.717a2.463 2.463 0 0 0-2.463 2.463v5.44a2.462 2.462 0 0 0 2.463 2.462H88v9.84c0 .351-.285.636-.636.636Z" />
                    <path d="M21.207 52.942H8.615a1 1 0 1 1 0-2h12.592a1 1 0 1 1 0 2ZM21.207 46.031H4.617a1 1 0 1 1 0-2h16.59a1 1 0 1 1 0 2ZM21.207 39.121H1a1 1 0 1 1 0-2h20.207a1 1 0 1 1 0 2Z" />
                </svg>
                <div>
                    <h4 class="font-semibold uppercase font-neue">Envíos a todo el Perú</h4>
                    <p class="mt-1 text-sm text-shop-dark/75 font-semibold">Recibe tu pedido en tu ciudad.</p>
                </div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="relative flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" aria-hidden="true">
                    <path d="M45 89.998c-.867 0-1.734-.137-2.559-.41C22.855 83.082 10.2 67.552 10.2 50.022V18.234c0-2.718 1.936-5.043 4.603-5.529 10.332-1.879 19.341-5.76 26.775-11.534 2.014-1.564 4.828-1.564 6.843 0 7.435 5.774 16.442 9.655 26.775 11.534 2.666.485 4.602 2.811 4.602 5.529v31.788c0 17.53-12.654 33.061-32.238 39.566-.826.273-1.693.41-2.56.41ZM15.519 16.641c-.764.139-1.318.809-1.318 1.593v31.788c0 15.776 11.58 29.817 29.5 35.77.837.279 1.76.277 2.6 0 17.919-5.952 29.498-19.993 29.498-35.77V18.234c0-.784-.555-1.455-1.318-1.593-10.972-1.996-20.564-6.138-28.512-12.31-.57-.441-1.366-.442-1.937 0-7.948 6.172-17.541 10.314-28.513 12.31Z" />
                    <path d="M40.439 58.572c-.613 0-1.191-.281-1.571-.762l-9.121-11.572a2 2 0 1 1 3.142-2.476l7.55 9.58 16.672-21.152a2 2 0 1 1 3.141 2.476L42.01 57.811c-.379.48-.958.761-1.571.761Z" />
                </svg>
                <div>
                    <h4 class="font-semibold uppercase font-neue">Pagos 100% seguros</h4>
                    <p class="mt-1 text-sm text-shop-dark/75 font-semibold">Compra con confianza y protección.</p>
                </div>
                <span class="absolute bottom-0 left-1/2 h-px w-10 -translate-x-1/2 bg-shop-dark/15 md:bottom-auto md:left-auto md:right-0 md:top-1/2 md:h-8 md:w-px md:-translate-y-1/2 md:translate-x-0"></span>
            </div>
            <div class="flex items-center gap-4 px-6 py-7 lg:px-10">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 90 90" class="h-12 w-12 shrink-0" fill="currentColor" stroke="currentColor" stroke-width="0.7" stroke-linejoin="round" aria-hidden="true">
                    <path d="M45 89.761c-2.41 0-4.82-.716-6.923-2.147-2.042-1.391-4.517-2.002-6.973-1.719-5.054.589-9.867-1.946-12.261-6.435-1.163-2.181-3.072-3.872-5.376-4.762-4.745-1.835-7.833-6.309-7.866-11.395-.016-2.471-.921-4.856-2.547-6.716-3.348-3.831-4.003-9.227-1.669-13.746 1.134-2.195 1.441-4.727.866-7.13-1.185-4.947.742-10.029 4.91-12.946 2.024-1.417 3.473-3.516 4.08-5.911 1.249-4.931 5.317-8.535 10.364-9.182 2.45-.314 4.709-1.499 6.359-3.337 3.398-3.786 8.675-5.087 13.444-3.314 2.315.861 4.866.861 7.181 0 4.769-1.772 10.046-.472 13.444 3.313 1.65 1.839 3.909 3.024 6.359 3.338 5.046.646 9.115 4.251 10.365 9.182.606 2.395 2.055 4.494 4.079 5.911 4.169 2.918 6.096 8 4.911 12.946-.576 2.403-.268 4.935.865 7.13 2.335 4.519 1.68 9.915-1.668 13.746-1.626 1.86-2.531 4.245-2.547 6.716-.033 5.086-3.12 9.56-7.866 11.394-2.303.891-4.213 2.583-5.376 4.763-2.392 4.489-7.211 7.019-12.26 6.435-2.45-.281-4.93.329-6.974 1.718-2.103 1.431-4.513 2.147-6.923 2.147ZM32.279 83.828c2.458 0 4.874.738 6.923 2.133 3.522 2.397 8.075 2.398 11.596 0 2.439-1.661 5.399-2.389 8.327-2.052 4.233.487 8.264-1.628 10.267-5.39 1.389-2.604 3.669-4.623 6.42-5.686 3.973-1.538 6.56-5.284 6.587-9.544.02-2.95 1.099-5.798 3.041-8.018 2.805-3.208 3.353-7.727 1.397-11.512-1.353-2.621-1.72-5.644-1.033-8.513.993-4.143-.621-8.399-4.112-10.843-2.417-1.692-4.147-4.198-4.872-7.058-1.047-4.13-4.454-7.148-8.68-7.69-2.926-.374-5.623-1.79-7.593-3.985-2.845-3.169-7.264-4.261-11.259-2.775-2.765 1.027-5.81 1.027-8.576 0-3.995-1.486-8.417-.394-11.263 2.777-1.97 2.196-4.667 3.611-7.593 3.985-4.226.542-7.634 3.56-8.68 7.69-.724 2.86-2.454 5.366-4.872 7.058-3.491 2.443-5.104 6.699-4.112 10.843.687 2.869.32 5.892-1.034 8.513-1.955 3.785-1.407 8.304 1.398 11.512 1.942 2.22 3.022 5.068 3.041 8.018.028 4.26 2.613 8.006 6.587 9.543 2.751 1.064 5.031 3.084 6.419 5.687 2.004 3.76 6.031 5.873 10.268 5.39.467-.056.936-.084 1.403-.084Z" />
                    <polygon points="26.39,25.22 29.46,26.81 28.86,23.4 31.32,20.97 27.89,20.5 26.34,17.41 24.83,20.52 21.41,21.04 23.9,23.43 23.34,26.85" />
                    <polygon points="63.66,24.98 66.74,26.56 66.13,23.16 68.59,20.73 65.17,20.25 63.61,17.16 62.1,20.27 58.68,20.79 61.18,23.19 60.61,26.6" />
                    <polygon points="26.39,71.2 29.46,72.8 28.86,69.39 31.32,66.96 27.89,66.48 26.34,63.39 24.83,66.5 21.41,67.02 23.9,69.42 23.34,72.83" />
                    <polygon points="63.66,70.96 66.74,72.55 66.13,69.14 68.59,66.72 65.17,66.24 63.61,63.15 62.1,66.26 58.68,66.78 61.18,69.18 60.61,72.59" />
                    <polygon points="45,19.49 49.43,21.82 48.58,16.89 52.17,13.4 47.22,12.68 45,8.19 42.78,12.68 37.83,13.4 41.42,16.89 40.57,21.82" />
                    <polygon points="45,79.48 49.43,81.81 48.58,76.87 52.17,73.38 47.22,72.66 45,68.17 42.78,72.66 37.83,73.38 41.42,76.87 40.57,81.81" />
                    <path d="M65.985 60.201H24.014c-8.384 0-15.204-6.82-15.204-15.204s6.82-15.204 15.204-15.204h41.971c8.384 0 15.205 6.82 15.205 15.204s-6.82 15.204-15.205 15.204ZM24.014 31.793c-7.281 0-13.205 5.924-13.205 13.205s5.924 13.204 13.205 13.204h41.971c7.281 0 13.205-5.923 13.205-13.204s-5.924-13.205-13.205-13.205H24.014Z" />
                    <path d="M22.019 54.591c-1.265 0-2.329-.423-3.192-1.269-.863-.846-1.295-1.921-1.295-3.224 0-1.303.433-2.377 1.301-3.224.867-.846 1.931-1.269 3.192-1.269 1.261 0 2.323.423 3.186 1.269.863.846 1.295 1.918 1.295 3.217 0 .771-.162 1.475-.484 2.112-.323.637-.769 1.156-1.338 1.558l1.948 2.263h-2.187l-1.295-1.571c-.384.092-.761.138-1.131.138Zm0-7.365c-.796 0-1.443.262-1.942.786-.499.523-.748 1.218-.748 2.086 0 .867.249 1.563.748 2.086.498.523 1.146.785 1.942.785.796 0 1.441-.262 1.935-.785.494-.523.741-1.221.741-2.093 0-.871-.247-1.566-.741-2.086-.494-.519-1.139-.779-1.935-.779Z" />
                    <path d="M28.429 51.135V45.73h1.772v5.405c0 .603.153 1.06.459 1.37.306.31.743.465 1.313.465.57 0 1.01-.154 1.32-.465.31-.309.465-.766.465-1.37V45.73h1.76v5.405c0 1.106-.348 1.958-1.043 2.558-.696.598-1.542.898-2.539.898s-1.831-.297-2.501-.892c-.67-.595-1.006-1.45-1.006-2.564Z" />
                    <path d="m43.624 54.503-.565-1.646H39.64l-.565 1.646h-1.873l3.105-8.798h2.099l3.092 8.798h-1.874Zm-3.519-3.004h2.501l-1.257-3.657-1.244 3.657Z" />
                    <path d="M47.231 45.73h1.772v7.428h2.815v1.344h-4.587V45.73Z" />
                    <path d="M53.515 54.503V45.73h1.772v8.773h-1.772Z" />
                    <path d="M57.16 47.088V45.73h6.497v1.358h-2.375v7.415h-1.759v-7.415H57.16Z" />
                    <path d="M69.501 54.503h-1.772v-3.017l-2.966-5.756h1.986l1.872 4.136 1.861-4.136h1.986l-2.967 5.756v3.017Z" />
                    <path d="M29.941 34.102h3.557c.896 0 1.602.218 2.118.654.515.436.773.989.773 1.659 0 .98-.57 1.638-1.709 1.973.578.084 1.041.333 1.389.748.348.415.521.895.521 1.439 0 .687-.26 1.242-.779 1.666-.519.423-1.223.635-2.111.635h-3.758v-8.774Zm1.772 1.357v2.275h1.596c.394 0 .706-.098.937-.295.23-.197.346-.475.346-.836 0-.36-.116-.641-.346-.842-.231-.201-.543-.302-.937-.302h-1.596Zm0 6.058h1.785c.393 0 .71-.107.948-.32.238-.214.358-.509.358-.886 0-.377-.122-.675-.364-.893-.243-.218-.562-.327-.955-.327h-1.772v2.426Z" />
                    <path d="M43.678 34.077v1.358h-3.293v2.3h2.916v1.358h-2.916v2.426h3.293v1.358h-5.065v-8.798h5.065Z" />
                    <path d="M48.831 35.396c-.351 0-.639.09-.861.27-.222.18-.333.43-.333.748 0 .318.082.568.245.748.163.18.379.318.647.414.268.097.561.183.88.258.318.076.637.168.956.277.318.109.611.243.88.402.267.159.483.391.647.698.163.306.245.677.245 1.112 0 .721-.287 1.341-.861 1.86-.574.519-1.337.779-2.287.779s-1.72-.224-2.306-.672c-.587-.448-.88-1.079-.88-1.892h1.885c.067.771.508 1.156 1.32 1.156.402 0 .72-.105.956-.314.234-.209.351-.488.351-.836 0-.348-.155-.622-.465-.823-.31-.201-.685-.352-1.125-.453-.44-.101-.883-.222-1.327-.364-.444-.143-.821-.392-1.131-.748-.31-.356-.465-.827-.465-1.414 0-.796.289-1.433.867-1.911.578-.477 1.321-.716 2.231-.716.909 0 1.64.207 2.193.622.554.415.855 1.046.905 1.892h-1.935c-.034-.335-.16-.601-.378-.798-.218-.197-.503-.296-.855-.296Z" />
                    <path d="M53.821 35.459v-1.358h6.497v1.358h-2.375v7.415h-1.759v-7.415h-2.363Z" />
                </svg>
                <div>
                    <h4 class="font-semibold uppercase font-neue">Diseños de Moda</h4>
                    <p class="mt-1 text-sm text-shop-dark/75 font-semibold">Diseños únicos y de alta calidad.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
