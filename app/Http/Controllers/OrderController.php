<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\IndexOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderPaymentRequest;
use App\Http\Requests\Order\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(IndexOrderRequest $request): JsonResponse
    {
        $paginator = $this->orders->list($request->user(), $request->validated());

        return $this->success([
            'items' => OrderResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 'OK');
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->user(), $request->validated());

        return $this->success((new OrderResource($order))->resolve(), 'Order created', 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $order = $this->orders->find($request->user(), $order);

        return $this->success((new OrderResource($order))->resolve(), 'OK');
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->updateStatus($request->user(), $order, $request->validated()['status']);

        return $this->success((new OrderResource($order))->resolve(), 'Status updated');
    }

    public function updatePayment(UpdateOrderPaymentRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->updatePayment($order, $request->validated()['payment_status']);

        return $this->success((new OrderResource($order))->resolve(), 'Payment updated');
    }
}