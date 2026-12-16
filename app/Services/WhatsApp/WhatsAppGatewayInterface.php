<?php

namespace App\Services\WhatsApp;

use App\Models\Device;

interface WhatsAppGatewayInterface
{
    /**
     * Start or resume a WhatsApp session and retrieve connection state / QR payload if needed.
     *
     * @return array{
     *     ok: bool,
     *     status: string,
     *     qr_image: ?string,
     *     phone_number: ?string,
     *     message: ?string
     * }
     */
    public function startSession(Device $device): array;

    /**
     * Query current live session state from the WhatsApp gateway.
     *
     * @return array{
     *     ok: bool,
     *     status: string,
     *     qr_image: ?string,
     *     phone_number: ?string,
     *     message: ?string
     * }
     */
    public function getSessionStatus(Device $device): array;

    /**
     * Disconnect / logout an active WhatsApp session.
     *
     * @return array{ok: bool, message: ?string}
     */
    public function disconnectSession(Device $device): array;

    /**
     * Purge any lingering session state and initialize a fresh QR session.
     *
     * @return array{
     *     ok: bool,
     *     status: string,
     *     qr_image: ?string,
     *     phone_number: ?string,
     *     message: ?string
     * }
     */
    public function resetSession(Device $device): array;

    /**
     * Check whether a normalized phone number is registered on WhatsApp.
     *
     * @return array{ok: bool, exists: ?bool, chat_id: ?string, message: ?string}
     */
    public function checkNumberExists(Device $device, string $phone): array;

    /**
     * Send a plain text WhatsApp message.
     *
     * @return array{ok: bool, message_id: ?string, error: ?string}
     */
    public function sendText(Device $device, string $phone, string $text): array;

    /**
     * Send an image or document/media attachment via WhatsApp.
     *
     * @return array{ok: bool, message_id: ?string, error: ?string}
     */
    public function sendMedia(
        Device $device,
        string $phone,
        string $absolutePath,
        string $fileName,
        string $mimeType,
        ?string $caption = null
    ): array;
}
