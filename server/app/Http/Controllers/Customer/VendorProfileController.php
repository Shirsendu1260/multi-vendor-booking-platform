<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\VendorProfileService;
use Illuminate\Http\Request;

class VendorProfileController extends Controller
{
    public function __construct(private VendorProfileService $vendorProfileService) {}

    public function apply(Request $request) {
        
    }

    public function viewOwn(Request $request) {
        
    }
}
