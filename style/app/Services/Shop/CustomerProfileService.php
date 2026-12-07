<?php

namespace App\Services\Shop;

use App\Models\Address;
use App\Models\Customer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CustomerProfileService
{
    /**
     * Actualiza los datos personales permitidos del cliente.
     * Nunca toca id, rol, origen, status ni timestamps.
     */
    public function updateProfile(Customer $customer, array $validated): Customer
    {
        $customer->fill([
            'first_name' => trim($validated['first_name']),
            'last_name' => trim($validated['last_name']),
            'dni' => isset($validated['dni']) && $validated['dni'] !== '' ? trim($validated['dni']) : $customer->dni,
            'phone' => isset($validated['phone']) && $validated['phone'] !== '' ? trim($validated['phone']) : $customer->phone,
        ]);

        if (isset($validated['email']) && strtolower(trim($validated['email'])) !== strtolower($customer->email)) {
            $customer->email = strtolower(trim($validated['email']));
            $customer->email_verified_at = null;
        }

        $customer->save();

        return $customer->fresh();
    }

    /**
     * Guarda el avatar del cliente en public/images/customers-avatars
     * (carpeta exclusiva de la tienda, independiente del admin) y
     * lo registra en customers.profile_photo como ruta relativa a public/.
     */
    public function storeAvatar(Customer $customer, UploadedFile $file): string
    {
        $this->deleteAvatar($customer);

        $dir = public_path('images/customers-avatars');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $extension = strtolower($file->extension() ?: 'jpg');
        $filename = time().'_'.uniqid().'.'.$extension;
        $file->move($dir, $filename);

        $path = 'images/customers-avatars/'.$filename;

        $customer->update(['profile_photo' => $path]);

        return $path;
    }

    public function deleteAvatar(Customer $customer): void
    {
        if ($customer->profile_photo) {
            // Fotos antiguas en el disco storage (compatibilidad).
            if (Storage::disk('public')->exists($customer->profile_photo)) {
                Storage::disk('public')->delete($customer->profile_photo);
            } elseif (is_file(public_path($customer->profile_photo))) {
                unlink(public_path($customer->profile_photo));
            }

            $customer->update(['profile_photo' => null]);
        }
    }

    public function avatarUrl(Customer $customer): ?string
    {
        return $customer->profile_photo ? asset($customer->profile_photo) : null;
    }

    /**
     * Reclamo de cuenta creada manualmente en admin (sin contraseña usable).
     * Solo si el email existe, está ACTIVE y no tiene login previo.
     */
    public function canClaim(string $email): bool
    {
        $customer = Customer::where('email', strtolower(trim($email)))->first();

        if (! $customer || $customer->status !== 'ACTIVE') {
            return false;
        }

        // Admin crea con Hash::make(Str::random(16)): imposible de adivinar,
        // pero distinguible porque nunca hizo login ni verificó email.
        return $customer->email_verified_at === null;
    }
}
