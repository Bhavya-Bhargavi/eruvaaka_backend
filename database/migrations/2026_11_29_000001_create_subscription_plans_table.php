<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('plan_key')->unique();
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('duration_months');
            $table->timestamps();
        });

        $now = now();
        $plans = [];
        foreach (config('services.razorpay.plans', []) as $key => $plan) {
            $plans[$key] = [
                'plan_key' => $key,
                'amount' => (int) ($plan['amount'] ?? 0),
                'duration_months' => (int) ($plan['months'] ?? (($plan['years'] ?? 1) * 12)),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (['emagazine', 'print_magazine', 'combo'] as $type) {
            foreach (['1year', '3year', '5year'] as $durationKey) {
                $basePlan = config('services.razorpay.plans.'.$durationKey);
                if (! is_array($basePlan)) {
                    continue;
                }

                $key = $type.'_'.$durationKey;
                $plans[$key] = [
                    'plan_key' => $key,
                    'amount' => (int) ($basePlan['amount'] ?? 0),
                    'duration_months' => (int) (($basePlan['years'] ?? 1) * 12),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('subscription_plans')->insert(array_values($plans));
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
