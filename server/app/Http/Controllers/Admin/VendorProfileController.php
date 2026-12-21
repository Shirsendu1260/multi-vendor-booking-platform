<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\VendorProfile\ListVendorProfilesRequest;
use App\Http\Requests\VendorProfile\RejectVendorProfileRequest;
use App\Libraries\ApiResponse;
use App\Models\VendorProfile;
use App\Services\Admin\VendorProfileService;

class VendorProfileController extends Controller
{
    public function __construct(private VendorProfileService $vendorProfileService) {}

    public function index(ListVendorProfilesRequest $request) {
        $profiles = $this->vendorProfileService->list($request->validated());
        return ApiResponse::success($profiles, __('vendor_profile.profiles_retrieved'), 200);
    }

    public function show(VendorProfile $vendorProfile) {
        $profile = $this->vendorProfileService->view($vendorProfile);
        return ApiResponse::success($profile, __('vendor_profile.profile_retrieved'), 200);
    }

    public function governmentId(VendorProfile $vendorProfile) {
        $document = $this->vendorProfileService->governmentIdSignedUrl($vendorProfile);
        return ApiResponse::success($document, __('vendor_profile.government_id_url_generated'), 200);
    }

    public function approve(VendorProfile $vendorProfile) {
        $profile = $this->vendorProfileService->approve($vendorProfile);
        return ApiResponse::success($profile, __('vendor_profile.application_approved'), 200);
    }

    public function reject(RejectVendorProfileRequest $request, VendorProfile $vendorProfile) {
        $data = $request->validated();
        $profile = $this->vendorProfileService->reject($vendorProfile, $data['review_reason']);
        return ApiResponse::success($profile, __('vendor_profile.application_rejected'), 200);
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
