<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\UploadPaymentProofRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\PaymentProofService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentProofService $payments)
    {
    }

    public function info(): JsonResponse
    {
        return $this->success($this->payments->info(), 'OK');
    }

    public function uploadProof(UploadPaymentProofRequest $request, Order $order): JsonResponse
    {
        $order = $this->payments->upload($request->user(), $order, $request->file('proof'));

        return $this->success((new OrderResource($order))->resolve(), 'Payment proof uploaded');
    }

    public function showProof(Request $request, Order $order): StreamedResponse
    {
        return $this->payments->download($request->user(), $order);
    }
}