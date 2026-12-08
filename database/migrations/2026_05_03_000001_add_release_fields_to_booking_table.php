<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            if (! Schema::hasColumn('booking', 'release_reason')) {
                $table->string('release_reason', 255)->nullable();
            }
            if (! Schema::hasColumn('booking', 'released_by')) {
                $table->unsignedInteger('released_by')->nullable()->index();
            }
            if (! Schema::hasColumn('booking', 'released_at')) {
                $table->dateTime('released_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            foreach (['release_reason', 'released_by', 'released_at'] as $col) {
                if (Schema::hasColumn('booking', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
