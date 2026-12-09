<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthService
{
    public function __construct(private readonly EmailVerificationService $verifications)
    {
    }

    public function register(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            // حساب معلّق (إيميل بلا تأكيد) بنفس الرقم أو الإيميل بنحذفه ونعمل واحد جديد
            User::whereNotNull('email')
                ->whereNull('email_verified_at')
                ->where(fn ($q) => $q->where('phone', $data['phone'])->orWhere('email', $data['email']))
                ->delete();

            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'password' => $data['password'],
                'locale' => app()->getLocale(),
            ]);

            // الدور دائماً borrower (الخطة)، وما بنعتمد على أي قيمة من الطلب
            $user->forceFill(['role' => 'borrower'])->save();

            return $user;
        });

        // الحساب غير مؤكَّد: ما في توكن قبل تأكيد الإيميل
        $this->verifications->issue($user);

        return $user;
    }

    public function verifyEmail(string $phone, string $code): array
    {
        $user = $this->verifications->verify($phone, $code);

        return ['token' => $user->createToken('mobile')->plainTextToken, 'user' => $user];
    }

    public function resendCode(string $phone): void
    {
        $this->verifications->resend($phone);
    }

    public function login(string $phone, string $password): array
    {
        $user = User::where('phone', $phone)->first();

        if (! $user || ! Auth::validate(['phone' => $phone, 'password' => $password])) {
            throw ValidationException::withMessages([
                'phone' => ['Phone number or password is incorrect.'],
            ]);
        }

        // الحسابات القديمة بدون إيميل بتضل تدخل، والحساب اللي إله إيميل لازم يكون مؤكَّد
        if ($user->email !== null && $user->email_verified_at === null) {
            throw ValidationException::withMessages([
                'verification' => ['Email is not verified. Enter the code sent to your email.'],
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