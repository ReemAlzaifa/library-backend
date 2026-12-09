<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'locale' => app()->getLocale(),
        ]);

        // الدور دائماً borrower (الخطة)، وما بنعتمد على أي قيمة من الطلب
        $user->forceFill(['role' => 'borrower'])->save();

        return ['token' => $user->createToken('mobile')->plainTextToken, 'user' => $user];
    }

    public function login(string $phone, string $password): array
    {
        $user = User::where('phone', $phone)->first();

        if (! $user || ! Auth::validate(['phone' => $phone, 'password' => $password])) {
            throw ValidationException::withMessages([
                'phone' => ['Phone number or password is incorrect.'],
            ]);
        }

        return ['token' => $user->createToken('mobile')->plainTextToken, 'user' => $user];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh();
    }

    public function setDeviceToken(User $user, string $token): void
    {
        $user->update(['fcm_token' => $token]);
    }
}