<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VendorProfile\ListVendorProfilesRequest;
use App\Http\Requests\VendorProfile\RejectVendorProfileRequest;
use App\Http\Resources\VendorProfileResource;
use App\Libraries\ApiResponse;
use App\Models\VendorProfile;
use App\Services\Admin\VendorProfileService;

class VendorProfileController extends Controller
{
    public function __construct(private VendorProfileService $vendorProfileService) {}

    public function index(ListVendorProfilesRequest $request) {
        $vendorProfiles = $this->vendorProfileService->list($request->validated());

        // 1. Service's list() applies the filters/search and calls
        //    paginate(), so $vendorProfiles is a Laravel LengthAwarePaginator holding only the
        //    current page's models plus pagination data (total, current_page, etc.).
        // 2. $vendorProfiles->through(...) is a built-in paginator method. It replaces each
        //    item on the current page with whatever the callback returns, without
        //    touching the metadata. That is why items(), collect() and setCollection() are not needed here.
        // 3. (new VendorProfileResource($vendorProfile))->resolve() runs the resource and gives
        //    back a plain PHP array, so the page's items become arrays instead of resource objects.
        // 4. $vendorProfiles->toArray() then returns Laravel's standard paginator array
        //    (current_page, data, links, total, ...) where data holds the shaped profiles.
        $vendorProfiles->through(function(VendorProfile $vendorProfile) {
            return (new VendorProfileResource($vendorProfile))->resolve();
        });

        return ApiResponse::success($vendorProfiles->toArray(), __('vendor_profile.profiles_retrieved'), 200);
    }

    public function show(VendorProfile $vendorProfile) {
        $vendorProfileData = $this->vendorProfileService->view($vendorProfile);
        return ApiResponse::success(
            new VendorProfileResource($vendorProfileData), 
            __('vendor_profile.profile_retrieved'), 
            200
        );
    }

    public function governmentId(VendorProfile $vendorProfile) {
        $document = $this->vendorProfileService->governmentIdSignedUrl($vendorProfile);
        return ApiResponse::success($document, __('vendor_profile.government_id_url_generated'), 200);
    }

    public function approve(VendorProfile $vendorProfile) {
        $vendorProfileData = $this->vendorProfileService->approve($vendorProfile);
        return ApiResponse::success(
            new VendorProfileResource($vendorProfileData), 
            __('vendor_profile.application_approved'), 
            200
        );
    }

    public function reject(RejectVendorProfileRequest $request, VendorProfile $vendorProfile) {
        $data = $request->validated();
        $vendorProfileData = $this->vendorProfileService->reject($vendorProfile, $data['review_reason']);
        return ApiResponse::success(
            new VendorProfileResource($vendorProfileData), 
            __('vendor_profile.application_rejected'), 
            200
        );
    }

    public function destroy(VendorProfile $vendorProfile) {
        $this->vendorProfileService->delete($vendorProfile);
        return ApiResponse::success(null, __('vendor_profile.profile_deleted_success'), 200);
    }

    // Restoring a soft-deleted profile
    public function restore(VendorProfile $vendorProfile) {
        $this->vendorProfileService->restore($vendorProfile);
        return ApiResponse::success(null, __('vendor_profile.profile_restored_success'), 200);
    }
}
