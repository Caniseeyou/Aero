<?php

namespace App\Services\WhatsApp;

use App\Models\Device;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class WahaGateway implements WhatsAppGatewayInterface
{
    public function startSession(Device $device): array
    {
        $session = $this->resolveSessionName($device);

        try {
            $response = $this->client()->post('/api/sessions', [
                'name' => $session,
                'start' => true,
            ]);

            // Session mungkin sudah ada di WAHA (422/409): coba start langsung
            if ($response->status() === 422 || $response->status() === 409) {
                $this->client()->post("/api/sessions/{$session}/start");
            } elseif (!$response->successful()) {
                return [
                    'ok' => false,
                    'status' => $device->status,
                    'qr_image' => null,
                    'phone_number' => $device->phone_number,
                    'message' => $this->extractError($response->json(), 'Gagal memulai sesi WhatsApp (HTTP ' . $response->status() . ').'),
                ];
            }

            return $this->getSessionStatus($device);
        } catch (ConnectionException $e) {
            return $this->unreachableResult($device);
        }
    }

    public function getSessionStatus(Device $device): array
    {
        $session = $this->resolveSessionName($device);

        try {
            $response = $this->client()->get("/api/sessions/{$session}");

            if ($response->status() === 404) {
                return [
                    'ok' => true,
                    'status' => 'disconnected',
                    'qr_image' => null,
                    'phone_number' => $device->phone_number,
                    'message' => 'Sesi belum dibuat atau sedang terputus.',
                ];
            }

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'status' => $device->status,
                    'qr_image' => null,
                    'phone_number' => $device->phone_number,
                    'message' => $this->extractError($response->json(), 'Gagal membaca status sesi WhatsApp (HTTP ' . $response->status() . ').'),
                ];
            }

            $data = $response->json() ?? [];
            $rawWahaStatus = strtoupper((string) ($data['status'] ?? 'STOPPED'));
            $mappedStatus = $this->mapSessionStatus($rawWahaStatus, $device->status);
            $phone = $this->extractPhoneFromMe($data['me'] ?? null) ?? $device->phone_number;
            $qrImage = $mappedStatus === 'scan_required' ? $this->fetchQrImage($session) : null;

            return [
                'ok' => true,
                'status' => $mappedStatus,
                'qr_image' => $qrImage,
                'phone_number' => $phone,
                'message' => null,
            ];
        } catch (ConnectionException $e) {
            return $this->unreachableResult($device);
        }
    }

    public function disconnectSession(Device $device): array
    {
        $session = $this->resolveSessionName($device);

        try {
            $logoutResponse = $this->client()->post("/api/sessions/{$session}/logout");
            $this->client()->post("/api/sessions/{$session}/stop");

            if (!$this->isCoreOnlyMode()) {
                $this->client()->delete("/api/sessions/{$session}");
            }

            if (!$logoutResponse->successful() && $logoutResponse->status() !== 404 && $logoutResponse->status() !== 422) {
                return [
                    'ok' => false,
                    'message' => $this->extractError($logoutResponse->json(), 'Gagal memutus sesi WhatsApp.'),
                ];
            }

            return ['ok' => true, 'message' => null];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'message' => 'Layanan gateway WhatsApp tidak terjangkau.',
            ];
        }
    }

    public function resetSession(Device $device): array
    {
        $session = $this->resolveSessionName($device);

        try {
            $this->client()->post("/api/sessions/{$session}/logout");
            $this->client()->post("/api/sessions/{$session}/stop");

            if (!$this->isCoreOnlyMode()) {
                $deleteResponse = $this->client()->delete("/api/sessions/{$session}");

                if (!$deleteResponse->successful() && $deleteResponse->status() !== 404 && $deleteResponse->status() !== 422) {
                    return [
                        'ok' => false,
                        'status' => $device->status,
                        'qr_image' => null,
                        'phone_number' => $device->phone_number,
                        'message' => $this->extractError($deleteResponse->json(), 'Gagal mereset sesi WhatsApp.'),
                    ];
                }
            }

            return $this->startSession($device);
        } catch (ConnectionException $e) {
            return $this->unreachableResult($device);
        }
    }

    public function checkNumberExists(Device $device, string $phone): array
    {
        $session = $this->resolveSessionName($device);
        $normalized = PhoneNumber::normalize($phone);

        try {
            $response = $this->client()->get('/api/contacts/check-exists', [
                'phone' => $normalized,
                'session' => $session,
            ]);

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'exists' => null,
                    'chat_id' => null,
                    'message' => $this->extractError($response->json(), 'Gagal memverifikasi nomor WhatsApp.'),
                ];
            }

            $data = $response->json() ?? [];

            return [
                'ok' => true,
                'exists' => (bool) ($data['numberExists'] ?? false),
                'chat_id' => $data['chatId'] ?? null,
                'message' => null,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'exists' => null,
                'chat_id' => null,
                'message' => 'Layanan gateway WhatsApp tidak terjangkau.',
            ];
        }
    }

    public function sendText(Device $device, string $phone, string $text): array
    {
        $session = $this->resolveSessionName($device);
        $chatId = PhoneNumber::normalize($phone) . '@c.us';

        try {
            $response = $this->client()->post('/api/sendText', [
                'session' => $session,
                'chatId' => $chatId,
                'text' => $text,
            ]);

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'message_id' => null,
                    'error' => $this->extractError($response->json(), 'Gateway WhatsApp menolak pengiriman pesan (HTTP ' . $response->status() . ').'),
                ];
            }

            $data = $response->json() ?? [];

            return [
                'ok' => true,
                'message_id' => (string) ($data['id']['_serialized'] ?? $data['id'] ?? ''),
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'message_id' => null,
                'error' => 'Layanan gateway WhatsApp tidak terjangkau.',
            ];
        }
    }

    public function sendMedia(
        Device $device,
        string $phone,
        string $absolutePath,
        string $fileName,
        string $mimeType,
        ?string $caption = null
    ): array {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            return [
                'ok' => false,
                'message_id' => null,
                'error' => "File lampiran tidak ditemukan: {$fileName}",
            ];
        }

        $session = $this->resolveSessionName($device);
        $chatId = PhoneNumber::normalize($phone) . '@c.us';
        $safeMime = $this->resolveMimeType($absolutePath, $fileName, $mimeType);
        $base64 = base64_encode((string) file_get_contents($absolutePath));

        $endpoint = match (true) {
            str_starts_with($safeMime, 'image/') => '/api/sendImage',
            str_starts_with($safeMime, 'video/') => '/api/sendVideo',
            default => '/api/sendFile',
        };

        $payload = [
            'session' => $session,
            'chatId' => $chatId,
            'file' => [
                'mimetype' => $safeMime,
                'filename' => $fileName,
                'data' => $base64,
            ],
        ];

        if ($caption !== null && $caption !== '') {
            $payload['caption'] = $caption;
        }

        try {
            $response = $this->client()->post($endpoint, $payload);

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'message_id' => null,
                    'error' => $this->extractError($response->json(), "Gagal mengirim lampiran {$fileName} via WhatsApp."),
                ];
            }

            $data = $response->json() ?? [];

            return [
                'ok' => true,
                'message_id' => (string) ($data['id']['_serialized'] ?? $data['id'] ?? ''),
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'message_id' => null,
                'error' => 'Layanan gateway WhatsApp tidak terjangkau.',
            ];
        }
    }

    private function fetchQrImage(string $session): ?string
    {
        try {
            $response = $this->client()
                ->accept('image/png')
                ->get("/api/{$session}/auth/qr", ['format' => 'image']);

            if (!$response->successful()) {
                return null;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            if (str_contains($contentType, 'image/')) {
                return 'data:' . strtok($contentType, ';') . ';base64,' . base64_encode($response->body());
            }

            $json = $response->json();
            if (is_array($json) && !empty($json['data'])) {
                $mime = $json['mimetype'] ?? 'image/png';
                return str_starts_with((string) $json['data'], 'data:')
                    ? (string) $json['data']
                    : "data:{$mime};base64,{$json['data']}";
            }

            return null;
        } catch (ConnectionException $e) {
            return null;
        }
    }

    private function isCoreOnlyMode(): bool
    {
        return (bool) config('services.whatsapp.waha.core_only', true);
    }

    private function resolveSessionName(Device $device): string
    {
        if ($this->isCoreOnlyMode()) {
            return (string) config('services.whatsapp.waha.default_session', 'default');
        }

        return $device->session_id;
    }

    private function resolveMimeType(string $absolutePath, string $fileName, string $mimeType): string
    {
        $normalized = strtolower(trim($mimeType));
        if ($normalized !== '' && $normalized !== 'application/octet-stream') {
            return $normalized;
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $fromExt = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'mp4', 'm4v' => 'video/mp4',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
            '3gp' => 'video/3gpp',
            'mkv' => 'video/x-matroska',
            'avi' => 'video/x-msvideo',
            'pdf' => 'application/pdf',
            default => null,
        };

        if ($fromExt !== null) {
            return $fromExt;
        }

        if (function_exists('mime_content_type')) {
            $detected = @mime_content_type($absolutePath);
            if (is_string($detected) && $detected !== '') {
                return strtolower($detected);
            }
        }

        return 'application/octet-stream';
    }

    private function mapSessionStatus(string $wahaStatus, string $currentDeviceStatus = 'disconnected'): string
    {
        return match (strtoupper($wahaStatus)) {
            'WORKING' => 'connected',
            'STARTING' => $currentDeviceStatus === 'connected' ? 'connected' : 'scan_required',
            'SCAN_QR_CODE' => 'scan_required',
            default => 'disconnected',
        };
    }

    private function extractPhoneFromMe(mixed $me): ?string
    {
        if (!is_array($me) || empty($me['id'])) {
            return null;
        }

        $raw = (string) $me['id'];
        $digits = PhoneNumber::normalize(strtok($raw, '@') ?: '');

        return strlen($digits) >= 8 ? $digits : null;
    }

    private function extractError(mixed $json, string $fallback): string
    {
        if (is_array($json)) {
            $msg = $json['message'] ?? $json['error'] ?? null;
            if (is_string($msg) && $msg !== '') {
                return $msg;
            }
            if (is_array($msg) && !empty($msg)) {
                return implode(', ', array_map('strval', $msg));
            }
        }

        return $fallback;
    }

    private function unreachableResult(Device $device): array
    {
        return [
            'ok' => false,
            'status' => $device->status,
            'qr_image' => null,
            'phone_number' => $device->phone_number,
            'message' => 'Layanan gateway WhatsApp tidak terjangkau.',
        ];
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.whatsapp.waha.base_url', 'http://127.0.0.1:3000'), '/');
    }

    private function client(): PendingRequest
    {
        $timeout = (int) config('services.whatsapp.waha.timeout', 15);
        $apiKey = (string) config('services.whatsapp.waha.api_key', '');

        $pending = Http::baseUrl($this->baseUrl())->timeout($timeout);

        if ($apiKey !== '') {
            $pending = $pending->withHeaders(['X-Api-Key' => $apiKey]);
        }

        return $pending;
    }
}
