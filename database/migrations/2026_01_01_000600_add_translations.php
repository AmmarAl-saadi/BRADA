<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('name');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('name');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('title');
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->json('translations')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        foreach (['products', 'categories', 'pages', 'collections'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('translations');
            });
        }
    }
};
