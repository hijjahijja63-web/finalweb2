<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class OrderController extends Controller
{
    use ApiResponse;

    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Display a listing of orders (with filters & pagination).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::query()->with(['customer', 'cashier', 'payments']);

        // Pelanggan isolation: only see their own orders
        if ($user->role === 'pelanggan') {
            $query->where('customer_id', $user->id);
        } elseif ($request->has('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from !== '') {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to !== '') {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search by invoice code or customer name
        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_code', 'like', '%' . $search . '%')
                  ->orWhereHas('customer', function ($custQ) use ($search) {
                      $custQ->where('name', 'like', '%' . $search . '%');
                  });
            });
        }

        $perPage = $request->get('per_page', 15);
        $orders = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar transaksi berhasil diambil.',
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ]
        ]);
    }

    /**
     * Store a newly created order.
     *
     * @param OrderRequest $request
     * @return JsonResponse
     */
    public function store(OrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder($request->validated(), $request->user());

        return $this->sendResponse(new OrderResource($order->load('items')), 'Order berhasil dibuat.', 201);
    }

    /**
     * Display the specified order.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $order = Order::with(['customer', 'cashier', 'items.service', 'payments'])->findOrFail($id);
        $user = $request->user();

        // Pelanggan isolation
        if ($user->role === 'pelanggan' && $order->customer_id !== $user->id) {
            throw new AccessDeniedHttpException('Anda tidak memiliki hak akses untuk melihat transaksi ini.');
        }

        return $this->sendResponse(new OrderResource($order), 'Detail transaksi berhasil diambil.');
    }

    /**
     * Update the status of the specified order.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:diterima,diproses,selesai,diambil,dibatalkan'],
        ], [
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status tidak valid.',
        ]);

        $order = Order::findOrFail($id);
        $updatedOrder = $this->orderService->updateStatus($order, $request->status);

        return $this->sendResponse(new OrderResource($updatedOrder->load('items')), 'Status order berhasil diperbarui.');
    }

    /**
     * Generate QR Code for the specified order.
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function qrCode(Request $request, int $id)
    {
        $order = Order::findOrFail($id);
        $user = $request->user();

        // Pelanggan isolation
        if ($user->role === 'pelanggan' && $order->customer_id !== $user->id) {
            throw new AccessDeniedHttpException('Anda tidak memiliki hak akses untuk melihat QR Code order ini.');
        }

        $qrCode = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(200)
            ->format('svg')
            ->generate($order->invoice_code);

        return response($qrCode)->header('Content-Type', 'image/svg+xml');
    }
}
