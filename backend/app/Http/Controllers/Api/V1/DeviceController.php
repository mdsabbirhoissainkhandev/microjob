<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\StoreDeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Models\Device;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    use ApiResponse;

    /**
     * List current user's registered devices.
     */
    public function index(Request $request): JsonResponse
    {
        $devices = $request->user()->devices()->latest()->get();

        return $this->success(
            DeviceResource::collection($devices),
            'Devices retrieved successfully.'
        );
    }

    /**
     * Add a testing device to current user profile.
     */
    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $device = $request->user()->devices()->create($request->validated());

        return $this->success(
            new DeviceResource($device),
            'Device added successfully.',
            201
        );
    }

    /**
     * Remove a registered device.
     */
    public function destroy(Request $request, Device $device): JsonResponse
    {
        if ($device->user_id !== $request->user()->id) {
            return $this->error('Unauthorized to delete this device.', 403);
        }

        $device->delete();

        return $this->success(null, 'Device removed successfully.');
    }
}
