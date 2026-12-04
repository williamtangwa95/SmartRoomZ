<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend hotel table with property_type and status
        Schema::table('hotel', function (Blueprint $table) {
            if (! Schema::hasColumn('hotel', 'property_type')) {
                $table->string('property_type', 40)->default('Lodge')->after('name');
            }
            if (! Schema::hasColumn('hotel', 'status')) {
                $table->string('status', 20)->default('Active')->after('OperationHours');
            }
        });

        // 2. Allow staff.hotelID to be nullable for platform-level Super Admin
        Schema::table('staff', function (Blueprint $table) {
            $table->unsignedInteger('hotelID')->nullable()->change();
        });

        // 3. Add hotelID tenant column to all remaining tenant-scoped tables
        $tenantTables = ['roomtype', 'guest', 'booking', 'payment', 'cashreceive', 'expenses'];
        foreach ($tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'hotelID')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedInteger('hotelID')->default(1)->index();
                });
            }
        }

        // 4. Ensure Super Admin role (roleID = 5) exists
        if (Schema::hasTable('role') && ! DB::table('role')->where('roleID', 5)->exists()) {
            DB::table('role')->insert([
                'roleID' => 5,
                'rolename' => 'Super Admin',
            ]);
        }

        // 5. Ensure a default Super Admin account exists if staff table is already populated
        if (Schema::hasTable('staff') && DB::table('staff')->count() > 0 && ! DB::table('staff')->where('roleID', 5)->exists()) {
            DB::table('staff')->insert([
                'firstname' => 'Super',
                'lastname' => 'Admin',
                'gender' => 'Male',
                'position' => 'Super Admin',
                'salary' => '0.00',
                'dateofbirth' => '1990-01-01',
                'phonenumber' => '0700000000',
                'status' => 'Active',
                'email' => 'superadmin@smartroomz.com',
                'hiredate' => '2024-01-01',
                'password' => Hash::make('password'),
                'profilepicture' => 'NULL',
                'roleID' => 5,
                'hotelID' => null,
            ]);
        }
    }

    public function down(): void
    {
        $tenantTables = ['roomtype', 'guest', 'booking', 'payment', 'cashreceive', 'expenses'];
        foreach ($tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'hotelID')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('hotelID');
                });
            }
        }

        Schema::table('hotel', function (Blueprint $table) {
            if (Schema::hasColumn('hotel', 'property_type')) {
                $table->dropColumn('property_type');
            }
            if (Schema::hasColumn('hotel', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
