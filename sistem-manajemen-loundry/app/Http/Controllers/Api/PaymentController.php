<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PaymentController extends Controller
{
    use ApiResponse;

    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Record a new payment transaction.
     *
     * @param PaymentRequest $request
     * @return JsonResponse
     */
    public function store(PaymentRequest $request): JsonResponse
    {
        $payment = $this->paymentService->inputPayment($request->validated());

        return $this->sendResponse(new PaymentResource($payment->load('order')), 'Pembayaran berhasil disimpan.', 201);
    }

    /**
     * Display the payment history for a specific order.
     *
     * @param Request $request
     * @param int $orderId
     * @return JsonResponse
     */
    public function history(Request $request, int $orderId): JsonResponse
    {
        $order = Order::findOrFail($orderId);
        $user = $request->user();

        // Pelanggan isolation
        if ($user->role === 'pelanggan' && $order->customer_id !== $user->id) {
            throw new AccessDeniedHttpException('Anda tidak memiliki hak akses untuk melihat riwayat pembayaran ini.');
        }

        $payments = Payment::where('order_id', $orderId)
            ->with('order')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->sendResponse(PaymentResource::collection($payments), 'Riwayat pembayaran berhasil diambil.');
    }
}
