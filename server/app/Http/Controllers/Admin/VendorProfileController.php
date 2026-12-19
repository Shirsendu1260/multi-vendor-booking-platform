<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VendorProfile;
use App\Services\Admin\VendorProfileService;
use Illuminate\Http\Request;

class VendorProfileController extends Controller
{
    public function __construct(private VendorProfileService $vendorProfileService) {}

    public function index(Request $request) {

    }

    public function show(VendorProfile $vendorProfile) {
        
    }

    public function approve(VendorProfile $vendorProfile) {
        
    }

    public function reject(VendorProfile $vendorProfile) {
        
    }

    public function destroy(VendorProfile $vendorProfile) {
        
    }

    // Restoring a soft-deleted profile
    public function restore(VendorProfile $vendorProfile) {
        
    }
}
