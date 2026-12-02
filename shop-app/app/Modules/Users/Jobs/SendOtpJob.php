<?php

namespace App\Modules\Users\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Modules\Users\Services\SMSService;
class SendOtpJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(private string $phone, private string $message)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        SMSService::send($this->phone, $this->message);
    }
}
