<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Device;
use App\Models\Group;
use App\Services\WhatsApp\WhatsAppGatewayInterface;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    public function __construct(
        private readonly WhatsAppGatewayInterface $gateway
    ) {
    }
    public function index(Request $request)
    {
        $userId = Auth::id();
        $query = Contact::where('user_id', $userId)->with('group')->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $phoneVariants = PhoneNumber::searchVariants($search);

            $query->where(function ($q) use ($search, $phoneVariants) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%");

                foreach ($phoneVariants as $variant) {
                    $q->orWhere('phone_number', 'like', "%{$variant}%");
                }
            });
        }

        if ($request->filled('group_id')) {
            if ($request->group_id === 'none') {
                $query->whereNull('group_id');
            } else {
                $query->where('group_id', $request->group_id);
            }
        }

        if ($request->filled('gender')) {
            if ($request->gender === 'none') {
                $query->whereNull('gender');
            } else {
                $query->where('gender', $request->gender);
            }
        }

        $contacts = $query->get();
        $groups = Group::where('user_id', $userId)->withCount('contacts')->orderBy('name')->get();

        $totalContacts = Contact::where('user_id', $userId)->count();
        $totalGroups = Group::where('user_id', $userId)->count();
        $validWaCount = Contact::where('user_id', $userId)->where('is_valid_wa', true)->count();

        return view('contacts.index', compact(
            'contacts',
            'groups',
            'totalContacts',
            'totalGroups',
            'validWaCount'
        ));
    }

    public function store(Request $request)
    {
        $userId = Auth::id();
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone_number' => 'required|string|max:20',
            'institution' => 'nullable|string|max:150',
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'group_id' => ['nullable', Rule::exists('groups', 'id')->where('user_id', $userId)],
            'is_valid_wa' => 'nullable|boolean',
        ]);

        $phoneCheck = $this->validateNormalizedPhone($validated['phone_number'], $userId);
        if ($phoneCheck['error'] !== null) {
            return back()
                ->withErrors(['phone_number' => $phoneCheck['error']])
                ->withInput();
        }

        $name = trim((string) ($validated['name'] ?? ''));
        $institution = trim((string) ($validated['institution'] ?? ''));
        $isValidWa = $request->boolean('is_valid_wa', true);

        $check = $this->verifyPhoneAcrossConnectedDevices($userId, $phoneCheck['phone']);
        if ($check !== null && $check['ok']) {
            $isValidWa = (bool) $check['exists'];
        }

        $contact = Contact::create([
            'user_id' => $userId,
            'name' => $name !== '' ? $name : null,
            'phone_number' => $phoneCheck['phone'],
            'institution' => $institution !== '' ? $institution : null,
            'gender' => $validated['gender'] ?? null,
            'group_id' => $validated['group_id'] ?? null,
            'is_valid_wa' => $isValidWa,
        ]);

        return redirect()->route('contacts.index')->with('success', 'Kontak baru berhasil ditambahkan.');
    }

    public function update(Request $request, Contact $contact)
    {
        $userId = Auth::id();
        abort_unless((int) $contact->user_id === (int) $userId, 403, 'Anda tidak berhak mengubah kontak ini.');

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone_number' => 'required|string|max:20',
            'institution' => 'nullable|string|max:150',
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'group_id' => ['nullable', Rule::exists('groups', 'id')->where('user_id', $userId)],
            'is_valid_wa' => 'nullable|boolean',
        ]);

        $phoneCheck = $this->validateNormalizedPhone($validated['phone_number'], $userId, $contact->id);
        if ($phoneCheck['error'] !== null) {
            return back()
                ->withErrors(['phone_number' => $phoneCheck['error']])
                ->withInput();
        }

        $name = trim((string) ($validated['name'] ?? ''));
        $institution = trim((string) ($validated['institution'] ?? ''));

        $contact->update([
            'name' => $name !== '' ? $name : null,
            'phone_number' => $phoneCheck['phone'],
            'institution' => $institution !== '' ? $institution : null,
            'gender' => $validated['gender'] ?? null,
            'group_id' => $validated['group_id'] ?? null,
            'is_valid_wa' => $request->boolean('is_valid_wa', false),
        ]);

        return redirect()->route('contacts.index')->with('success', 'Data kontak berhasil diperbarui.');
    }

    public function destroy(Contact $contact)
    {
        abort_unless((int) $contact->user_id === (int) Auth::id(), 403, 'Anda tidak berhak menghapus kontak ini.');

        $contact->delete();

        return redirect()->route('contacts.index')->with('success', 'Kontak berhasil dihapus.');
    }

    public function verifyWa(Contact $contact)
    {
        $userId = Auth::id();
        abort_unless((int) $contact->user_id === (int) $userId, 403, 'Anda tidak berhak memverifikasi kontak ini.');

        $check = $this->verifyPhoneAcrossConnectedDevices($userId, $contact->phone_number);

        if ($check === null) {
            return redirect()->route('contacts.index')->withErrors([
                'wa_verify' => 'Hubungkan minimal satu perangkat WhatsApp di menu Perangkat untuk mengecek nomor.',
            ]);
        }

        $name = trim((string) $contact->name);
        $targetDesc = $name !== ''
            ? "{$name} (+{$contact->phone_number})"
            : "+{$contact->phone_number}";

        if (!$check['ok']) {
            return redirect()->route('contacts.index')->with(
                'info',
                "Tidak dapat memverifikasi {$targetDesc} ({$check['message']})."
            );
        }

        $exists = (bool) $check['exists'];
        $contact->update(['is_valid_wa' => $exists]);

        if ($exists) {
            return redirect()->route('contacts.index')->with('success', "Nomor {$targetDesc} terdaftar di WhatsApp.");
        }

        return redirect()->route('contacts.index')->with('info', "Nomor {$targetDesc} tidak terdaftar di WhatsApp.");
    }

    public function import(Request $request)
    {
        $userId = Auth::id();

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
            'group_id' => ['nullable', Rule::exists('groups', 'id')->where('user_id', $userId)],
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'Gagal membaca file CSV yang diunggah.']);
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = str_contains((string) $firstLine, ';') ? ';' : ',';

        $existingPhones = Contact::where('user_id', $userId)->pluck('phone_number')->flip()->all();
        $imported = 0;
        $skippedDuplicate = 0;

        while (($row = fgetcsv($handle, 1000, $delimiter)) !== false) {
            if (empty($row)) {
                continue;
            }

            $col0 = trim(ltrim((string) ($row[0] ?? ''), "\xEF\xBB\xBF"));

            if (count($row) === 1) {
                $name = null;
                $rawPhone = $col0;
                $institution = null;
                $gender = null;
            } else {
                $name = $col0 !== '' ? $col0 : null;
                $rawPhone = trim((string) ($row[1] ?? ''));
                $rawInstitution = trim((string) ($row[2] ?? ''));
                $institution = $rawInstitution !== '' ? mb_substr($rawInstitution, 0, 150) : null;
                $gender = $this->normalizeGender($row[3] ?? null);
            }

            $phone = $this->formatPhoneNumber($rawPhone);

            if (strlen($phone) < 8 || strlen($phone) > 20 || ($name !== null && in_array(strtolower($name), ['nama', 'name', 'nama kontak']))) {
                continue;
            }

            if (isset($existingPhones[$phone])) {
                $skippedDuplicate++;
                continue;
            }

            Contact::create([
                'user_id' => $userId,
                'name' => $name,
                'phone_number' => $phone,
                'institution' => $institution,
                'gender' => $gender,
                'group_id' => $request->input('group_id') ?: null,
                'is_valid_wa' => true,
            ]);
            $existingPhones[$phone] = true;
            $imported++;
        }

        fclose($handle);

        if ($imported === 0 && $skippedDuplicate === 0) {
            return back()->withErrors([
                'file' => 'Tidak ada data kontak valid yang dapat diimpor. Pastikan format CSV: Nama,NomorWA atau NomorWA.',
            ]);
        }

        $message = "{$imported} kontak berhasil diimpor.";
        if ($skippedDuplicate > 0) {
            $message .= " {$skippedDuplicate} nomor duplikat dilewati.";
        }

        return redirect()->route('contacts.index')->with('success', $message);
    }

    public function storeGroup(Request $request)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('groups', 'name')->where('user_id', $userId)],
        ], [
            'name.required' => 'Nama grup wajib diisi.',
            'name.max' => 'Nama grup maksimal 100 karakter.',
            'name.unique' => 'Nama grup sudah ada.',
        ]);

        Group::create([
            'user_id' => $userId,
            'name' => $validated['name'],
        ]);

        return redirect()->route('contacts.index')->with('success', 'Grup baru berhasil dibuat.');
    }

    public function destroyGroup(Group $group)
    {
        abort_unless((int) $group->user_id === (int) Auth::id(), 403, 'Anda tidak berhak menghapus grup ini.');

        $group->delete();

        return redirect()->route('contacts.index')->with('success', 'Grup berhasil dihapus.');
    }

    public function destroyAllGroups()
    {
        $userId = Auth::id();

        if (Group::where('user_id', $userId)->count() === 0) {
            return redirect()->route('contacts.index');
        }

        Group::where('user_id', $userId)->delete();

        return redirect()->route('contacts.index')->with('success', 'Semua grup berhasil dihapus.');
    }

    /**
     * Normalize a raw phone number and check length and uniqueness per user.
     *
     * @return array{phone: ?string, error: ?string}
     */
    private function validateNormalizedPhone(string $rawPhone, int $userId, ?int $ignoreContactId = null): array
    {
        $formattedPhone = $this->formatPhoneNumber($rawPhone);

        if (strlen($formattedPhone) < 8) {
            return [
                'phone' => null,
                'error' => 'Nomor WhatsApp harus berisi minimal 8 digit angka yang valid.',
            ];
        }

        $exists = Contact::where('user_id', $userId)
            ->where('phone_number', $formattedPhone)
            ->when($ignoreContactId !== null, fn ($q) => $q->where('id', '!=', $ignoreContactId))
            ->exists();

        if ($exists) {
            return [
                'phone' => null,
                'error' => 'Nomor WhatsApp sudah terdaftar.',
            ];
        }

        return [
            'phone' => $formattedPhone,
            'error' => null,
        ];
    }

    private function formatPhoneNumber(string $phone): string
    {
        return PhoneNumber::normalize($phone);
    }

    private function normalizeGender(?string $raw): ?string
    {
        $val = strtolower(trim((string) $raw));
        if ($val === '') {
            return null;
        }

        return match ($val) {
            'l', 'laki', 'laki-laki', 'pria', 'm', 'male' => 'Laki-laki',
            'p', 'perempuan', 'wanita', 'f', 'female' => 'Perempuan',
            default => null,
        };
    }

    /**
     * Try verifying a phone number across all connected devices, syncing stale sessions if a device expired in WAHA.
     *
     * @return ?array{ok: bool, exists: ?bool, chat_id: ?string, message: ?string}
     */
    private function verifyPhoneAcrossConnectedDevices(int $userId, string $phone): ?array
    {
        $devices = Device::where('user_id', $userId)
            ->where('status', 'connected')
            ->orderByDesc('last_active_at')
            ->latest('id')
            ->get();

        if ($devices->isEmpty()) {
            return null;
        }

        $lastFailure = null;

        foreach ($devices as $device) {
            $check = $this->gateway->checkNumberExists($device, $phone);
            if ($check['ok']) {
                return $check;
            }

            $lastFailure = $check;

            // Check whether this device's WAHA session actually expired/disconnected so other active devices can be tried.
            $liveStatus = $this->gateway->getSessionStatus($device);
            if ($liveStatus['ok'] && $liveStatus['status'] !== 'connected') {
                $device->update([
                    'status' => $liveStatus['status'],
                    'qr_code' => $liveStatus['qr_image'] ?: $device->qr_code,
                ]);
                continue;
            }

            if (!$liveStatus['ok']) {
                return $check;
            }
        }

        return $lastFailure;
    }
}
