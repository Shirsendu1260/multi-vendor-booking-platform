<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\ListPublicServicesRequest;
use App\Http\Resources\ServiceResource;
use App\Libraries\ApiResponse;
use App\Models\Service;
use App\Services\Customer\ServiceService;

class ServiceController extends Controller
{
    public function __construct(private ServiceService $serviceService) {}

    public function index(ListPublicServicesRequest $request) {
        $services = $this->serviceService->listPublic($request->validated());

        // $services is a Laravel LengthAwarePaginator. It contains two things:
        // 1. The current page’s models, 2. Pagination metadata (current_page, total, per_page, links, etc.)
        // through() transforms each item in the current page without changing the pagination metadata:
        // new ServiceResource($service) wraps one service model.
        // ->resolve() runs the resource’s toArray() and gives back a plain PHP array.
        // through() replaces the paginator’s model items with those arrays.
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
