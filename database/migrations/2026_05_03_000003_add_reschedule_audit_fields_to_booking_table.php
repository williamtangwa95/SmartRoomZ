<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            if (! Schema::hasColumn('booking', 'reschedule_reason')) {
                $table->string('reschedule_reason', 255)->nullable();
            }
            if (! Schema::hasColumn('booking', 'rescheduled_by')) {
                $table->unsignedInteger('rescheduled_by')->nullable()->index();
            }
            if (! Schema::hasColumn('booking', 'rescheduled_at')) {
                $table->dateTime('rescheduled_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            foreach (['reschedule_reason', 'rescheduled_by', 'rescheduled_at'] as $col) {
                if (Schema::hasColumn('booking', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
