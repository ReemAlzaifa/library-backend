<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\IndexOrderRequest;
use App\Http\Requests\Web\UpdateOrderPaymentRequest;
use App\Http\Requests\Web\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentProofService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebOrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentProofService $proofs,
    ) {
    }

    public function index(IndexOrderRequest $request): View
    {
        $filters = $request->validated();

        return view('dashboard.orders.index', [
            'orders' => $this->orders->list($request->user(), $filters)->withQueryString(),
            'status' => $filters['status'] ?? null,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $order = $this->orders->find($request->user(), $order)->load('paymentProof');

        return view('dashboard.orders.show', ['order' => $order]);
    }

    public function status(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $to = $request->validated('status');

        try {
            $this->orders->updateStatus($request->user(), $order, $to);
        } catch (ValidationException) {
            // رسالة الـ Service إنكليزية، فمنستبدلها برسالة مترجمة
            $stockFailed = $to === 'sent' && $order->fresh()->status === 'preparing';

            throw ValidationException::withMessages([
                'status' => __($stockFailed ? 'web.order_stock_short' : 'web.order_transition_invalid'),
            ]);
        }

        return redirect()->route('dashboard.orders.show', $order)
            ->with('success', trans('dashboard.status_updated'));
    }

    public function payment(UpdateOrderPaymentRequest $request, Order $order): RedirectResponse
    {
        $this->orders->updatePayment($order, $request->validated('payment_status'));

        return redirect()->route('dashboard.orders.show', $order)
            ->with('success', trans('dashboard.payment_updated'));
    }

    public function proof(Request $request, Order $order): StreamedResponse
    {
        return $this->proofs->download($request->user(), $order);
    }
}
