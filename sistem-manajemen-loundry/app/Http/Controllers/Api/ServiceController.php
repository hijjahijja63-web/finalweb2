<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the services (with search & pagination).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = Service::query();

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Return all if pagination is disabled
        if ($request->get('paginate') === 'false') {
            $services = $query->orderBy('name', 'asc')->get();
            return $this->sendResponse(ServiceResource::collection($services), 'Daftar layanan berhasil diambil.');
        }

        // Paginate by default
        $perPage = $request->get('per_page', 10);
        $services = $query->orderBy('name', 'asc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar layanan berhasil diambil.',
            'data' => ServiceResource::collection($services),
            'meta' => [
                'current_page' => $services->currentPage(),
                'last_page' => $services->lastPage(),
                'per_page' => $services->perPage(),
                'total' => $services->total(),
            ]
        ]);
    }

    /**
     * Store a newly created service.
     *
     * @param ServiceRequest $request
     * @return JsonResponse
     */
    public function store(ServiceRequest $request): JsonResponse
    {
        $service = Service::create($request->validated());

        return $this->sendResponse(new ServiceResource($service), 'Layanan berhasil ditambahkan.', 201);
    }

    /**
     * Display the specified service.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $service = Service::findOrFail($id);

        return $this->sendResponse(new ServiceResource($service), 'Detail layanan berhasil diambil.');
    }

    /**
     * Update the specified service in storage.
     *
     * @param ServiceRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(ServiceRequest $request, int $id): JsonResponse
    {
        $service = Service::findOrFail($id);
        $service->update($request->validated());

        return $this->sendResponse(new ServiceResource($service), 'Layanan berhasil diperbarui.');
    }

    /**
     * Remove the specified service from storage.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $service = Service::findOrFail($id);
        $service->delete();

        return $this->sendResponse(null, 'Layanan berhasil dihapus.');
    }
}
