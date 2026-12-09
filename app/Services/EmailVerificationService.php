<?php

namespace App\Services;

use App\Mail\VerificationCodeMail;
use App\Models\EmailVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class EmailVerificationService
{
    public const CODE_TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;

    // بنخزّن hash للكود فقط، والكود نفسه بيروح بالإيميل
    public function issue(User $user): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailVerification::updateOrCreate(
            ['user_id' => $user->id],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]
        );

        Mail::to($user->email)->send(
            new VerificationCodeMail($code, $user->locale ?: 'en', self::CODE_TTL_MINUTES)
        );
    }

    public function verify(string $phone, string $code): User
    {
        $user = DB::transaction(function () use ($phone, $code) {
            $user = $this->pendingUser($phone);
            $verification = $user
                ? EmailVerification::where('user_id', $user->id)->lockForUpdate()->first()
                : null;

            if (! $verification || $verification->expires_at->isPast() || $verification->attempts >= self::MAX_ATTEMPTS) {
                return null;
            }

            if (! Hash::check($code, $verification->code_hash)) {
                $verification->increment('attempts');

                return null;
            }

            $user->forceFill(['email_verified_at' => now()])->save();
            $verification->delete();

            return $user;
        });

        // نفس الرسالة لكل الحالات حتى ما نكشف إذا الرقم مسجّل
        if (! $user) {
            throw ValidationException::withMessages([
                'code' => ['The code is invalid or expired.'],
            ]);
        }

        return $user;
    }

    public function resend(string $phone): void
    {
        $user = $this->pendingUser($phone);
        if (! $user) {
            return;
        }

        $verification = EmailVerification::where('user_id', $user->id)->first();
        if ($verification && $verification->last_sent_at->gt(now()->subSeconds(self::RESEND_SECONDS))) {
            abort(429, 'Too many requests');
        }

        $this->issue($user);
    }

    private function pendingUser(string $phone): ?User
    {
        return User::where('phone', $phone)
            ->whereNotNull('email')
            ->whereNull('email_verified_at')
            ->first();
    }
}