<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Services\WhatsApp\WhatsAppGatewayInterface;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DeviceController extends Controller
{
    public function __construct(
        private readonly WhatsAppGatewayInterface $gateway
    ) {
    }

    public function index(Request $request)
    {
        $userId = Auth::id();
        $query = Device::where('user_id', $userId)->withCount('broadcasts')->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $phoneVariants = PhoneNumber::searchVariants($search);

            $query->where(function ($q) use ($search, $phoneVariants) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('session_id', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");

                foreach ($phoneVariants as $variant) {
                    $q->orWhere('phone_number', 'like', "%{$variant}%");
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $devices = $query->get();

        $totalDevices = Device::where('user_id', $userId)->count();
        $connectedCount = Device::where('user_id', $userId)->where('status', 'connected')->count();
        $pendingCount = Device::where('user_id', $userId)->whereIn('status', ['scan_required', 'disconnected'])->count();

        return view('devices.index', compact(
            'devices',
            'totalDevices',
            'connectedCount',
            'pendingCount'
        ));
    }

    public function store(Request $request)
    {
        $userId = Auth::id();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('devices', 'name')->where('user_id', $userId)],
            'phone_number' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama perangkat wajib diisi.',
            'name.max' => 'Nama perangkat maksimal 100 karakter.',
            'name.unique' => 'Nama perangkat sudah terdaftar.',
        ]);

        $phone = null;
        if (!empty($validated['phone_number'])) {
            $phoneCheck = $this->validateNormalizedPhone($validated['phone_number']);
            if ($phoneCheck['error'] !== null) {
                return back()
                    ->withErrors(['phone_number' => $phoneCheck['error']])
                    ->withInput();
            }
            $phone = $phoneCheck['phone'];
        }

        $sessionId = $this->generateSessionId($validated['name']);
        $coreOwner = $this->otherConnectedCoreDevice();

        if ($coreOwner !== null) {
            Device::create([
                'user_id' => $userId,
                'name' => $validated['name'],
                'phone_number' => $phone,
                'session_id' => $sessionId,
                'status' => 'disconnected',
                'qr_code' => $this->generateQrPayload($sessionId),
            ]);

            return redirect()->route('devices.index')->with(
                'info',
                "Perangkat {$validated['name']} disimpan (Terputus). Mode single-sesi hanya mendukung 1 perangkat aktif yang saat ini dipakai {$this->coreOwnerLabel($coreOwner)}."
            );
        }

        $device = Device::create([
            'user_id' => $userId,
            'name' => $validated['name'],
            'phone_number' => $phone,
            'session_id' => $sessionId,
            'status' => 'scan_required',
            'qr_code' => $this->generateQrPayload($sessionId),
        ]);

        $gatewayResult = $this->gateway->startSession($device);

        if ($gatewayResult['ok']) {
            $applied = $this->syncDeviceFromGatewayResult($device, $gatewayResult);

            if (!$applied) {
                return redirect()->route('devices.index')->with(
                    'info',
                    "Perangkat {$device->name} disimpan (Terputus) karena sesi WhatsApp sedang terhubung ke nomor perangkat lain."
                );
            }

            $msg = $gatewayResult['status'] === 'connected'
                ? "Perangkat {$device->name} ditambahkan dan sudah terhubung."
                : "Perangkat {$device->name} ditambahkan. Silakan scan QR Code untuk menghubungkan.";

            return redirect()->route('devices.index')->with('success', $msg);
        }

        return redirect()->route('devices.index')->with(
            'info',
            "Perangkat {$device->name} disimpan, namun layanan WhatsApp belum aktif ({$gatewayResult['message']})."
        );
    }

    public function update(Request $request, Device $device)
    {
        $this->authorizeOwner($device);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('devices', 'name')->where('user_id', $device->user_id)->ignore($device->id)],
            'phone_number' => 'nullable|string|max:20',
        ], [
            'name.required' => 'Nama perangkat wajib diisi.',
            'name.max' => 'Nama perangkat maksimal 100 karakter.',
            'name.unique' => 'Nama perangkat sudah terdaftar.',
        ]);

        $phone = null;
        if (!empty($validated['phone_number'])) {
            $phoneCheck = $this->validateNormalizedPhone($validated['phone_number'], $device->id);
            if ($phoneCheck['error'] !== null) {
                return back()
                    ->withErrors(['phone_number' => $phoneCheck['error']])
                    ->withInput();
            }
            $phone = $phoneCheck['phone'];
        } elseif ($device->status === 'connected') {
            return back()
                ->withErrors(['phone_number' => 'Perangkat yang sedang terhubung wajib memiliki nomor WhatsApp.'])
                ->withInput();
        }

        if ($device->status === 'connected' && !empty($device->phone_number) && $phone !== $device->phone_number) {
            return back()
                ->withErrors(['phone_number' => 'Nomor WhatsApp perangkat yang sedang terhubung tidak dapat diubah. Putuskan sesi terlebih dahulu jika ingin mengganti nomor.'])
                ->withInput();
        }

        $device->update([
            'name' => $validated['name'],
            'phone_number' => $phone,
        ]);

        return redirect()->route('devices.index')->with('success', 'Data perangkat berhasil diperbarui.');
    }

    public function connect(Request $request, Device $device)
    {
        $this->authorizeOwner($device);

        $validated = $request->validate([
            'phone_number' => 'required|string|max:20',
        ], [
            'phone_number.required' => 'Nomor WhatsApp perangkat wajib diisi untuk menghubungkan.',
        ]);

        $phoneCheck = $this->validateNormalizedPhone($validated['phone_number'], $device->id);
        if ($phoneCheck['error'] !== null) {
            return back()
                ->withErrors(['phone_number' => $phoneCheck['error']])
                ->withInput();
        }

        $coreOwner = $this->otherConnectedCoreDevice($device);
        if ($coreOwner !== null) {
            $device->update([
                'status' => 'disconnected',
                'qr_code' => $this->generateQrPayload($device->session_id),
            ]);

            $ownerDesc = $this->coreOwnerLabel($coreOwner);
            $disconnectHint = (int) $coreOwner->user_id === (int) Auth::id()
                ? " Putuskan {$coreOwner->name} terlebih dahulu."
                : '';

            return back()
                ->withErrors(['phone_number' => "Mode single-sesi hanya mendukung 1 perangkat aktif (saat ini dipakai {$ownerDesc}).{$disconnectHint}"])
                ->withInput();
        }

        $gatewayResult = $this->gateway->getSessionStatus($device);

        if (!$gatewayResult['ok']) {
            return back()
                ->withErrors(['phone_number' => "Tidak dapat menghubungkan {$device->name}: {$gatewayResult['message']}"])
                ->withInput();
        }

        if ($gatewayResult['status'] !== 'connected') {
            $this->syncDeviceFromGatewayResult($device, $gatewayResult);

            return back()
                ->withErrors(['phone_number' => "Perangkat {$device->name} belum tertaut di WhatsApp. Silakan scan QR Code terlebih dahulu."])
                ->withInput();
        }

        $sessionPhone = $gatewayResult['phone_number'] ?? null;
        if ($sessionPhone !== null && $sessionPhone !== $phoneCheck['phone']) {
            return back()
                ->withErrors(['phone_number' => "Nomor (+{$phoneCheck['phone']}) tidak sesuai dengan nomor WhatsApp yang sedang tertaut (+{$sessionPhone})."])
                ->withInput();
        }

        if ($this->phoneBelongsToOtherDevice($sessionPhone ?? $phoneCheck['phone'], $device)) {
            $this->gateway->disconnectSession($device);
            $device->update([
                'status' => 'disconnected',
                'qr_code' => $this->generateQrPayload($device->session_id),
            ]);

            return back()
                ->withErrors(['phone_number' => 'Nomor WhatsApp sesi ini sudah digunakan oleh perangkat lain. Sesi perangkat ini telah diputuskan.'])
                ->withInput();
        }

        $device->update([
            'phone_number' => $sessionPhone ?? $phoneCheck['phone'],
            'status' => 'connected',
            'qr_code' => null,
            'last_active_at' => now(),
        ]);

        return redirect()->route('devices.index')->with('success', "Perangkat {$device->name} berhasil terhubung.");
    }

    public function refreshQr(Device $device)
    {
        $this->authorizeOwner($device);

        $coreOwner = $this->otherConnectedCoreDevice($device);
        if ($coreOwner !== null) {
            $device->update([
                'status' => 'disconnected',
                'qr_code' => $this->generateQrPayload($device->session_id),
            ]);

            $ownerDesc = $this->coreOwnerLabel($coreOwner);
            $disconnectHint = (int) $coreOwner->user_id === (int) Auth::id()
                ? " Putuskan {$coreOwner->name} terlebih dahulu untuk menghubungkan perangkat lain."
                : '';

            return redirect()->route('devices.index')->with(
                'info',
                "Mode single-sesi hanya mendukung 1 perangkat aktif (saat ini dipakai {$ownerDesc}).{$disconnectHint}"
            );
        }

        $gatewayResult = $this->gateway->resetSession($device);

        if ($gatewayResult['ok']) {
            $applied = $this->syncDeviceFromGatewayResult($device, $gatewayResult, $this->generateQrPayload($device->session_id));

            if (!$applied) {
                return redirect()->route('devices.index')->with(
                    'info',
                    "Sesi WhatsApp sedang terhubung ke nomor perangkat lain sehingga {$device->name} tetap berstatus Terputus."
                );
            }

            $msg = $gatewayResult['status'] === 'connected'
                ? "Perangkat {$device->name} sudah terhubung."
                : "Sesi perangkat {$device->name} direset ke Perlu Scan. Silakan scan QR Code baru.";

            return redirect()->route('devices.index')->with('success', $msg);
        }

        $device->update([
            'status' => 'scan_required',
            'qr_code' => $this->generateQrPayload($device->session_id),
        ]);

        return redirect()->route('devices.index')->with(
            'info',
            "QR lokal diperbarui, namun layanan WhatsApp belum terjangkau ({$gatewayResult['message']})."
        );
    }

    public function checkStatus(Device $device)
    {
        $this->authorizeOwner($device);

        $coreOwner = $this->otherConnectedCoreDevice($device);
        if ($coreOwner !== null) {
            if ($device->status === 'scan_required') {
                $device->update(['status' => 'disconnected']);
            }

            return redirect()->route('devices.index')->with(
                'info',
                "Sesi WhatsApp aktif sedang digunakan oleh {$this->coreOwnerLabel($coreOwner)}. {$device->name} tetap berstatus Terputus."
            );
        }

        $gatewayResult = $this->gateway->getSessionStatus($device);

        if ($gatewayResult['ok']) {
            $applied = $this->syncDeviceFromGatewayResult($device, $gatewayResult);

            if (!$applied) {
                return redirect()->route('devices.index')->with(
                    'info',
                    "Nomor WhatsApp sesi ini sudah terdaftar pada perangkat lain. Sesi {$device->name} diputuskan."
                );
            }

            if ($gatewayResult['status'] === 'connected') {
                return redirect()->route('devices.index')->with('success', "Status {$device->name}: Terhubung dan siap mengirim.");
            }

            $statusLabel = $gatewayResult['status'] === 'disconnected' ? 'Terputus' : 'Perlu Scan';

            return redirect()->route('devices.index')->with(
                'info',
                "Status {$device->name}: {$statusLabel}. Silakan scan QR Code."
            );
        }

        return redirect()->route('devices.index')->with(
            'info',
            "Tidak dapat memeriksa status {$device->name} ({$gatewayResult['message']})."
        );
    }

    public function liveStatus(Device $device): JsonResponse
    {
        $this->authorizeOwner($device);

        $coreOwner = $this->otherConnectedCoreDevice($device);
        if ($coreOwner !== null) {
            if ($device->status === 'scan_required') {
                $device->update(['status' => 'disconnected']);
                $device->refresh();
            }

            return response()->json([
                'ok' => true,
                'waha_offline' => false,
                'status' => $device->status,
                'phone_number' => $device->phone_number,
                'message' => "Sesi WhatsApp aktif sedang dipakai oleh {$this->coreOwnerLabel($coreOwner)}.",
                ...$this->qrUrlsFor($device),
            ]);
        }

        $gatewayResult = $this->gateway->getSessionStatus($device);

        if ($gatewayResult['ok']) {
            $applied = $this->syncDeviceFromGatewayResult($device, $gatewayResult);
            $device->refresh();

            if (!$applied) {
                session()->flash('info', "Nomor WhatsApp sesi ini sudah terdaftar pada perangkat lain. Sesi {$device->name} diputuskan.");
            }

            return response()->json([
                'ok' => true,
                'waha_offline' => false,
                'status' => $device->status,
                'phone_number' => $device->phone_number,
                'message' => $applied ? null : 'Nomor WhatsApp sesi ini sudah digunakan perangkat lain. Sesi perangkat ini telah diputuskan.',
                ...$this->qrUrlsFor($device),
            ]);
        }

        return response()->json([
            'ok' => false,
            'waha_offline' => true,
            'status' => $device->status,
            'phone_number' => $device->phone_number,
            'message' => $gatewayResult['message'],
            ...$this->qrUrlsFor($device),
        ]);
    }

    public function disconnect(Device $device)
    {
        $this->authorizeOwner($device);

        $coreOwner = $this->otherConnectedCoreDevice($device);
        $gatewayResult = $coreOwner === null
            ? $this->gateway->disconnectSession($device)
            : ['ok' => true, 'message' => null];

        $device->update([
            'status' => 'disconnected',
            'qr_code' => $this->generateQrPayload($device->session_id),
        ]);

        $msg = $gatewayResult['ok']
            ? "Sesi WhatsApp perangkat {$device->name} berhasil diputuskan."
            : "Perangkat {$device->name} diputuskan secara lokal ({$gatewayResult['message']}).";

        return redirect()->route('devices.index')->with('success', $msg);
    }

    public function destroy(Device $device)
    {
        $this->authorizeOwner($device);

        if ($this->otherConnectedCoreDevice($device) === null) {
            $this->gateway->disconnectSession($device);
        }

        $device->load('broadcasts.attachments');

        foreach ($device->broadcasts as $broadcast) {
            foreach ($broadcast->attachments as $attachment) {
                Storage::disk('public')->delete($attachment->file_path);
            }
            if ($broadcast->attachment_path) {
                Storage::disk('public')->delete($broadcast->attachment_path);
            }
        }

        $deviceName = $device->name;
        $device->delete();

        return redirect()->route('devices.index')->with('success', "Perangkat {$deviceName} berhasil dihapus.");
    }

    /**
     * Normalize device phone number and validate digit length and uniqueness.
     *
     * @return array{phone: ?string, error: ?string}
     */
    private function validateNormalizedPhone(string $rawPhone, ?int $ignoreDeviceId = null): array
    {
        $formattedPhone = PhoneNumber::normalize($rawPhone);

        if (strlen($formattedPhone) < 8) {
            return [
                'phone' => null,
                'error' => 'Nomor WhatsApp harus berisi minimal 8 digit angka yang valid.',
            ];
        }

        $exists = Device::where('phone_number', $formattedPhone)
            ->when($ignoreDeviceId !== null, fn ($q) => $q->where('id', '!=', $ignoreDeviceId))
            ->exists();

        if ($exists) {
            return [
                'phone' => null,
                'error' => 'Nomor WhatsApp sudah digunakan oleh perangkat lain.',
            ];
        }

        return [
            'phone' => $formattedPhone,
            'error' => null,
        ];
    }

    private function generateSessionId(string $name): string
    {
        $slug = Str::slug($name, '_');
        $prefix = $slug !== '' ? Str::limit($slug, 20, '') : 'device';

        do {
            $sessionId = 'aero_' . trim($prefix, '_') . '_' . Str::lower(Str::random(6));
        } while (Device::where('session_id', $sessionId)->exists());

        return $sessionId;
    }

    private function authorizeOwner(Device $device): void
    {
        abort_unless((int) $device->user_id === (int) Auth::id(), 403, 'Anda tidak berhak mengakses perangkat ini.');
    }

    private function isWahaCoreMode(): bool
    {
        return (bool) config('services.whatsapp.waha.core_only', true);
    }

    private function otherConnectedCoreDevice(?Device $excludeDevice = null): ?Device
    {
        if (!$this->isWahaCoreMode()) {
            return null;
        }

        return Device::where('status', 'connected')
            ->when($excludeDevice !== null, fn ($q) => $q->where('id', '!=', $excludeDevice->id))
            ->first();
    }

    private function coreOwnerLabel(Device $coreOwner): string
    {
        return (int) $coreOwner->user_id === (int) Auth::id()
            ? $coreOwner->name
            : 'perangkat pengguna lain';
    }

    private function phoneBelongsToOtherDevice(?string $phone, Device $device): bool
    {
        if (empty($phone)) {
            return false;
        }

        return Device::where('phone_number', $phone)
            ->where('id', '!=', $device->id)
            ->exists();
    }

    private function syncDeviceFromGatewayResult(Device $device, array $gatewayResult, ?string $fallbackQr = null): bool
    {
        $incomingPhone = $gatewayResult['phone_number'] ?? null;
        $phoneConflict = $this->phoneBelongsToOtherDevice($incomingPhone, $device);
        $coreOwner = $this->otherConnectedCoreDevice($device);

        if ($phoneConflict || ($coreOwner !== null && $gatewayResult['status'] === 'connected')) {
            if ($phoneConflict && $coreOwner === null) {
                $this->gateway->disconnectSession($device);
            }

            $device->update([
                'status' => 'disconnected',
                'qr_code' => $fallbackQr ?? $this->generateQrPayload($device->session_id),
            ]);

            return false;
        }

        $isConnected = $gatewayResult['status'] === 'connected';

        $device->update([
            'status' => $gatewayResult['status'],
            'qr_code' => $isConnected
                ? null
                : ($gatewayResult['qr_image'] ?: ($fallbackQr ?? $device->qr_code)),
            'phone_number' => $incomingPhone ?: $device->phone_number,
            'last_active_at' => $isConnected ? now() : $device->last_active_at,
        ]);

        return true;
    }

    /**
     * Build card and zoomed QR image sources for a device.
     *
     * @return array{qr_src: ?string, qr_zoom_src: ?string}
     */
    private function qrUrlsFor(Device $device): array
    {
        if ($device->status === 'connected') {
            return ['qr_src' => null, 'qr_zoom_src' => null];
        }

        $qr = (string) ($device->qr_code ?? '');
        if (str_starts_with($qr, 'data:image/')) {
            return ['qr_src' => $qr, 'qr_zoom_src' => $qr];
        }

        $payload = urlencode($qr !== '' ? $qr : $device->session_id);

        return [
            'qr_src' => 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=' . $payload,
            'qr_zoom_src' => 'https://api.qrserver.com/v1/create-qr-code/?size=320x320&data=' . $payload,
        ];
    }

    private function generateQrPayload(string $sessionId): string
    {
        return 'aero-wa:' . $sessionId . ':' . Str::random(24);
    }
}
