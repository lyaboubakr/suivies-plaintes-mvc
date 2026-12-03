<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddRequesterRoleToJrUsers extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE jr_users MODIFY role VARCHAR(32) NOT NULL DEFAULT 'agent'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (DB::table('jr_users')->where('role', 'requester')->exists()) {
            throw new RuntimeException('Cannot remove the requester role while requester accounts still exist.');
        }

        DB::statement("ALTER TABLE jr_users MODIFY role ENUM('agent', 'super_admin') NOT NULL DEFAULT 'agent'");
    }
}
