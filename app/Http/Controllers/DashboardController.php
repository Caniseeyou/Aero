<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Device;
use App\Models\Broadcast;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        // Hitung statistik ringkasan per user
        $totalContacts = Contact::where('user_id', $userId)->count();
        $activeDevices = Device::where('user_id', $userId)->where('status', 'connected')->count();
        $totalDevices = Device::where('user_id', $userId)->count();
        $totalBroadcasts = Broadcast::where('user_id', $userId)->count();
        $totalMessagesSent = Broadcast::where('user_id', $userId)->sum('sent_count');

        // Ambil data perangkat & broadcast terbaru milik user
        $recentDevices = Device::where('user_id', $userId)->latest()->take(4)->get();
        $recentBroadcasts = Broadcast::with(['device', 'group', 'groups', 'contacts'])
            ->where('user_id', $userId)
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalContacts',
            'activeDevices',
            'totalDevices',
            'totalBroadcasts',
            'totalMessagesSent',
            'recentDevices',
            'recentBroadcasts'
        ));
    }
}
