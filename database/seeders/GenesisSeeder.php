<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Device;
use App\Models\Group;
use App\Models\Contact;

class Seeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Data Perangkat Sampel
        $device1 = Device::create([
            'name' => 'CS Utama Kantor',
            'phone_number' => '+62 812-3456-7890',
            'session_id' => 'session_cs_01',
            'status' => 'connected',
            'last_active_at' => now(),
        ]);

        $device2 = Device::create([
            'name' => 'WA Sales 2',
            'phone_number' => null,
            'session_id' => 'session_sales_02',
            'status' => 'scan_required',
        ]);

        // 2. Buat Data Grup Sampel
        $groupVip = Group::create([
            'name' => 'Pelanggan VIP',
            'description' => 'Grup pelanggan prioritas',
            'color' => 'purple',
        ]);

        $groupLeads = Group::create([
            'name' => 'Sales Leads',
            'description' => 'Prospek calon pembeli',
            'color' => 'blue',
        ]);

        // 3. Buat Data Kontak Sampel
        Contact::create([
            'group_id' => $groupVip->id,
            'name' => 'Budi Santoso',
            'phone_number' => '6281298765432',
            'is_valid_wa' => true,
        ]);

        Contact::create([
            'group_id' => $groupLeads->id,
            'name' => 'Siti Wijaya',
            'phone_number' => '6285612345678',
            'is_valid_wa' => true,
        ]);
    }
}
