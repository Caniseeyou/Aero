<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBroadcastJob;
use App\Models\Broadcast;
use App\Models\BroadcastAttachment;
use App\Models\Device;
use App\Models\Group;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BroadcastController extends Controller
{
    public function index(Request $request)
    {
        $query = Broadcast::with(['device', 'group', 'groups', 'contacts', 'attachments', 'logs.contact'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $broadcasts = $query->get();

        $broadcastStates = $broadcasts->mapWithKeys(fn (Broadcast $broadcast) => [
            $broadcast->id => $this->formatBroadcastState($broadcast),
        ]);

        return view('broadcasts.index', compact('broadcasts', 'broadcastStates'));
    }

    public function liveStatus(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $query = Broadcast::with(['device', 'attachments', 'logs.contact'])
            ->where('user_id', Auth::id())
            ->latest();

        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids);
        } else {
            $query->limit(50);
        }

        $broadcasts = $query->get();

        return response()->json([
            'ok' => true,
            'broadcasts' => $broadcasts->mapWithKeys(fn (Broadcast $broadcast) => [
                $broadcast->id => $this->formatBroadcastState($broadcast),
            ]),
        ]);
    }

    private function formatBroadcastState(Broadcast $broadcast): array
    {
        $percent = $broadcast->total_recipients > 0
            ? (int) round(($broadcast->sent_count / $broadcast->total_recipients) * 100)
            : 0;

        return [
            'id' => $broadcast->id,
            'name' => $broadcast->name,
            'status' => $broadcast->status,
            'status_label' => ucfirst($broadcast->status),
            'sent_count' => (int) $broadcast->sent_count,
            'failed_count' => (int) $broadcast->failed_count,
            'total_recipients' => (int) $broadcast->total_recipients,
            'percent' => $percent,
            'device' => ($broadcast->device->name ?? 'Perangkat Dihapus') . ' (' . ($broadcast->device?->phone_number ? '+' . $broadcast->device->phone_number : '-') . ')',
            'message' => $broadcast->message,
            'delay_seconds' => (int) $broadcast->delay_seconds,
            'created_at' => $broadcast->created_at ? $broadcast->created_at->format('d M Y H:i') : '-',
            'created_human' => $broadcast->created_at ? $broadcast->created_at->diffForHumans() : '-',
            'attachments' => $broadcast->attachments->map(fn ($att) => [
                'name' => $att->file_name,
                'url' => asset('storage/' . $att->file_path),
                'size' => $att->file_size >= 1048576
                    ? round($att->file_size / 1048576, 1) . ' MB'
                    : round($att->file_size / 1024) . ' KB',
            ])->values()->all(),
            'logs' => $broadcast->logs->map(fn ($log) => [
                'name' => $log->contact ? ($log->contact->name ?: 'Tanpa Nama') : '-',
                'phone' => $log->phone_number,
                'status' => $log->status,
                'error' => $log->error_message,
                'sent_at' => $log->sent_at ? \Carbon\Carbon::parse($log->sent_at)->format('d M H:i') : '-',
            ])->values()->all(),
        ];
    }

    public function create()
    {
        $userId = Auth::id();
        $devices = Device::where('user_id', $userId)->get();
        $groups = Group::where('user_id', $userId)->withCount('contacts')->get();
        $contacts = Contact::where('user_id', $userId)->with('group')->orderBy('name')->get();
        $duplicate = null;
        $duplicateGroupIds = [];
        $duplicateContactIds = [];

        return view('broadcasts.create', compact(
            'devices',
            'groups',
            'contacts',
            'duplicate',
            'duplicateGroupIds',
            'duplicateContactIds'
        ));
    }

    public function duplicate(Broadcast $broadcast)
    {
        $userId = Auth::id();
        abort_unless((int) $broadcast->user_id === (int) $userId, 403, 'Anda tidak berhak menduplikat campaign ini.');

        $broadcast->load(['groups', 'contacts', 'attachments']);

        $devices = Device::where('user_id', $userId)->get();
        $groups = Group::where('user_id', $userId)->withCount('contacts')->get();
        $contacts = Contact::where('user_id', $userId)->with('group')->orderBy('name')->get();
        $duplicate = $broadcast;

        $duplicateGroupIds = $broadcast->groups->pluck('id')->toArray();
        if (empty($duplicateGroupIds) && $broadcast->group_id) {
            $duplicateGroupIds = [$broadcast->group_id];
        }
        $duplicateContactIds = $broadcast->contacts->pluck('id')->toArray();

        return view('broadcasts.create', compact(
            'devices',
            'groups',
            'contacts',
            'duplicate',
            'duplicateGroupIds',
            'duplicateContactIds'
        ));
    }

    public function store(Request $request)
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'device_id' => ['required', Rule::exists('devices', 'id')->where('user_id', $userId)],
            'group_ids' => 'nullable|array',
            'group_ids.*' => [Rule::exists('groups', 'id')->where('user_id', $userId)],
            'contact_ids' => 'nullable|array',
            'contact_ids.*' => [Rule::exists('contacts', 'id')->where('user_id', $userId)],
            'message' => 'required|string',
            'delay_seconds' => 'nullable|integer|min:1|max:3600',
            'keep_attachment_ids' => 'nullable|array',
            'keep_attachment_ids.*' => [Rule::exists('broadcast_attachments', 'id')->whereIn('broadcast_id', Broadcast::where('user_id', $userId)->select('id'))],
            'attachments' => 'nullable|array|max:10',
            'attachments.*' => 'file|max:20480',
        ]);

        $keepAttachmentCount = count($validated['keep_attachment_ids'] ?? []);
        $newAttachmentCount = count($request->file('attachments', []));
        if (($keepAttachmentCount + $newAttachmentCount) > 10) {
            return back()
                ->withErrors(['attachments' => 'Total lampiran (lama + baru) maksimal 10 file.'])
                ->withInput();
        }

        $groupIds = $validated['group_ids'] ?? [];
        $contactIds = $validated['contact_ids'] ?? [];

        if (empty($groupIds) && empty($contactIds)) {
            return back()
                ->withErrors(['targets' => 'Pilih minimal satu kontak atau satu grup penerima.'])
                ->withInput();
        }

        $status = $request->input('action') === 'draft' ? 'draft' : 'pending';
        $device = Device::where('user_id', $userId)->findOrFail($validated['device_id']);

        if ($status === 'pending' && $device->status !== 'connected') {
            return back()
                ->withErrors(['device_id' => "Perangkat {$device->name} belum terhubung. Hubungkan perangkat di menu Perangkat terlebih dahulu atau simpan sebagai Draft."])
                ->withInput();
        }

        $totalRecipients = $this->countUniqueRecipients($userId, $groupIds, $contactIds);

        if ($status === 'pending' && $totalRecipients === 0) {
            return back()
                ->withErrors(['targets' => 'Grup atau kontak yang dipilih belum memiliki nomor penerima.'])
                ->withInput();
        }

        $broadcast = Broadcast::create([
            'user_id' => $userId,
            'device_id' => $validated['device_id'],
            'group_id' => count($groupIds) === 1 && empty($contactIds) ? $groupIds[0] : null,
            'name' => $validated['name'],
            'message' => $validated['message'],
            'attachment_path' => null,
            'delay_seconds' => $validated['delay_seconds'] ?? 60,
            'status' => $status,
            'total_recipients' => $totalRecipients,
            'sent_count' => 0,
            'failed_count' => 0,
        ]);

        $firstAttachmentPath = null;
        if ($request->filled('keep_attachment_ids')) {
            $oldAttachments = BroadcastAttachment::whereIn('id', $validated['keep_attachment_ids'])->get();
            foreach ($oldAttachments as $oldAttachment) {
                if (Storage::disk('public')->exists($oldAttachment->file_path)) {
                    $ext = pathinfo($oldAttachment->file_path, PATHINFO_EXTENSION);
                    $newPath = 'broadcasts/' . Str::random(40) . ($ext ? '.' . $ext : '');
                    Storage::disk('public')->copy($oldAttachment->file_path, $newPath);

                    $broadcast->attachments()->create([
                        'file_path' => $newPath,
                        'file_name' => $oldAttachment->file_name,
                        'mime_type' => $oldAttachment->mime_type,
                        'file_size' => $oldAttachment->file_size,
                    ]);

                    if (!$firstAttachmentPath) {
                        $firstAttachmentPath = $newPath;
                    }
                }
            }
        }

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('broadcasts', 'public');

                $broadcast->attachments()->create([
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);

                if (!$firstAttachmentPath) {
                    $firstAttachmentPath = $path;
                }
            }
        }

        if ($firstAttachmentPath) {
            $broadcast->update(['attachment_path' => $firstAttachmentPath]);
        }

        if (!empty($groupIds)) {
            $broadcast->groups()->attach($groupIds);
        }
        if (!empty($contactIds)) {
            $broadcast->contacts()->attach($contactIds);
        }

        if ($status === 'pending') {
            ProcessBroadcastJob::dispatch($broadcast->id);
        }

        $successMessage = $status === 'draft'
            ? 'Draft campaign berhasil disimpan!'
            : 'Campaign broadcast baru berhasil dibuat!';

        return redirect()->route('broadcasts.index')->with('success', $successMessage);
    }

    public function sendDraft(Request $request, Broadcast $broadcast)
    {
        abort_unless((int) $broadcast->user_id === (int) Auth::id(), 403, 'Anda tidak berhak mengirim campaign ini.');

        if ($broadcast->status === 'draft') {
            $device = $broadcast->device;
            if (!$device || $device->status !== 'connected') {
                $errorMsg = 'Perangkat pengirim belum terhubung. Hubungkan perangkat di menu Perangkat terlebih dahulu.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => $errorMsg,
                    ], 422);
                }

                return redirect()->route('broadcasts.index')->withErrors(['device_id' => $errorMsg]);
            }

            $groupIds = $broadcast->groups()->pluck('groups.id')->all();
            if (empty($groupIds) && $broadcast->group_id) {
                $groupIds = [$broadcast->group_id];
            }
            $contactIds = $broadcast->contacts()->pluck('contacts.id')->all();

            $actualRecipients = (!empty($groupIds) || !empty($contactIds))
                ? $this->countUniqueRecipients((int) $broadcast->user_id, $groupIds, $contactIds)
                : 0;

            if ($actualRecipients === 0) {
                $emptyMsg = 'Target grup atau kontak pada draft ini tidak memiliki nomor penerima.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'message' => $emptyMsg,
                    ], 422);
                }

                return redirect()->route('broadcasts.index')->withErrors(['targets' => $emptyMsg]);
            }

            $broadcast->total_recipients = $actualRecipients;

            $broadcast->status = 'pending';
            $broadcast->save();
            ProcessBroadcastJob::dispatch($broadcast->id);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Campaign berhasil masuk antrean pengiriman.',
                    'broadcast' => $this->formatBroadcastState($broadcast->fresh(['device', 'attachments', 'logs.contact'])),
                ]);
            }

            return redirect()->route('broadcasts.index')->with('success', 'Campaign berhasil masuk antrean pengiriman.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => 'Campaign tidak berada dalam status draft.',
            ], 422);
        }

        return redirect()->route('broadcasts.index');
    }

    public function destroy(Broadcast $broadcast)
    {
        abort_unless((int) $broadcast->user_id === (int) Auth::id(), 403, 'Anda tidak berhak menghapus campaign ini.');

        foreach ($broadcast->attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        if ($broadcast->attachment_path) {
            Storage::disk('public')->delete($broadcast->attachment_path);
        }

        $broadcast->delete();

        return redirect()->route('broadcasts.index')->with('success', 'Riwayat campaign berhasil dihapus.');
    }

    /**
     * Count unique recipient contacts owned by a user across selected groups and contacts.
     *
     * @param  array<int|string>  $groupIds
     * @param  array<int|string>  $contactIds
     */
    private function countUniqueRecipients(int $userId, array $groupIds, array $contactIds): int
    {
        return Contact::where('user_id', $userId)
            ->where(function ($q) use ($groupIds, $contactIds) {
                if (!empty($groupIds)) {
                    $q->whereIn('group_id', $groupIds);
                }
                if (!empty($contactIds)) {
                    $q->orWhereIn('id', $contactIds);
                }
            })->count();
    }
}
