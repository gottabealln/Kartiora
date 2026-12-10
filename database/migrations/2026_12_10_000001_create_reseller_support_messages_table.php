<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reseller_support_messages')) {
            Schema::create('reseller_support_messages', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('reseller_id')->index();
                $table->string('sender_role', 20)->default('reseller'); // reseller | superadmin
                $table->text('message');
                $table->boolean('is_read')->default(false);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_support_messages');
    }
};
