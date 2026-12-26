<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Slot\StoreSlotRequest;
use App\Http\Requests\Slot\UpdateSlotRequest;
use App\Http\Resources\SlotResource;
use App\Libraries\ApiResponse;
use App\Models\Service;
use App\Models\Slot;
use App\Services\Vendor\SlotService;

class SlotController extends Controller
{
    public function __construct(private SlotService $slotService) {}

    public function index(Service $service) {
        $slots = $this->slotService->listForService($service);

        $slots->through(function(Slot $slot) {
            return (new SlotResource($slot))->resolve();
        });

        return ApiResponse::success($slots->toArray(), __('slot.slots_retrieved'), 200);
    }

    public function store(StoreSlotRequest $request, Service $service) {
        $data = $request->validated();
        $slot = $this->slotService->create($service, $data);

        return ApiResponse::success(
            new SlotResource($slot),
            __('slot.slot_created'),
            201
        );
    }

    public function update(UpdateSlotRequest $request, Slot $slot) {
        $data = $request->validated();
        $slotData = $this->slotService->update($slot, $data);

        return ApiResponse::success(
            new SlotResource($slotData),
            __('slot.slot_updated'),
            200
        );
    }

    public function destroy(Slot $slot) {
        $this->slotService->delete($slot);
        return ApiResponse::success(null, __('slot.slot_deleted'), 200);
    }

    public function restore(Slot $slot) {
        $this->slotService->restore($slot);
        return ApiResponse::success(null, __('slot.slot_restored'), 200);
    }
}
