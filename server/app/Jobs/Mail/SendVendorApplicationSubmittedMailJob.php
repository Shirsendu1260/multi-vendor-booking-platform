<?php

namespace App\Jobs\Mail;

use App\Mail\VendorApplicationSubmittedMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendVendorApplicationSubmittedMailJob implements ShouldQueue
{
    use Queueable;

    public int $tries;
    public array $backoff;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $email,
        public string $adminName,
        public string $applicantName,
        public string $applicantEmail,
        public string $businessName,
        public int $vendorProfileId
    ) {
        $this->tries = config('mail.job_tries');
        $this->backoff = config('mail.job_backoff');
    }

    /**
     * Execute the job.
     */
    public function handle(): void {
        $mail = new VendorApplicationSubmittedMail(
            $this->adminName,
            $this->applicantName,
            $this->applicantEmail,
            $this->businessName,
            $this->vendorProfileId
        );

        Mail::to($this->email)->send($mail);
    }

    /**
     * Runs only after all retries are exhausted.
     */
    public function failed(Throwable $e): void {
        Log::error(__('mail.vendor_application_submitted_mail_job_failed'), [
            'email' => $this->email,
            'vendor_profile_id' => $this->vendorProfileId,
            'error' => $e->getMessage()
        ]);
    }
}
