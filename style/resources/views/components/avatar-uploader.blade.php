<div x-data="{
    previewUrl: @entangle('previewUrl'),
    fileName: @entangle('fileName'),
    isHovering: false,

    handleFileSelect(event) {
        const file = event.target.files[0];
        if (!file) return;

        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            showToast('Formato no permitido. Solo se aceptan JPG, JPEG, PNG y WEBP.', 'error');
            event.target.value = '';
            return;
        }

        const maxSize = 2 * 1024 * 1024;
        if (file.size > maxSize) {
            showToast('El archivo supera el tamaño máximo permitido de 2 MB.', 'error');
            event.target.value = '';
            return;
        }

        this.fileName = file.name;

        const reader = new FileReader();
        reader.onload = (e) => {
            this.previewUrl = e.target.result;
        };
        reader.readAsDataURL(file);

        @this.upload('{{ $attributes->get('wire:model') ?? 'profilePhoto' }}');
    },

    async removePhoto() {
        if (typeof showConfirm === 'function') {
            const ok = await showConfirm({
                title: '¿Eliminar tu foto de perfil?',
                message: 'La foto actual se quitará de tu cuenta.',
                acceptLabel: 'Eliminar',
                cancelLabel: 'Cancelar',
            });
            if (!ok) return;
        }
        @this.removePhoto();
        if (typeof hideConfirm === 'function') hideConfirm();
    }
}" class="relative">
    
    <div class="flex items-center gap-4">
        <div class="relative w-16 h-16 rounded-full overflow-hidden bg-[#D7D0C4] flex items-center justify-center shrink-0 border border-[#E4DBCA]"
             @mouseenter="isHovering = true"
             @mouseleave="isHovering = false">
            
            @if($previewUrl || $user->profile_photo)
                <img src="{{ $previewUrl ?? asset('storage/' . $user->profile_photo) }}" 
                     alt="Avatar" 
                     class="w-full h-full object-cover"
                     id="avatar-preview-img">
            @else
                <svg class="w-8 h-8 text-[#8E8E8E]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21a8 8 0 1 0-16 0"></path>
                    <circle cx="12" cy="8" r="4"></circle>
                </svg>
            @endif

            @if($isHovering && ($previewUrl || $user->profile_photo))
                <div class="absolute inset-0 bg-black/40 flex items-center justify-center">
                    <button type="button" @click="removePhoto()" class="text-white hover:text-red-300 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            @endif
        </div>

        <div>
            <label for="profile-photo-input-{{ $userId }}" class="text-[11px] bg-[#F8F4EC] text-[#C8A24C] border border-[#E8E2D3] rounded-lg px-3 py-1.5 font-semibold hover:bg-[#F3EBD8] inline-block cursor-pointer transition">
                {{ $user->profile_photo ? 'Cambiar foto' : 'Subir foto' }}
            </label>
            <input type="file" 
                   id="profile-photo-input-{{ $userId }}" 
                   name="profile_photo" 
                   accept="image/jpeg,image/jpg,image/png,image/webp" 
                   class="hidden"
                   @change="handleFileSelect($event)">
            <div class="mt-1.5 text-[10px] text-gray-500 space-y-0.5">
                <p>PNG, JPG, WEBP · Máximo 2 MB</p>
            </div>
        </div>
    </div>

    @if($fileName)
        <div class="mt-2 text-[10px] text-gray-500">
            Archivo seleccionado: <span class="font-medium text-gray-700">{{ $fileName }}</span>
        </div>
    @endif
</div>
