<?php
namespace App\Modules\Users\Services;
use Illuminate\Support\Facades\Http;


class SMSService
{

    public static function send(string $phone, string $message)
    {
        try {
            $response = Http::withHeaders([
                'x-api-key' => config('services.sms.api_key'),
                'Content-Type' => 'application/json'
            ])->post(config('services.sms.base_url') . config('services.sms.device_id') . '/send-sms', [
                        'recipients' => [$phone],
                        'message' => $message
                    ]);
            if (!$response->successful()) {
                logger()->error('SMSService: Failed to send SMS. Response: ' . $response->body());
            }
        } catch (\Exception) {
            logger()->error('SMSService: Exception occurred while sending SMS.');
        }
    }
}
