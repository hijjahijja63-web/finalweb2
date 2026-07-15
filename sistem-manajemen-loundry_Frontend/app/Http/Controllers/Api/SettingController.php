<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the settings.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        // Standard default fallbacks if database is not seeded
        $defaultKeys = [
            'laundry_name' => 'Sistem Laundry',
            'laundry_address' => 'Alamat Laundry',
            'laundry_phone' => '081234567890',
            'notification_template' => 'Halo {name}, status orderan {invoice} Anda adalah: {status}. Terima kasih.',
        ];

        foreach ($defaultKeys as $key => $defaultValue) {
            if (!array_key_exists($key, $settings)) {
                $settings[$key] = $defaultValue;
            }
        }

        return $this->sendResponse($settings, 'Pengaturan laundry berhasil diambil.');
    }

    /**
     * Update the settings in bulk.
     *
     * @param SettingRequest $request
     * @return JsonResponse
     */
    public function update(SettingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
        });

        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return $this->sendResponse($settings, 'Pengaturan laundry berhasil diperbarui.');
    }
}
