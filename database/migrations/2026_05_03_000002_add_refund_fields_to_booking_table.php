<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            if (! Schema::hasColumn('booking', 'refund_amount')) {
                $table->decimal('refund_amount', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('booking', 'refund_method')) {
                $table->string('refund_method', 50)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table) {
            foreach (['refund_amount', 'refund_method'] as $col) {
                if (Schema::hasColumn('booking', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
