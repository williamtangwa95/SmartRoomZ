<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            if (! Schema::hasColumn('booking', 'swapped_from_room_id')) {
                $table->unsignedInteger('swapped_from_room_id')->nullable()->after('rescheduled_at');
            }
            if (! Schema::hasColumn('booking', 'swap_reason')) {
                $table->string('swap_reason', 255)->nullable()->after('swapped_from_room_id');
            }
            if (! Schema::hasColumn('booking', 'swapped_by')) {
                $table->unsignedBigInteger('swapped_by')->nullable()->after('swap_reason');
            }
            if (! Schema::hasColumn('booking', 'swapped_at')) {
                $table->dateTime('swapped_at')->nullable()->after('swapped_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            foreach (['swapped_at', 'swapped_by', 'swap_reason', 'swapped_from_room_id'] as $col) {
                if (Schema::hasColumn('booking', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
