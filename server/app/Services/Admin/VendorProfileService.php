<?php

namespace App\Services\Admin;

use App\Jobs\Mail\SendVendorApplicationApprovedMailJob;
use App\Jobs\Mail\SendVendorApplicationRejectedMailJob;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\Media\MediaService;
use App\UserRoleEnum;
use App\VendorProfileApprovalStatusEnum;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class VendorProfileService {
    public function __construct(private MediaService $mediaService) {}

    private function dispatchReviewDecisionEmail(VendorProfile $vendorProfile, ?string $reviewReason = null): void {
        $vendor = $vendorProfile->vendor;

        if($vendor === null) {
            Log::warning('VENDOR APPLICATION DECISION EMAIL SKIPPED: VENDOR USER NOT FOUND.', [
                'vendor_profile_id' => $vendorProfile->id
            ]);
            return;
        }

        try {
            if($vendorProfile->approval_status === VendorProfileApprovalStatusEnum::APPROVED) {
                SendVendorApplicationApprovedMailJob::dispatch(
                    $vendor->email,
                    $vendor->name,
                    $vendorProfile->business_name
                );
                return;
            }

            if($vendorProfile->approval_status === VendorProfileApprovalStatusEnum::REJECTED) {
                SendVendorApplicationRejectedMailJob::dispatch(
                    $vendor->email,
                    $vendor->name,
                    $vendorProfile->business_name,
                    $reviewReason ?? (string) $vendorProfile->review_reason
                );
            }
        }
        catch(Throwable $e) {
            // The decision is already committed, so mail failures must not fail the request.
            Log::error('FAILED TO DISPATCH VENDOR APPLICATION DECISION EMAIL.', [
                'vendor_profile_id' => $vendorProfile->id,
                'approval_status' => $vendorProfile->approval_status->value,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function formatProfile(VendorProfile $vendorProfile): array {
        // has_government_id_document tells the admin a document exists, but never exposes the URL.
        return [
            'id' => $vendorProfile->id,
            'business_name' => $vendorProfile->business_name,
            'approval_status' => $vendorProfile->approval_status->value,
            'review_reason' => $vendorProfile->review_reason,
            'reviewed_at' => $vendorProfile->reviewed_at,
            'has_government_id_document' => $vendorProfile->governmentIdDocument !== null,
            'vendor' => $vendorProfile->vendor === null ? null : [
                'id' => $vendorProfile->vendor->id,
                'name' => $vendorProfile->vendor->name,
                'email' => $vendorProfile->vendor->email,
                'phone' => $vendorProfile->vendor->phone,
                'role' => $vendorProfile->vendor->role,
            ],
            'created_at' => $vendorProfile->created_at,
            'updated_at' => $vendorProfile->updated_at,
        ];
    }

    // Paginated admin list with optional status and search filters.
    public function list(array $filters): array {
        $query = VendorProfile::with(['vendor', 'governmentIdDocument']);

        if(!empty($filters['status'])) {
            $query->where('approval_status', $filters['status']);
        }

        if(!empty($filters['search'])) {
            $search = $filters['search'];

            // User fetch query runs as a SQL subquery, so no matching IDs are loaded into PHP.
            // SELECT id FROM users WHERE (name LIKE ? OR email LIKE ?) AND deleted_at IS NULL
            // Grouped ORs keep the soft-delete filter on both name and email.
            $matchingVendors = User::select('id')
                ->where(function($query) use ($search) { // SQL subquery by name or email search
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });

            // Final SQL condition: (business_name LIKE ? OR fk_vendor_id IN (<subquery>))
            // The outer closure groups both ORs so the status filter above still applies.
            $query->where(function($query) use ($search, $matchingVendors) {
                $query->where('business_name', 'like', '%'.$search.'%')
                    ->orWhereIn('fk_vendor_id', $matchingVendors);
            });
        }

        // Laravel paginates the query, then we only format the models on this page.
        $paginator = $query->latest()->paginate(config('pagination.max_paginated_data_count'));

        $formattedVendorProfiles = [];
        foreach($paginator->items() as $vendorProfile) {
            array_push($formattedVendorProfiles, $this->formatProfile($vendorProfile));
        }

        // Put formatted arrays into the paginator and let Laravel build its standard response array.
        $paginator->setCollection(collect($formattedVendorProfiles));

        return $paginator->toArray();
    }

    // Single profile for the review screen. The private document URL is not included.
    public function view(VendorProfile $vendorProfile): array {
        $vendorProfile->load(['vendor', 'governmentIdDocument']);
        return $this->formatProfile($vendorProfile);
    }

    // Temporary signed URL for the government ID PDF for admin-only.
    public function governmentIdSignedUrl(VendorProfile $vendorProfile): array {
        $document = $vendorProfile->governmentIdDocument;

        if($document === null) {
            throw new NotFoundHttpException(__('vendor_profile.document_missing'));
        }

        return [
            'url' => $this->mediaService->signedPrivateDownloadUrl($document, 'pdf'),
            'expires_in' => config('vendor_profile.government_id_url_ttl_seconds'),
        ];
    }

    // Approve a pending application and promote the applicant to vendor.
    public function approve(VendorProfile $vendorProfile): array {
        DB::beginTransaction();

        try {
            // Lock in the same order as customer apply (user row first, then profile row) to avoid deadlocks.
            $vendor = User::withTrashed()->where('id', $vendorProfile->fk_vendor_id)->lockForUpdate()->first();
            $lockedVendorProfile = VendorProfile::where('id', $vendorProfile->id)->lockForUpdate()->first();

            if($vendor === null || $lockedVendorProfile === null) {
                throw new NotFoundHttpException(__('general.not_found'));
            }

            // Another admin may have reviewed it a moment ago, so re-check for concurrent requests.
            // Only a pending application can be approved or rejected.
            if(!VendorProfile::ensureVendorProfileApplicationIsPending($lockedVendorProfile->id)) {
                throw new ConflictHttpException(__('vendor_profile.already_reviewed'));
            }

            $lockedVendorProfile->approval_status = VendorProfileApprovalStatusEnum::APPROVED;
            $lockedVendorProfile->review_reason = null;
            $lockedVendorProfile->reviewed_by = Auth::id();
            $lockedVendorProfile->reviewed_at = now();
            $lockedVendorProfile->save();

            $vendor->role = UserRoleEnum::VENDOR; // promoted to vendor
            $vendor->save();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // Mail only after the commit so a rollback never sends an approval email.
        $lockedVendorProfile->load('vendor');
        $this->dispatchReviewDecisionEmail($lockedVendorProfile);

        return $this->formatProfile($lockedVendorProfile);
    }

    // Reject a pending application with a reason. The user stays a customer.
    public function reject(VendorProfile $vendorProfile, string $reviewReason): array {
        DB::beginTransaction();

        try {
            $vendor = User::withTrashed()->where('id', $vendorProfile->fk_vendor_id)->lockForUpdate()->first();
            $lockedVendorProfile = VendorProfile::where('id', $vendorProfile->id)->lockForUpdate()->first();

            if($vendor === null || $lockedVendorProfile === null) {
                throw new NotFoundHttpException(__('general.not_found'));
            }

            // Another admin may have reviewed it a moment ago, so re-check for concurrent requests.
            // Only a pending application can be approved or rejected.
            if(!VendorProfile::ensureVendorProfileApplicationIsPending($lockedVendorProfile->id)) {
                throw new ConflictHttpException(__('vendor_profile.already_reviewed'));
            }

            $lockedVendorProfile->approval_status = VendorProfileApprovalStatusEnum::REJECTED;
            $lockedVendorProfile->review_reason = $reviewReason;
            $lockedVendorProfile->reviewed_by = Auth::id();
            $lockedVendorProfile->reviewed_at = now();
            $lockedVendorProfile->save();

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // Mail only after the commit so a rollback never sends a rejection email.
        $lockedVendorProfile->load('vendor');
        $this->dispatchReviewDecisionEmail($lockedVendorProfile, $reviewReason);

        return $this->formatProfile($lockedVendorProfile);
    }

    // Super-admin only: soft delete a profile and demote an approved vendor.
    public function delete(VendorProfile $vendorProfile): void {
        DB::beginTransaction();

        try {
            $vendor = User::withTrashed()->where('id', $vendorProfile->fk_vendor_id)->lockForUpdate()->first();
            $lockedVendorProfile = VendorProfile::where('id', $vendorProfile->id)->lockForUpdate()->first();

            if($vendor === null || $lockedVendorProfile === null) {
                throw new NotFoundHttpException(__('general.not_found'));
            }

            // Remember the status before deleting, only an approved vendor must lose the role.
            $wasApproved = $lockedVendorProfile->approval_status === VendorProfileApprovalStatusEnum::APPROVED;

            $lockedVendorProfile->delete();

            if($wasApproved && $vendor !== null && $vendor->role === UserRoleEnum::VENDOR) {
                $vendor->role = UserRoleEnum::CUSTOMER; // demoted to customer
                $vendor->save();
            }

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    // Restore a soft-deleted profile and re-promote an approved vendor (super-admin only).
    public function restore(VendorProfile $vendorProfile): void {
        DB::beginTransaction();

        try {
            $vendor = User::withTrashed()->where('id', $vendorProfile->fk_vendor_id)->lockForUpdate()->first();
            $lockedVendorProfile = VendorProfile::withTrashed()->where('id', $vendorProfile->id)->lockForUpdate()->first();

            if($vendor === null || $lockedVendorProfile === null) {
                throw new NotFoundHttpException(__('general.not_found'));
            }

            if(!$lockedVendorProfile->trashed()) {
                throw new ConflictHttpException(__('vendor_profile.profile_not_deleted'));
            }

            $lockedVendorProfile->restore();

            // Restoring an approved profile must give the vendor role back.
            if($lockedVendorProfile->approval_status === VendorProfileApprovalStatusEnum::APPROVED) {
                $vendor->role = UserRoleEnum::VENDOR;
                $vendor->save();
            }

            DB::commit();
        }
        catch(Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
