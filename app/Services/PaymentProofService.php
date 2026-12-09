<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofService
{
    // disk خاص (storage/app/private)، مو public
    private const DISK = 'local';
    private const DIR = 'payment-proofs';

    public function info(): array
    {
        $account = config('payment.account');
        $locale = app()->getLocale();

        return [
            'provider' => $account['provider'],
            'account_number' => $account['number'],
            'account_holder' => $account['holder'],
            'instructions' => $account['instructions'][$locale] ?? $account['instructions']['en'],
        ];
    }

    public function upload(User $user, Order $order, UploadedFile $file): Order
    {
        if ($order->user_id !== $user->id) {
            abort(404);
        }

        $newPath = null;
        $oldPath = null;

        try {
            $locked = DB::transaction(function () use ($order, $file, &$newPath, &$oldPath) {
                // قفل الطلب وإعادة قراءة حالته الحقيقية داخل الـ transaction
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($locked->payment_method !== 'transfer' || $locked->payment_status !== 'unpaid') {
                    throw ValidationException::withMessages([
                        'proof' => ['Payment proof can only be uploaded for unpaid transfer orders.'],
                    ]);
                }

                // اسم عشوائي من السيرفر، ما منثق باسم الملف من Flutter
                $newPath = Storage::disk(self::DISK)->putFileAs(self::DIR, $file, Str::random(40) . '.pdf');
                if ($newPath === false) {
                    throw new \RuntimeException('Could not store the payment proof.');
                }

                $existing = PaymentProof::where('order_id', $locked->id)->first();
                if ($existing) {
                    $oldPath = $existing->path;
                    $existing->update(['path' => $newPath, 'size' => $file->getSize()]);
                } else {
                    PaymentProof::create([
                        'order_id' => $locked->id,
                        'path' => $newPath,
                        'size' => $file->getSize(),
                    ]);
                }

                return $locked;
            });
        } catch (\Throwable $e) {
            if ($newPath) {
                Storage::disk(self::DISK)->delete($newPath);
            }
            throw $e;
        }

        // الملف القديم بينمسح بعد نجاح الـ commit
        if ($oldPath) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        return $locked->load(['borrower', 'items.book', 'paymentProof']);
    }

    public function download(User $user, Order $order): StreamedResponse
    {
        if ($user->role === 'borrower' && $order->user_id !== $user->id) {
            abort(404);
        }

        $proof = $order->paymentProof;
        if (! $proof || ! Storage::disk(self::DISK)->exists($proof->path)) {
            abort(404);
        }

        return Storage::disk(self::DISK)->download($proof->path, "order-{$order->id}-payment-proof.pdf", [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}