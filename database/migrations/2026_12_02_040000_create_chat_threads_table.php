<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        DB::table('chat_messages')
            ->select('customer_id')
            ->selectRaw('MIN(created_at) AS created_at')
            ->selectRaw('MAX(updated_at) AS updated_at')
            ->groupBy('customer_id')
            ->orderBy('customer_id')
            ->get()
            ->each(static function (object $thread): void {
                DB::table('chat_threads')->insert([
                    'customer_id' => $thread->customer_id,
                    'created_at' => $thread->created_at,
                    'updated_at' => $thread->updated_at,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_threads');
    }
};
