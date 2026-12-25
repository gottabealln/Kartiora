<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('partner_expenses')) {
            Schema::create('partner_expenses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_id')->index();
                $table->date('expense_date')->index();
                $table->string('category', 80)->index();
                $table->string('payee_name', 140)->nullable();
                $table->decimal('amount_inr', 12, 2)->default(0);
                $table->decimal('gst_inr', 12, 2)->default(0);
                $table->string('payment_mode', 40)->default('UPI');
                $table->string('reference_no', 80)->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_expenses');
    }
};
