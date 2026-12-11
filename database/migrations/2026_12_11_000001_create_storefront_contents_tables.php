<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('storefront_contents')) {
            Schema::create('storefront_contents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->unique();
                $table->longText('draft_json')->nullable();
                $table->longText('published_json')->nullable();
                $table->unsignedInteger('published_version')->default(0);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('storefront_content_versions')) {
            Schema::create('storefront_content_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('vendor_id')->index();
                $table->unsignedInteger('version_number');
                $table->string('label', 120)->nullable();
                $table->string('ui_theme', 30)->nullable();
                $table->longText('content_json');
                $table->timestamp('created_at')->useCurrent();

                $table->index(['vendor_id', 'version_number']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_content_versions');
        Schema::dropIfExists('storefront_contents');
    }
};
