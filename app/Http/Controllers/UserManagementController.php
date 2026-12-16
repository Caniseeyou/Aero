<?php

namespace App\Http\Controllers;

use App\Models\Broadcast;
use App\Models\Device;
use App\Models\User;
use App\Services\WhatsApp\WhatsAppGatewayInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly WhatsAppGatewayInterface $gateway
    ) {
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        $query = User::withCount(['devices', 'contacts', 'broadcasts'])
            ->where('role', '!=', User::ROLE_DEV)
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 ELSE 1 END")
            ->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $users = $query->get();

        $totalUsers = User::where('role', '!=', User::ROLE_DEV)->count();
        $activeUsers = User::where('role', '!=', User::ROLE_DEV)->where('is_active', true)->count();
        $inactiveUsers = User::where('role', '!=', User::ROLE_DEV)->where('is_active', false)->count();

        $globalStats = $actor->isDev() ? [
            'connected_devices' => Device::where('status', 'connected')->count(),
            'total_devices' => Device::count(),
            'total_broadcasts' => Broadcast::count(),
            'admin_count' => User::where('role', User::ROLE_ADMIN)->count(),
        ] : null;

        return view('users.index', compact(
            'users',
            'totalUsers',
            'activeUsers',
            'inactiveUsers',
            'globalStats'
        ));
    }

    public function store(Request $request)
    {
        $actor = $request->user();

        if ($request->has('email')) {
            $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        }

        $allowedRoles = $actor->isDev()
            ? [User::ROLE_USER, User::ROLE_ADMIN]
            : [User::ROLE_USER];

        $requestedRole = $request->input('role', User::ROLE_USER);
        if (!$actor->isDev() && $requestedRole !== User::ROLE_USER) {
            abort(403, 'Admin hanya dapat membuat akun dengan role User.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', Rule::in($allowedRoles)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->role = $validated['role'] ?? User::ROLE_USER;
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('users.index')->with('success', "Akun {$user->name} ({$user->roleLabel()}) berhasil dibuat.");
    }

    public function updateRole(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->isDev(), 403, 'Hanya Developer yang dapat mengubah role pengguna.');

        if ($user->isDev()) {
            return back()->withErrors(['role' => 'Role Developer bersifat permanen dan tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
        ]);

        $user->role = $validated['role'];
        $user->save();

        return redirect()->route('users.index')->with('success', "Role {$user->name} berhasil diubah menjadi {$user->roleLabel()}.");
    }

    public function toggleStatus(Request $request, User $user)
    {
        $actor = $request->user();

        if ((int) $actor->id === (int) $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if (!$actor->isDev() && $user->role !== User::ROLE_USER) {
            abort(403, 'Admin hanya dapat mengelola status akun User biasa.');
        }

        if ($user->isDev()) {
            return back()->withErrors(['user' => 'Akun Developer bersifat permanen dan tidak dapat dinonaktifkan.']);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        if (!$user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $label = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil {$label}.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $actor = $request->user();

        if ((int) $actor->id === (int) $user->id) {
            return back()->withErrors(['password' => 'Gunakan halaman Profil untuk mengubah kata sandi Anda sendiri.']);
        }

        if (!$actor->isDev() && $user->role !== User::ROLE_USER) {
            abort(403, 'Admin hanya dapat menyetel ulang kata sandi akun User biasa.');
        }

        if ($user->isDev()) {
            return back()->withErrors(['password' => 'Kata sandi akun Developer tidak dapat diubah dari halaman ini.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->password = Hash::make($validated['password']);
        $user->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        return redirect()->route('users.index')->with('success', "Kata sandi {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user)
    {
        $actor = $request->user();

        if ((int) $actor->id === (int) $user->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri dari halaman ini.']);
        }

        if (!$actor->isDev() && $user->role !== User::ROLE_USER) {
            abort(403, 'Admin hanya dapat menghapus akun User biasa.');
        }

        if ($user->isDev()) {
            return back()->withErrors(['user' => 'Akun Developer bersifat permanen dan tidak dapat dihapus.']);
        }

        $user->load(['devices', 'broadcasts.attachments']);
        foreach ($user->devices as $device) {
            if ($device->status === 'connected') {
                $this->gateway->disconnectSession($device);
            }
        }
        foreach ($user->broadcasts as $broadcast) {
            foreach ($broadcast->attachments as $attachment) {
                Storage::disk('public')->delete($attachment->file_path);
            }
            if ($broadcast->attachment_path) {
                Storage::disk('public')->delete($broadcast->attachment_path);
            }
        }

        $name = $user->name;
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return redirect()->route('users.index')->with('success', "Akun {$name} beserta seluruh datanya berhasil dihapus.");
    }
}
