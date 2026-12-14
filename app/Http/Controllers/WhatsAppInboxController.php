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
    public function index(Request $request): View
    {
        $messages = $this->latestMessages();
        $conversations = $messages->groupBy('wa_id')->map(function (Collection $thread): array {
            /** @var WhatsAppInboundMessage $latest */
            $latest = $thread->first();
            $contact = $thread->first(fn (WhatsAppInboundMessage $message): bool => filled($message->contact_name));

            return [
                'wa_id' => $latest->wa_id,
                'contact_name' => $contact?->contact_name,
                'last_message' => $latest->message_body ?: '['.ucfirst($latest->message_type).' message]',
                'last_direction' => $latest->direction,
                'last_status' => $latest->status,
                'last_received_at' => $latest->received_at,
            ];
        });
        $conversationByWaId = $conversations->keyBy('wa_id');
        $composeMode = $request->boolean('compose');
        $requestedContact = $request->query('contact');
        $selectedWaId = '';
        if (! $composeMode) {
            $selectedWaId = is_string($requestedContact) && $conversationByWaId->has($requestedContact)
                ? $requestedContact
                : (string) ($conversations->first()['wa_id'] ?? '');
        }

        return view('reports.integrations.whatsapp-inbox', [
            'conversations' => $conversations,
            'messages' => $selectedWaId === ''
                ? collect()
                : $messages->where('wa_id', $selectedWaId)->sortBy('received_at')->values(),
            'selectedWaId' => $selectedWaId,
            'selectedConversation' => $conversationByWaId->get($selectedWaId),
            'composeMode' => $composeMode || $selectedWaId === '',
            'recipientValue' => $request->old('to', $selectedWaId ?: (is_string($requestedContact) ? $requestedContact : '')),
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

    public function send(Request $request, WhatsAppCloudApi $whatsApp): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'string', 'regex:/^\+?[0-9]{5,15}$/'],
            'body' => ['required', 'string', 'max:4096'],
        ]);
        $to = ltrim($validated['to'], '+');

        try {
            $messageId = $whatsApp->sendText($to, $validated['body']);
        } catch (ConnectionException) {
            return $this->sendFailure(
                $request,
                'Could not reach Meta Graph API. Check the server connection and try again.',
                502,
            );
        } catch (RuntimeException $exception) {
            return $this->sendFailure($request, $exception->getMessage(), 422);
        }

        $contactName = WhatsAppInboundMessage::query()
            ->where('wa_id', $to)
            ->whereNotNull('contact_name')
            ->latest('received_at')
            ->value('contact_name');

        $message = WhatsAppInboundMessage::query()->create([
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

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'WhatsApp message sent.',
                'sent' => [
                    'id' => $message->id,
                    'wa_id' => $message->wa_id,
                    'contact_name' => $message->contact_name,
                    'message_type' => $message->message_type,
                    'message_body' => $message->message_body,
                    'direction' => $message->direction,
                    'status' => $message->status,
                    'received_at' => $message->received_at->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()->route('reports.integrations.whatsapp.inbox', ['contact' => $to])
            ->with('success', 'WhatsApp message sent.');
    }

    private function sendFailure(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withInput()->withErrors(['body' => $message]);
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
