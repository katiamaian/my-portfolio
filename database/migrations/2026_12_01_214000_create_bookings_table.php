<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('cottage_id')->nullable()->constrained('cottages')->cascadeOnDelete();
            $table->foreignId('event_hall_id')->nullable()->constrained('event_halls')->cascadeOnDelete();
            $table->string('event_type', 100)->nullable();
            $table->date('check_in')->nullable();
            $table->date('check_out')->nullable();
            $table->date('event_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('guests');
            $table->decimal('total_price', 10, 2);
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->index(['room_id', 'status', 'check_in', 'check_out']);
            $table->index(['cottage_id', 'status', 'check_in', 'check_out']);
            $table->index(['event_hall_id', 'status', 'event_date', 'start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
