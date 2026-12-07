<div class="bg-teal-500">
<footer class="bg-black text-white rounded-t-3xl">
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="py-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
                <div class="md:col-span-3 flex flex-col items-start gap-4">
                    <img src="{{ asset('images/logo.png') }}" alt="Style Geek Wear" class="h-24 w-auto object-contain">
                    <div class="text-sm text-slate-300 space-y-1 md:max-w-xs">
                        <p class="text-justify">Somos una tienda online y tenemos los diseños más populares del momento con un estilo único y de buena calidad. ¡Realizamos envíos a todo el Perú!</p>
                    </div>
                    <div class="text-sm text-slate-300 space-y-1">
                        <p class="pb-4">www.stylegeekwear.com</p>
                    </div>
                </div>
                <div class="md:col-start-5 md:col-span-4">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                <div>
                    <h4 class="font-semibold mb-4">TIENDA</h4>
                    <ul class="space-y-2 text-sm text-slate-300">
                        <li><a href="{{ route('shop.products.index') }}" class="hover:text-white transition">Catálogo</a></li>
                        <li><a href="{{ route('shop.collections.index') }}" class="hover:text-white transition">Colecciones</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">AYUDA</h4>
                    <ul class="space-y-2 text-sm text-slate-300">
                        <li><a href="{{ route('shop.contact') }}" class="hover:text-white transition">Contacto</a></li>
                        <li><a href="{{ route('shop.shipping') }}" class="hover:text-white transition">Envíos</a></li>
                        <li><a href="{{ route('shop.refunds') }}" class="hover:text-white transition">Devoluciones</a></li>
                        <li><a href="{{ route('shop.faq') }}" class="hover:text-white transition">Preguntas Frecuentes</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">NOSOTROS</h4>
                    <ul class="space-y-2 text-sm text-slate-300">
                        <li><a href="{{ route('shop.about') }}" class="hover:text-white transition">Acerca de</a></li>
                        <li><a href="{{ route('shop.privacy') }}" class="hover:text-white transition">Política de privacidad</a></li>
                        <li><a href="{{ route('shop.terms') }}" class="hover:text-white transition">Términos y condiciones</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-semibold mb-4">COMUNIDAD</h4>
                    <p class="text-sm text-slate-300 mb-2">Siguenos en nuestras redes:</p>
                    <div class="flex items-center gap-4 text-white">
                        <a href="#" class="hover:text-shop-purple transition" aria-label="Facebook">
                            <svg viewBox="0 0 32 32" width="16" height="16" fill="currentColor"><path d="M 19.253906 2 C 15.311906 2 13 4.0821719 13 8.8261719 L 13 13 L 8 13 L 8 18 L 13 18 L 13 30 L 18 30 L 18 18 L 22 18 L 23 13 L 18 13 L 18 9.671875 C 18 7.884875 18.582766 7 20.259766 7 L 23 7 L 23 2.2050781 C 22.526 2.1410781 21.144906 2 19.253906 2 z"></path></svg>
                        </a>
                        <a href="#" class="hover:text-shop-purple transition" aria-label="Instagram">
                            <svg viewBox="0 0 48 48" width="18" height="18" fill="currentColor"><path d="M 16.5 5 C 10.16639 5 5 10.16639 5 16.5 L 5 31.5 C 5 37.832757 10.166209 43 16.5 43 L 31.5 43 C 37.832938 43 43 37.832938 43 31.5 L 43 16.5 C 43 10.166209 37.832757 5 31.5 5 L 16.5 5 z M 16.5 8 L 31.5 8 C 36.211243 8 40 11.787791 40 16.5 L 40 31.5 C 40 36.211062 36.211062 40 31.5 40 L 16.5 40 C 11.787791 40 8 36.211243 8 31.5 L 8 16.5 C 8 11.78761 11.78761 8 16.5 8 z M 34 12 C 32.895 12 32 12.895 32 14 C 32 15.105 32.895 16 34 16 C 35.105 16 36 15.105 36 14 C 36 12.895 35.105 12 34 12 z M 24 14 C 18.495178 14 14 18.495178 14 24 C 14 29.504822 18.495178 34 24 34 C 29.504822 34 34 29.504822 34 24 C 34 18.495178 29.504822 14 24 14 z M 24 17 C 27.883178 17 31 20.116822 31 24 C 31 27.883178 27.883178 31 24 31 C 20.116822 31 17 27.883178 17 24 C 17 20.116822 20.116822 17 24 17 z"></path></svg>
                        </a>
                        <a href="#" class="hover:text-shop-purple transition" aria-label="WhatsApp">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor"><path d="M 12.011719 2 C 6.5057187 2 2.0234844 6.478375 2.0214844 11.984375 C 2.0204844 13.744375 2.4814687 15.462563 3.3554688 16.976562 L 2 22 L 7.2324219 20.763672 C 8.6914219 21.559672 10.333859 21.977516 12.005859 21.978516 L 12.009766 21.978516 C 17.514766 21.978516 21.995047 17.499141 21.998047 11.994141 C 22.000047 9.3251406 20.962172 6.8157344 19.076172 4.9277344 C 17.190172 3.0407344 14.683719 2.001 12.011719 2 z M 12.009766 4 C 14.145766 4.001 16.153109 4.8337969 17.662109 6.3417969 C 19.171109 7.8517969 20.000047 9.8581875 19.998047 11.992188 C 19.996047 16.396187 16.413812 19.978516 12.007812 19.978516 C 10.674812 19.977516 9.3544062 19.642812 8.1914062 19.007812 L 7.5175781 18.640625 L 6.7734375 18.816406 L 4.8046875 19.28125 L 5.2851562 17.496094 L 5.5019531 16.695312 L 5.0878906 15.976562 C 4.3898906 14.768562 4.0204844 13.387375 4.0214844 11.984375 C 4.0234844 7.582375 7.6067656 4 12.009766 4 z M 8.4765625 7.375 C 8.3095625 7.375 8.0395469 7.4375 7.8105469 7.6875 C 7.5815469 7.9365 6.9355469 8.5395781 6.9355469 9.7675781 C 6.9355469 10.995578 7.8300781 12.182609 7.9550781 12.349609 C 8.0790781 12.515609 9.68175 15.115234 12.21875 16.115234 C 14.32675 16.946234 14.754891 16.782234 15.212891 16.740234 C 15.670891 16.699234 16.690438 16.137687 16.898438 15.554688 C 17.106437 14.971687 17.106922 14.470187 17.044922 14.367188 C 16.982922 14.263188 16.816406 14.201172 16.566406 14.076172 C 16.317406 13.951172 15.090328 13.348625 14.861328 13.265625 C 14.632328 13.182625 14.464828 13.140625 14.298828 13.390625 C 14.132828 13.640625 13.655766 14.201187 13.509766 14.367188 C 13.363766 14.534188 13.21875 14.556641 12.96875 14.431641 C 12.71875 14.305641 11.914938 14.041406 10.960938 13.191406 C 10.218937 12.530406 9.7182656 11.714844 9.5722656 11.464844 C 9.4272656 11.215844 9.5585938 11.079078 9.6835938 10.955078 C 9.7955938 10.843078 9.9316406 10.663578 10.056641 10.517578 C 10.180641 10.371578 10.223641 10.267562 10.306641 10.101562 C 10.389641 9.9355625 10.347156 9.7890625 10.285156 9.6640625 C 10.223156 9.5390625 9.737625 8.3065 9.515625 7.8125 C 9.328625 7.3975 9.131125 7.3878594 8.953125 7.3808594 C 8.808125 7.3748594 8.6425625 7.375 8.4765625 7.375 z"></path></svg>
                        </a>
                        <a href="#" class="hover:text-shop-purple transition" aria-label="TikTok">
                            <svg viewBox="0 0 2859 3333" width="14" height="14" fill="currentColor"><path d="M2081 0c55 473 319 755 778 785v532c-266 26-499-61-770-225v995c0 1264-1378 1659-1932 753-356-583-138-1606 1004-1647v561c-87 14-180 36-265 65-254 86-398 247-358 531 77 544 1075 705 992-358V1h551z"></path></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="border-t border-gray-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2">
            <p class="text-sm text-slate-300 text-center">&copy; {{ date('Y') }} Style Geek Wear. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>
</div>
