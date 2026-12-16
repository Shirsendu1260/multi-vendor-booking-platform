<?php

namespace App\Jobs\Mail;

use App\Mail\EmailVerifyOtpMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailVerifyOtpMailJob implements ShouldQueue
{
    use Queueable;

    public int $tries;
    public array $backoff;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $email,
        public string $otp, 
        public string $userName, 
        public int $expiryMinutes
    )
    {
        $this->tries = config('otp.mail_retry_times');
        $this->backoff = config('otp.seconds_between_retries');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $mail = new EmailVerifyOtpMail($this->otp, $this->userName, $this->expiryMinutes);
        Mail::to($this->email)->send($mail);
    }

    /**
     * Runs only after all retries are exhausted.
     */
    public function failed(Throwable $e): void {
        Log::error(__('mail.email_verify_otp_mail_job_failed'), [
            'email' => $this->email,
            'error' => $e->getMessage(),
        ]);
    }
}
