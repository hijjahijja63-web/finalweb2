<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockAdjustRequest;
use App\Http\Requests\StockItemRequest;
use App\Http\Resources\StockItemResource;
use App\Http\Resources\StockMovementResource;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the stock items (with search & pagination).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = StockItem::query();

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Return all if pagination is disabled
        if ($request->get('paginate') === 'false') {
            $items = $query->orderBy('name', 'asc')->get();
            return $this->sendResponse(StockItemResource::collection($items), 'Daftar stok bahan berhasil diambil.');
        }

        // Paginate by default
        $perPage = $request->get('per_page', 10);
        $items = $query->orderBy('name', 'asc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar stok bahan berhasil diambil.',
            'data' => StockItemResource::collection($items),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ]
        ]);
    }

    /**
     * Store a newly created stock item.
     *
     * @param StockItemRequest $request
     * @return JsonResponse
     */
    public function store(StockItemRequest $request): JsonResponse
    {
        $validated = $request->validated();
        
        // Default stock to 0 if not provided
        if (!isset($validated['stock'])) {
            $validated['stock'] = 0;
        }

        $stockItem = DB::transaction(function () use ($validated) {
            $item = StockItem::create($validated);
            
            // Create movement log for initial stock if greater than 0
            if ($item->stock > 0) {
                StockMovement::create([
                    'stock_item_id' => $item->id,
                    'type' => 'in',
                    'quantity' => $item->stock,
                    'description' => 'Stok awal barang',
                ]);
            }
            
            return $item;
        });

        return $this->sendResponse(new StockItemResource($stockItem), 'Stok bahan berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified stock item.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $stockItem = StockItem::findOrFail($id);

        return $this->sendResponse(new StockItemResource($stockItem), 'Detail stok bahan berhasil diambil.');
    }

    /**
     * Update the specified stock item in storage.
     *
     * @param StockItemRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(StockItemRequest $request, int $id): JsonResponse
    {
        $stockItem = StockItem::findOrFail($id);
        
        // Prevent direct updating of stock through here (use adjust instead)
        $validated = $request->validated();
        unset($validated['stock']);

        $stockItem->update($validated);

        return $this->sendResponse(new StockItemResource($stockItem), 'Stok bahan berhasil diperbarui.');
    }

    /**
     * Remove the specified stock item from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $stockItem = StockItem::findOrFail($id);
        $stockItem->delete();

        return $this->sendResponse(null, 'Stok bahan berhasil dihapus.');
    }

    /**
     * Adjust the stock (add or subtract quantity with movement logs).
     *
     * @param StockAdjustRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function adjust(StockAdjustRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();
        $stockItem = StockItem::findOrFail($id);

        try {
            DB::transaction(function () use ($validated, $stockItem) {
                $qty = (float) $validated['quantity'];
                
                if ($validated['type'] === 'out') {
                    if ($stockItem->stock < $qty) {
                        throw new \InvalidArgumentException('Stok tidak mencukupi untuk dikurangi.');
                    }
                    $stockItem->stock -= $qty;
                } else {
                    $stockItem->stock += $qty;
                }

                $stockItem->save();

                StockMovement::create([
                    'stock_item_id' => $stockItem->id,
                    'type' => $validated['type'],
                    'quantity' => $qty,
                    'description' => $validated['description'] ?? 'Penyesuaian stok manual',
                ]);
            });

            return $this->sendResponse(new StockItemResource($stockItem->refresh()), 'Penyesuaian stok berhasil disimpan.');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        }
    }

    /**
     * Display a listing of items with low stock.
     *
     * @return JsonResponse
     */
    public function low(): JsonResponse
    {
        $items = StockItem::whereRaw('stock <= min_stock')->orderBy('name', 'asc')->get();

        return $this->sendResponse(StockItemResource::collection($items), 'Daftar stok bahan menipis berhasil diambil.');
    }

    /**
     * Display the specified stock item's movement history.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function movements(Request $request, int $id): JsonResponse
    {
        $stockItem = StockItem::findOrFail($id);
        $perPage = $request->get('per_page', 10);
        
        $movements = $stockItem->movements()->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Histori pergerakan stok berhasil diambil.',
            'data' => StockMovementResource::collection($movements),
            'meta' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
            ]
        ]);
    }
}
