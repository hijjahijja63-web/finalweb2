<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of users with optional role filter and pagination control.
     *
     * Query Parameters:
     *   - role (string, optional): Filter users by role. e.g. role=pelanggan
     *   - paginate (string, optional): Set to 'false' to return all records without pagination.
     *                                  Defaults to paginated (true).
     *   - search (string, optional): Filter by name or email.
     *   - per_page (integer, optional, default: 15): Items per page (only applies when paginate != false).
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        // Filter by role if provided
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Optional search by name or email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $query->orderBy('name', 'asc');

        // Determine pagination mode
        $shouldPaginate = strtolower((string) $request->input('paginate', 'true')) !== 'false';

        if (!$shouldPaginate) {
            // Return all records without pagination
            $users = $query->get();

            return $this->sendResponse(
                UserResource::collection($users),
                'Daftar user berhasil diambil.'
            );
        }

        // Paginated response
        $perPage = (int) $request->input('per_page', 15);
        $users = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Daftar user berhasil diambil.',
            'data'    => UserResource::collection($users),
            'meta'    => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
            ],
        ]);
    }
}
