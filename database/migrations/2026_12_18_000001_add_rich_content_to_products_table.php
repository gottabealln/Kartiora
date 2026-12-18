<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'brochure_images')) {
                $table->longText('brochure_images')->nullable()->after('description');
            }
            if (!Schema::hasColumn('products', 'detail_sections')) {
                $table->longText('detail_sections')->nullable()->after('brochure_images');
            }
            if (!Schema::hasColumn('products', 'faqs')) {
                $table->longText('faqs')->nullable()->after('detail_sections');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            foreach (['faqs', 'detail_sections', 'brochure_images'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
