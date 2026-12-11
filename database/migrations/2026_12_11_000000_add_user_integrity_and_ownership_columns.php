<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->index()->after('password');
            $table->boolean('is_active')->default(true)->index()->after('role');
        });

        foreach (['devices', 'groups', 'contacts', 'broadcasts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
        }

        // Jadikan akun pertama yang sudah terdaftar sebagai 'dev' dan wariskan data lama kepadanya
        $firstUser = DB::table('users')->orderBy('id')->first();
        if ($firstUser) {
            DB::table('users')->where('id', $firstUser->id)->update([
                'role' => 'dev',
                'is_active' => true,
            ]);

            foreach (['devices', 'groups', 'contacts', 'broadcasts'] as $tableName) {
                DB::table($tableName)->whereNull('user_id')->update([
                    'user_id' => $firstUser->id,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['broadcasts', 'contacts', 'groups', 'devices'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
