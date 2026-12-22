<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('buyer_addresses')) {
            return;
        }

        Schema::create('buyer_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('buyer_id')->index();
            $table->string('full_name', 120);
            $table->string('phone', 32);
            $table->string('email', 180)->nullable();
            $table->text('address_line');
            $table->string('city', 100);
            $table->string('state', 100)->nullable();
            $table->string('pincode', 20);
            $table->string('landmark', 180)->nullable();
            $table->string('delivery_instructions', 300)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_addresses');
    }
};
