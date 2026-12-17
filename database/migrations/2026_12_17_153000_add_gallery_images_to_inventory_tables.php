<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['rooms', 'cottages', 'event_halls'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'gallery_images')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->text('gallery_images')->nullable()->after('image');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['rooms', 'cottages', 'event_halls'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'gallery_images')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('gallery_images');
                });
            }
        }
    }
};
