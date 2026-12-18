<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\VendorProfileService;
use Illuminate\Http\Request;

class VendorProfileController extends Controller
{
    public function __construct(private VendorProfileService $vendorProfileService) {

    }

    public function index(Request $request) {

    }

    public function show(Request $request) {
        
    }

    public function approve(Request $request) {
        
    }

    public function reject(Request $request) {
        
    }

    public function destroy(Request $request) {
        
    }

    public function restore(Request $request) {
        
    }
}
