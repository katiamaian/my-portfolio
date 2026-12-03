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
            $table->decimal('reservation_fee', 10, 2)->default(0);
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('cancellation_status', 20)->default('none');
            $table->text('cancellation_reason')->nullable();
            $table->decimal('inconvenience_fee', 10, 2)->default(0);
            $table->decimal('refund_amount', 10, 2)->default(0);
            $table->timestamp('cancellation_requested_at')->nullable();
            $table->timestamp('cancellation_processed_at')->nullable();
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

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 50);
            $table->string('reference_code', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('paid');
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->decimal('requested_amount', 10, 2)->default(0);
            $table->decimal('approved_amount', 10, 2)->default(0);
            $table->decimal('inconvenience_fee', 10, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 20);
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'created_at']);
            $table->index(['sender_role', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('refund_requests');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('resort_settings');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'reservation_fee',
                'payment_status',
                'cancellation_status',
                'cancellation_reason',
                'inconvenience_fee',
                'refund_amount',
                'cancellation_requested_at',
                'cancellation_processed_at',
            ]);
        });
    }
};
