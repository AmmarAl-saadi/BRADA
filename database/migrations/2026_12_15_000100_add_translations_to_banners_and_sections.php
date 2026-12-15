<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('title');
        });

        Schema::table('homepage_sections', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('title');
        });
    }

    public function down(): void
    {
        foreach (['banners', 'homepage_sections'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('translations');
            });
        }
    }
};
