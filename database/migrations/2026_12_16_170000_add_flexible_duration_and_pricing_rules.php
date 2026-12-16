<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['rooms', 'cottages', 'event_halls'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->decimal('hourly_rate', 10, 2)->nullable()->after('price');
                $table->decimal('daily_rate', 10, 2)->nullable()->after('hourly_rate');
                $table->decimal('overnight_rate', 10, 2)->nullable()->after('daily_rate');
                $table->decimal('additional_charge', 10, 2)->default(0)->after('overnight_rate');
                $table->unsignedInteger('min_hours')->default(1)->after('additional_charge');
                $table->unsignedInteger('max_hours')->default(72)->after('min_hours');
                $table->unsignedInteger('min_days')->default(1)->after('max_hours');
                $table->unsignedInteger('max_days')->default(60)->after('min_days');
                $table->unsignedInteger('cleaning_buffer_minutes')->default(0)->after('max_days');
            });

            // Initialize independent daily_rate & hourly_rate from existing records without dividing by 24.
            DB::table($tableName)->get()->each(function (object $row) use ($tableName): void {
                $price = (float) $row->price;
                $defaultHourly = max(100.0, round($price * 0.15, 2));

                DB::table($tableName)
                    ->where('id', $row->id)
                    ->update([
                        'daily_rate' => $price,
                        'hourly_rate' => $defaultHourly,
                    ]);
            });
        }

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('duration_type', 20)->default('daily')->after('end_time');
            $table->unsignedInteger('duration_value')->default(1)->after('duration_type');
            $table->boolean('use_overnight_rate')->default(false)->after('duration_value');
            $table->unsignedInteger('cleaning_buffer_minutes')->default(0)->after('use_overnight_rate');
            $table->dateTime('scheduled_start_at')->nullable()->after('cleaning_buffer_minutes');
            $table->dateTime('scheduled_end_at')->nullable()->after('scheduled_start_at');
            $table->timestamp('checked_in_at')->nullable()->after('scheduled_end_at');
            $table->index(['scheduled_start_at', 'scheduled_end_at'], 'bookings_scheduled_window_idx');
        });

        Schema::create('booking_extensions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('duration_type', 20);
            $table->unsignedInteger('duration_value');
            $table->dateTime('previous_end_at');
            $table->dateTime('requested_end_at');
            $table->decimal('additional_price', 10, 2);
            $table->string('payment_reference', 100)->nullable();
            $table->string('payment_proof_path')->nullable();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_extensions');

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropIndex('bookings_scheduled_window_idx');
            $table->dropColumn([
                'duration_type',
                'duration_value',
                'use_overnight_rate',
                'cleaning_buffer_minutes',
                'scheduled_start_at',
                'scheduled_end_at',
                'checked_in_at',
            ]);
        });

        foreach (['rooms', 'cottages', 'event_halls'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn([
                    'hourly_rate',
                    'daily_rate',
                    'overnight_rate',
                    'additional_charge',
                    'min_hours',
                    'max_hours',
                    'min_days',
                    'max_days',
                    'cleaning_buffer_minutes',
                ]);
            });
        }
    }
};
