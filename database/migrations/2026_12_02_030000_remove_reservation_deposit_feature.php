<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('reservation_fee');
        });

        Schema::dropIfExists('resort_settings');
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('reservation_fee', 10, 2)->default(0);
        });

        Schema::create('resort_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('reservation_fee', 10, 2)->default(0);
            $table->timestamps();
        });

        DB::table('resort_settings')->insert([
            'id' => 1,
            'reservation_fee' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
