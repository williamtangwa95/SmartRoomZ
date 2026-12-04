<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest', function (Blueprint $table) {
            if (! Schema::hasColumn('guest', 'tribe')) {
                $table->string('tribe', 80)->nullable();
            }
            if (! Schema::hasColumn('guest', 'occupation')) {
                $table->string('occupation', 100)->nullable();
            }
            if (! Schema::hasColumn('guest', 'travel_from')) {
                $table->string('travel_from', 100)->nullable();
            }
            if (! Schema::hasColumn('guest', 'travel_to')) {
                $table->string('travel_to', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('guest', function (Blueprint $table) {
            foreach (['tribe', 'occupation', 'travel_from', 'travel_to'] as $col) {
                if (Schema::hasColumn('guest', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
