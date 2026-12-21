<?php

namespace App\Services\Customer;

use App\Jobs\Mail\SendVendorApplicationSubmittedMailJob;
use App\MediaTypeEnum;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\Media\MediaService;
use App\UserRoleEnum;
use App\VendorProfileApprovalStatusEnum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class VendorProfileService {
    public function __construct(private MediaService $mediaService) {}

    // Here $profile is an existing profile
    private function ensureApplicationCanBeSubmitted(?VendorProfile $profile): void {
        if($profile === null) {
            return;
        }

        // A deleted profile must be restored by an admin, never recreated by the customer.
        // Applying means the profile row became active, for deleted ones that can be only restored by an admin.
        // So check if the existing profile is deleted or not.
        if($profile->trashed()) {
            throw new ConflictHttpException(__('vendor_profile.profile_deleted'));
        }

        // Pending and approved profiles cannot submit again; rejected profiles can re-apply.
        if($profile->approval_status === VendorProfileApprovalStatusEnum::PENDING) {
            throw new ConflictHttpException(__('vendor_profile.already_applied'));
        }
        if($profile->approval_status === VendorProfileApprovalStatusEnum::APPROVED) {
            throw new ConflictHttpException(__('vendor_profile.already_approved'));
        }
    }

    private function formatProfile(VendorProfile $profile): array {
        // Expose whether the document exists, but never expose the private Cloudinary URL.
        return [
            'id' => $profile->id,
            'business_name' => $profile->business_name,
            'has_government_id_document' => $profile->governmentIdDocument !== null, // Using 'governmentIdDocument' relation
            'approval_status' => $profile->approval_status->value,
            'review_reason' => $profile->review_reason,
            'reviewed_at' => $profile->reviewed_at,
            'created_at' => $profile->created_at,
            'updated_at' => $profile->updated_at
        ];
    }

    private function dispatchAdminNotificationEmails(User $user, VendorProfile $profile): void {
        // One job per admin, so one failed delivery does not block the remaining admins for sending emails
        $admins = User::whereIn('role', [
            UserRoleEnum::SUPER_ADMIN->value,
            UserRoleEnum::STAFF_ADMIN->value
        ])->whereNotNull('email_verified_at')->get();

        foreach($admins as $admin) {
            try {
                SendVendorApplicationSubmittedMailJob::dispatch(
                    $admin->email,
                    $admin->name,
                    $user->name,
                    $user->email,
                    $profile->business_name,
                    $profile->id
                );
            }
            catch(Throwable $e) {
                // The application is already saved in DB, so mail failures must not fail the request.
                Log::error('FAILED TO DISPATCH VENDOR APPLICATION ADMIN EMAIL.', [
                    'admin_id' => $admin->id,
                    'vendor_profile_id' => $profile->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    public function apply(array $data, UploadedFile $document): array {
        $user = User::findOrFail(Auth::id());

        // To become a vendor, user's email should be verified first, unless we stop here
        if(!User::ensureEmailIsVerified($user->id)) {
            throw new AccessDeniedHttpException(__('vendor_profile.email_not_verified'));
        }

        $currentGovernmentIdDocument = null;
        $vendorGovernmentIdDocument = null;
        DB::beginTransaction();
        try {
            // Lock the user row so two simultaneous requests from the same account run one after the other.
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            // Include trashed row so a deleted profile cannot be recreated by applying again.
            // For new apply, it will become null
            $vendorProfile = VendorProfile::withTrashed()
                ->where('fk_vendor_id', $user->id)
                ->lockForUpdate()
                ->first();

            // If it exists, fetch the current govt. ID PDF's record for the vendor profile
            if($vendorProfile !== null) {
                $currentGovernmentIdDocument = $vendorProfile->governmentIdDocument;
            }

            // Another request may have submitted a second earlier (then atleast, $vendorProfile will not be null),
            // so re-check to confirm if we can proceed or not
            $this->ensureApplicationCanBeSubmitted($vendorProfile);

            // Rejected profiles update the same row with status 'pending'.
            if($vendorProfile !== null) {
                $vendorProfile->business_name = $data['business_name'];
                $vendorProfile->reviewed_by = null;
                $vendorProfile->reviewed_at = null;
                $vendorProfile->approval_status = VendorProfileApprovalStatusEnum::PENDING;
                $vendorProfile->review_reason = null;
                $vendorProfile->save();
            }
            // First-time applicants create new row.
            else {
                $vendorProfile = new VendorProfile();
                $vendorProfile->fk_vendor_id = $user->id;
                $vendorProfile->business_name = $data['business_name'];
                $vendorProfile->reviewed_by = null;
                $vendorProfile->reviewed_at = null;
                $vendorProfile->approval_status = VendorProfileApprovalStatusEnum::PENDING;
                $vendorProfile->review_reason = null;
                $vendorProfile->save();
            }

            // Upload the Govt. ID PDF document.
            $vendorGovernmentIdDocument = $this->mediaService->uploadPrivateDocument(
                $document,
                $vendorProfile,
                MediaTypeEnum::GovernmentIdDocument->value,
                config('vendor_profile.government_id_pdfs_path')
            );

            DB::commit();
        }
        catch(Throwable $e) {
            // Roll back first, then remove the newly uploaded file so nothing points at a rolled-back row.
            DB::rollBack();

            if($vendorGovernmentIdDocument !== null) {
                try {
                    $this->mediaService->delete($vendorGovernmentIdDocument);
                }
                catch(Throwable $cleanupError) {
                    // The original exception must still reach the handler, so we dont throw in this block.
                    Log::error('FAILED TO CLEAN UP NEWLY UPLOADED VENDOR GOVERNMENT ID.', [
                        'media_id' => $vendorGovernmentIdDocument->id,
                        'error' => $cleanupError->getMessage()
                    ]);
                }
            }

            throw $e;
        }

        // Delete the old PDF only after successful commit.
        // Thus if rollback happens, the old row and file is kept.
        if($currentGovernmentIdDocument !== null) {
            try {
                $oldDocDeleted = $this->mediaService->delete($currentGovernmentIdDocument);
                if(!$oldDocDeleted) {
                    Log::warning('FAILED TO DELETE REPLACED VENDOR GOVERNMENT ID DOCUMENT.', [
                        'media_id' => $currentGovernmentIdDocument->id
                    ]);
                }
            }
            catch(Throwable $cleanupError) {
                // The application is already committed, so a cleanup failure must not fail the request.
                Log::error('FAILED TO DELETE REPLACED VENDOR GOVERNMENT ID.', [
                    'media_id' => $currentGovernmentIdDocument->id,
                    'error' => $cleanupError->getMessage()
                ]);
            }
        }

        // Refresh the relation to fetch the newly uploaded document
        // It may have cached the old document loaded before the upload.
        $vendorProfile->load('governmentIdDocument');

        // Dispatch the admin emails only after the commit.
        $this->dispatchAdminNotificationEmails($user, $vendorProfile);

        return $this->formatProfile($vendorProfile);
    }

    public function viewOwn(): array {
        // Customers only read their own profile; the private document URL is never returned.
        $profile = VendorProfile::getVendorProfile(Auth::id());

        if($profile === null) {
            throw new NotFoundHttpException(__('vendor_profile.no_application'));
        }

        return $this->formatProfile($profile);
    }
}
