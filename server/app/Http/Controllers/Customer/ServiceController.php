<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Libraries\ApiResponse;
use App\Models\Service;
use App\Services\Customer\ServiceService;

class ServiceController extends Controller
{
    public function __construct(private ServiceService $serviceService) {}

    public function index() {
        $services = $this->serviceService->listPublic();

        $services->through(function(Service $service) {
            return (new ServiceResource($service))->resolve();
        });

        return ApiResponse::success($services->toArray(), __('service.services_retrieved'), 200);
    }

    public function show(Service $service) {
        $serviceData = $this->serviceService->viewPublic($service);

        return ApiResponse::success(
            new ServiceResource($serviceData),
            __('service.service_retrieved'),
            200
        );
    }
}
