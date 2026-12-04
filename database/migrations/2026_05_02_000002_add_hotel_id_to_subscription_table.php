<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscription') && ! Schema::hasColumn('subscription', 'hotelID')) {
            Schema::table('subscription', function (Blueprint $table) {
                $table->unsignedInteger('hotelID')->default(1)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subscription') && Schema::hasColumn('subscription', 'hotelID')) {
            Schema::table('subscription', function (Blueprint $table) {
                $table->dropColumn('hotelID');
            });
        }
    }
};
