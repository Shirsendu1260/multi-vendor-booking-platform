<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\VendorProfile\ApplyVendorProfileRequest;
use App\Http\Resources\VendorProfileResource;
use App\Libraries\ApiResponse;
use App\Services\Customer\VendorProfileService;

class VendorProfileController extends Controller
{
    public function __construct(private VendorProfileService $vendorProfileService) {}

    public function apply(ApplyVendorProfileRequest $request) {
        $data = $request->validated();
        $document = $request->file('government_id_document');

        $vendorProfile = $this->vendorProfileService->apply($data, $document);

        return ApiResponse::success(
            new VendorProfileResource($vendorProfile), 
            __('vendor_profile.application_submitted'), 
            201
        );
    }

    public function viewOwn() {
        $vendorProfile = $this->vendorProfileService->viewOwn();
        return ApiResponse::success(
            new VendorProfileResource($vendorProfile), 
            __('vendor_profile.profile_retrieved'), 
            200
        );
    }
}
