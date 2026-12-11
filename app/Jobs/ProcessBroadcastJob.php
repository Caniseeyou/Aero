<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\BroadcastLog;
use App\Services\WhatsApp\WhatsAppGatewayInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessBroadcastJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public readonly int $broadcastId,
        public readonly bool $sleepBetweenMessages = true
    ) {
    }

    public function handle(WhatsAppGatewayInterface $gateway): void
    {
        $broadcast = Broadcast::with([
            'device',
            'groups.contacts',
            'contacts',
            'group.contacts',
            'attachments',
        ])->find($this->broadcastId);

        if (!$broadcast) {
            return;
        }

        $device = $broadcast->device;
        if (!$device || $device->status !== 'connected') {
            $broadcast->update(['status' => 'failed']);
            return;
        }

        $recipients = collect();
        foreach ($broadcast->groups as $group) {
            $recipients = $recipients->merge($group->contacts);
        }
        $recipients = $recipients->merge($broadcast->contacts);
        if ($broadcast->groups->isEmpty() && $broadcast->contacts->isEmpty() && $broadcast->group) {
            $recipients = $recipients->merge($broadcast->group->contacts);
        }

        $recipients = $recipients
            ->filter(fn ($contact) => !empty($contact->phone_number))
            ->unique('id')
            ->values();

        $broadcast->update([
            'status' => 'sending',
            'total_recipients' => $recipients->count(),
            'sent_count' => 0,
            'failed_count' => 0,
        ]);

        if ($recipients->isEmpty()) {
            $broadcast->update(['status' => 'completed']);
            return;
        }

        $sentCount = 0;
        $failedCount = 0;
        $lastIndex = $recipients->count() - 1;

        foreach ($recipients as $index => $contact) {
            $personalizedText = $this->personalizeMessage($broadcast->message, $contact->name);
            $errorMessage = null;

            foreach ($broadcast->attachments as $attachment) {
                $absolutePath = Storage::disk('public')->path($attachment->file_path);
                $mediaResult = $gateway->sendMedia(
                    $device,
                    $contact->phone_number,
                    $absolutePath,
                    $attachment->file_name,
                    $attachment->mime_type ?? ''
                );

                if (!$mediaResult['ok']) {
                    $errorMessage = $mediaResult['error'] ?? "Gagal mengirim lampiran {$attachment->file_name}.";
                    break;
                }
            }

            if ($errorMessage === null) {
                $textResult = $gateway->sendText($device, $contact->phone_number, $personalizedText);
                if (!$textResult['ok']) {
                    $errorMessage = $textResult['error'] ?? 'Gagal mengirim pesan WhatsApp.';
                }
            }

            $isSent = $errorMessage === null;

            BroadcastLog::create([
                'broadcast_id' => $broadcast->id,
                'contact_id' => $contact->id,
                'phone_number' => $contact->phone_number,
                'status' => $isSent ? 'sent' : 'failed',
                'error_message' => $errorMessage,
                'sent_at' => now(),
            ]);

            if ($isSent) {
                $sentCount++;
            } else {
                $failedCount++;
            }

            $broadcast->update([
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
            ]);

            if ($this->sleepBetweenMessages && $index < $lastIndex && $broadcast->delay_seconds > 0) {
                sleep((int) $broadcast->delay_seconds);
            }
        }

        if ($sentCount > 0) {
            $device->update(['last_active_at' => now()]);
        }

        $broadcast->update([
            'status' => ($sentCount > 0 || $failedCount === 0) ? 'completed' : 'failed',
        ]);
    }

    private function personalizeMessage(string $template, ?string $rawName): string
    {
        $name = trim((string) $rawName);
        if ($name !== '') {
            return str_replace('{nama}', $name, $template);
        }

        $replaced = str_replace('{nama}', '', $template);
        $lines = preg_split("/\r\n|\n|\r/", $replaced) ?: [$replaced];

        $cleaned = array_map(function (string $line): string {
            $line = preg_replace('/[ \t]{2,}/', ' ', $line) ?? $line;
            $line = preg_replace('/[ \t]+([,.;:!?])/', '$1', $line) ?? $line;

            return trim($line, " \t");
        }, $lines);

        return implode("\n", $cleaned);
    }
}
