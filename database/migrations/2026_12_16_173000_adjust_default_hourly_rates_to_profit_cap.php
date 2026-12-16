<?php

use App\Support\StayDurationCalculator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['rooms', 'cottages', 'event_halls'] as $tableName) {
            DB::table($tableName)->get()->each(function (object $row) use ($tableName): void {
                $dailyRate = $row->daily_rate !== null ? (float) $row->daily_rate : (float) $row->price;
                $oldDefault = max(100.0, round($dailyRate * 0.15, 2));
                $currentHourly = $row->hourly_rate !== null ? (float) $row->hourly_rate : $oldDefault;

                // Update auto-initialized rates or any rate higher than daily_rate to the fair profit-capped rate.
                if (abs($currentHourly - $oldDefault) < 0.01 || $currentHourly > $dailyRate) {
                    DB::table($tableName)
                        ->where('id', $row->id)
                        ->update([
                            'hourly_rate' => StayDurationCalculator::suggestedHourlyRate($dailyRate),
                        ]);
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive pricing adjustment; no schema change to revert.
    }
};
