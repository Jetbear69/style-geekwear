<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService
    ) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse|View
    {
        try {
            $user = $request->user();
            $validated = $request->validated();

            if (! empty($validated['username'])) {
                $user->username = $validated['username'];
                unset($validated['username']);
            }

            if (! empty($validated['current_password'])) {
                if (! Hash::check($validated['current_password'], $user->password)) {
                    return $this->profileErrorResponse(
                        ['current_password' => 'La contraseña actual no es correcta.']
                    );
                }

                if (! empty($validated['password'])) {
                    $user->password = Hash::make($validated['password']);
                    unset($validated['password']);
                }

                unset($validated['current_password']);
            }

            // Handle profile photo via service
            unset($validated['profile_photo']);

            if ($request->hasFile('profile_photo')) {
                $this->profileService->storePhoto($user, $request->file('profile_photo'));
            } elseif ($request->input('remove_photo') == '1' && $user->profile_photo) {
                $this->profileService->deletePhoto($user);
            }

            $user->fill($validated);
            $user->save();

            // For AJAX/SPA form submissions, return the view directly
            // (middleware will extract content without layout)
            if ($request->header('X-Spa-Navigation')) {
                return view('profile.edit', ['user' => $user]);
            }

            return Redirect::route('admin.profile.edit')->with('status', 'profile-updated');
        } catch (\Throwable $e) {
            \Log::error('Profile update failed', [
                'user_id' => $request->user()->id,
                'error' => $e->getMessage(),
            ]);

            return $this->profileErrorResponse(
                ['profile' => 'Ocurrió un error al guardar los cambios. Inténtalo nuevamente.']
            );
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        // Igual que el logout normal: conservar la sesión de la tienda.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return Redirect::route('login');
    }

    /**
     * Build an error response for both SPA and standard requests.
     */
    private function profileErrorResponse(array $errors): RedirectResponse|View
    {
        if (request()->header('X-Spa-Navigation')) {
            return view('profile.edit', ['user' => request()->user()])
                ->withErrors($errors);
        }

        return Redirect::route('admin.profile.edit')
            ->withErrors($errors)
            ->withInput();
    }
}
