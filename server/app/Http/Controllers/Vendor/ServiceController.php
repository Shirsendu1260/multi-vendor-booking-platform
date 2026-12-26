<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\ListVendorServicesRequest;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\ToggleServiceActiveRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Libraries\ApiResponse;
use App\Models\Service;
use App\Services\Vendor\ServiceService;

class ServiceController extends Controller
{
    public function __construct(private ServiceService $serviceService) {}

    public function index(ListVendorServicesRequest $request) {
        $services = $this->serviceService->listOwn($request->validated());

        $services->through(function(Service $service) {
            return (new ServiceResource($service))->resolve();
        });

        return ApiResponse::success($services->toArray(), __('service.services_retrieved'), 200);
    }

    public function store(StoreServiceRequest $request) {
        $data = $request->validated();
        $service = $this->serviceService->create($data);

        return ApiResponse::success(
            new ServiceResource($service),
            __('service.service_created'),
            201
        );
    }

    public function show(ListVendorServicesRequest $request, Service $service) {
        $data = $request->validated();
        $withTrashed = (bool) ($data['with_trashed'] ?? false);
        $serviceData = $this->serviceService->viewOwn($service, $withTrashed);

        return ApiResponse::success(
            new ServiceResource($serviceData),
            __('service.service_retrieved'),
            200
        );
    }

    public function update(UpdateServiceRequest $request, Service $service) {
        $data = $request->validated();
        $serviceData = $this->serviceService->update($service, $data);

        return ApiResponse::success(
            new ServiceResource($serviceData),
            __('service.service_updated'),
            200
        );
    }

    public function destroy(Service $service) {
        $this->serviceService->delete($service);
        return ApiResponse::success(null, __('service.service_deleted'), 200);
    }

    public function toggleActive(ToggleServiceActiveRequest $request, Service $service) {
        $data = $request->validated();
        $serviceData = $this->serviceService->toggleActive($service, (bool) $data['is_active']);

        return ApiResponse::success(
            new ServiceResource($serviceData),
            __('service.service_active_updated'),
            200
        );
    }

    public function restore(Service $service) {
        $this->serviceService->restore($service);
        return ApiResponse::success(null, __('service.service_restored'), 200);
    }
}
