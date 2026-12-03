<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_name', 100);
            $table->string('room_type', 50);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity');
            $table->decimal('price', 10, 2);
            $table->string('image')->nullable();
            $table->string('status')->default('available');
            $table->timestamps();
        });

        Schema::create('cottages', function (Blueprint $table) {
            $table->id();
            $table->string('cottage_name', 100);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity');
            $table->decimal('price', 10, 2);
            $table->string('image')->nullable();
            $table->string('status')->default('available');
            $table->timestamps();
        });

        Schema::create('event_halls', function (Blueprint $table) {
            $table->id();
            $table->string('hall_name', 100);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity');
            $table->decimal('price', 10, 2);
            $table->string('image')->nullable();
            $table->string('status')->default('available');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_halls');
        Schema::dropIfExists('cottages');
        Schema::dropIfExists('rooms');
    }
};
