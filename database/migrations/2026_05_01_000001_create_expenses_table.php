<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id('expenseID');
                $table->string('title', 150);
                $table->string('category', 80);
                $table->decimal('amount', 12, 2);
                $table->string('payment_method', 50)->default('Cash');
                $table->date('expense_date');
                $table->string('reference_no', 100)->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('staffID')->nullable();
                $table->timestamps();

                $table->index('expense_date');
                $table->index('category');
                $table->index('staffID');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
