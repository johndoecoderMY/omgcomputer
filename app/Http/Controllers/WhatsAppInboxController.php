<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppInboundMessage;
use App\Services\WhatsAppCloudApi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class WhatsAppInboxController extends Controller
{
    public function index(): View
    {
        return view('reports.integrations.whatsapp-inbox', [
            'messages' => $this->latestMessages(),
        ]);
    }

    public function poll(): JsonResponse
    {
        return response()->json([
            'messages' => $this->latestMessages()->map(fn (WhatsAppInboundMessage $message): array => [
                'id' => $message->id,
                'wa_id' => $message->wa_id,
                'contact_name' => $message->contact_name,
                'message_type' => $message->message_type,
                'message_body' => $message->message_body,
                'direction' => $message->direction,
                'status' => $message->status,
                'received_at' => $message->received_at->toIso8601String(),
            ]),
            'checked_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function send(Request $request, WhatsAppCloudApi $whatsApp): RedirectResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'string', 'regex:/^\+?[0-9]{5,15}$/'],
            'body' => ['required', 'string', 'max:4096'],
        ]);
        $to = ltrim($validated['to'], '+');

        try {
            $messageId = $whatsApp->sendText($to, $validated['body']);
        } catch (ConnectionException) {
            return back()->withInput()->withErrors([
                'body' => 'Could not reach Meta Graph API. Check the server connection and try again.',
            ]);
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors([
                'body' => $exception->getMessage(),
            ]);
        }

        $contactName = WhatsAppInboundMessage::query()
            ->where('wa_id', $to)
            ->whereNotNull('contact_name')
            ->latest('received_at')
            ->value('contact_name');

        WhatsAppInboundMessage::query()->create([
            'meta_message_id' => $messageId,
            'phone_number_id' => (string) config('services.meta.whatsapp_phone_number_id'),
            'wa_id' => $to,
            'contact_name' => $contactName,
            'message_type' => 'text',
            'message_body' => $validated['body'],
            'received_at' => now(),
            'direction' => 'outbound',
            'status' => 'sent',
        ]);

        return redirect()->route('reports.integrations.whatsapp.inbox')
            ->with('success', 'WhatsApp message sent.');
    }

    /**
     * @return Collection<int, WhatsAppInboundMessage>
     */
    private function latestMessages(): Collection
    {
        return WhatsAppInboundMessage::query()
            ->latest('received_at')
            ->limit(100)
            ->get();
    }
}
