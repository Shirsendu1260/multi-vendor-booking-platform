<?php

namespace App\Jobs\Mail;

use App\Mail\VendorApplicationRejectedMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendVendorApplicationRejectedMailJob implements ShouldQueue
{
    use Queueable;

    public int $tries;
    public array $backoff;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $email,
        public string $vendorName,
        public string $businessName,
        public string $reviewReason
    ) {
        $this->tries = config('mail.job_tries');
        $this->backoff = config('mail.job_backoff');
    }

    /**
     * Execute the job.
     */
    public function handle(): void {
        $mail = new VendorApplicationRejectedMail(
            $this->vendorName,
            $this->businessName,
            $this->reviewReason
        );

        Mail::to($this->email)->send($mail);
    }

    /**
     * Runs only after all retries are exhausted.
     */
    public function failed(Throwable $e): void {
        Log::error(__('mail.vendor_application_rejected_mail_job_failed'), [
            'email' => $this->email,
            'error' => $e->getMessage()
        ]);
    }
}
