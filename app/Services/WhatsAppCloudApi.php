<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppCloudApi
{
    public function sendText(string $to, string $body): string
    {
        $accessToken = config('services.meta.access_token');
        $phoneNumberId = config('services.meta.whatsapp_phone_number_id');
        $apiVersion = config('services.meta.graph_api_version');

        if (! is_string($accessToken) || $accessToken === ''
            || ! is_string($phoneNumberId) || $phoneNumberId === '') {
            throw new RuntimeException('Configure META_ACCESS_TOKEN and META_WHATSAPP_PHONE_NUMBER_ID before sending messages.');
        }

        if (! is_string($apiVersion) || ! preg_match('/^v\d+\.\d+$/', $apiVersion)) {
            throw new RuntimeException('The configured Meta Graph API version is invalid.');
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(20)
            ->post('https://graph.facebook.com/'.$apiVersion.'/'.rawurlencode($phoneNumberId).'/messages', [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => $body,
                ],
            ]);

        if (! $response->successful()) {
            $error = $response->json('error.message');
            $code = $response->json('error.code');
            if ((int) $code === 133010) {
                throw new RuntimeException('Meta error #133010: This phone number is not registered on the WhatsApp Business Platform. Complete Cloud API phone-number registration before sending.');
            }

            $codeLabel = is_numeric($code) && (! is_string($error) || ! str_contains($error, '(#'.(int) $code.')'))
                ? ' (#'.(int) $code.')'
                : '';
            $prefix = is_string($error) && $error !== ''
                ? 'Meta API error'.$codeLabel.': '
                : 'WhatsApp send failed: ';

            throw new RuntimeException(is_string($error) && $error !== ''
                ? $prefix.mb_substr($error, 0, 500)
                : 'WhatsApp send failed with HTTP '.$response->status().'.');
        }

        $messageId = $response->json('messages.0.id');
        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('Meta accepted the request but did not return a WhatsApp message ID.');
        }

        return $messageId;
    }
}
