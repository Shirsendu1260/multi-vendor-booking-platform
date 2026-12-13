<?php

namespace App\Jobs\Mail;

use App\Mail\PasswordResetOtpMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

// ShouldQueue: The interface marking this class as queueable. Without this, dispatch() just runs it synchronously.
// SerializesModels: If any property is an Eloquent model (User $user), Laravel does not serialize the whole object, 
// just store its ID. When this job runs later, re-fetch the model fresh from the database using that ID.
class SendPasswordResetOtpMailJob implements ShouldQueue
{
    use Queueable;

    // Retry up to x times total if handle() throws
    public int $tries;

    // Wait Xs before retry 1, Ys before retry 2, Zs before retry 3, avoids hammering
    public array $backoff; // [X,Y,Z]

    /**
     * Create a new job instance.
     * Constructor properties ($email, $otp, $userName), these get serialized into Redis when we dispatch.
     */
    public function __construct(
        public string $email,
        public string $otp, 
        public string $userName, 
        public int $expiryMinutes
    ) {
        $this->tries = config('mail.mail_retry_times');
        $this->backoff = config('mail.seconds_between_retries');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $mail = new PasswordResetOtpMail($this->otp, $this->userName, $this->expiryMinutes);
        Mail::to($this->email)->send($mail);
    }

    /**
     * Runs only after all retries are exhausted.
     */
    public function failed(Throwable $e): void {
        Log::error(__('mail.pw_reset_otp_mail_job_failed'), [
            'email' => $this->email,
            'error' => $e->getMessage(),
        ]);
    }
}
