<?php

namespace App\Services;

use App\Models\SubscriptionPlan;

class MagazinePlanCatalog
{
    public function normalizeKey(string $key): string
    {
        return $key === 'yearly' ? '1year' : $key;
    }

    public function get(string $key): ?array
    {
        $normalizedKey = $this->normalizeKey($key);
        $plan = config('services.razorpay.plans.'.$normalizedKey);

        if (!is_array($plan)) {
            if (!preg_match('/^(emagazine|print_magazine|combo)_(1year|3year|5year)$/', $normalizedKey, $matches)) {
                return null;
            }

            $durationPlan = config('services.razorpay.plans.'.$matches[2]);
            if (!is_array($durationPlan)) {
                return null;
            }

            $products = match ($matches[1]) {
                'emagazine' => ['emagazine'],
                'print_magazine' => ['print_magazine'],
                default => ['emagazine', 'print_magazine'],
            };

            $plan = array_merge($durationPlan, [
                'name' => ucfirst(str_replace('_', ' ', $matches[1])).' '.$durationPlan['name'],
                'type' => $matches[1],
                'products' => $products,
            ]);
        }

        $storedPlan = SubscriptionPlan::query()->where('plan_key', $normalizedKey)->first();
        if ($storedPlan) {
            $plan['amount'] = $storedPlan->amount;
            $plan['months'] = $storedPlan->duration_months;
            if (isset($plan['years'])) {
                if ($storedPlan->duration_months % 12 === 0) {
                    $plan['years'] = (int) ($storedPlan->duration_months / 12);
                } else {
                    unset($plan['years']);
                }
            }
        }

        return $plan;
    }

    public function productsFor(string $planKey): array
    {
        $plan = $this->get($planKey);

        if ($plan && isset($plan['products']) && is_array($plan['products'])) {
            return $plan['products'];
        }

        return in_array($planKey, ['emagazine', 'print_magazine'], true) ? [$planKey] : [];
    }

    public function amountFor(array $plan): ?int
    {
        if (!(bool) config('services.razorpay.test_mode', false)) {
            return (int) ($plan['amount'] ?? 0);
        }

        $keyId = (string) config('services.razorpay.key_id', '');
        $testAmount = (int) config('services.razorpay.test_amount', 200);

        if (!str_starts_with($keyId, 'rzp_test_') || $testAmount < 100) {
            return null;
        }

        return $testAmount;
    }

    public function entitlementPlanFor(string $product): string
    {
        return (string) config('services.razorpay.entitlement_plans.'.$product, $product);
    }

    public function publicPlans(): array
    {
        return collect(config('services.razorpay.plans', []))
            ->reject(fn (array $plan): bool => ($plan['type'] ?? null) === 'legacy')
            ->map(function (array $configuredPlan, string $key): array {
                $plan = $this->get($key) ?? $configuredPlan;
                $years = $plan['years'] ?? null;
                $months = $plan['months'] ?? null;
                $result = [
                    'id' => (string) ($years ?? $key),
                    'key' => $key,
                    'name' => $plan['name'] ?? $key,
                    'type' => $plan['type'] ?? 'subscription',
                    'price' => (int) (($this->amountFor($plan) ?? (int) $plan['amount']) / 100),
                    'currency' => 'INR',
                    'products' => $plan['products'] ?? [],
                ];

                if ($years !== null) {
                    $result['years'] = (int) $years;
                    $yearlyPlan = $this->get('1year');
                    $result['base_yearly_price'] = (int) (($yearlyPlan['amount'] ?? 0) / 100);
                }

                if ($months !== null) {
                    $result['months'] = (int) $months;
                }

                return $result;
            })
            ->values()
            ->all();
    }

    public function adminPlans(): array
    {
        $keys = array_keys(config('services.razorpay.plans', []));
        foreach (['emagazine', 'print_magazine', 'combo'] as $type) {
            foreach (['1year', '3year', '5year'] as $duration) {
                $keys[] = $type.'_'.$duration;
            }
        }

        return collect(array_unique($keys))
            ->map(function (string $key): ?array {
                $plan = $this->get($key);
                if (!$plan) {
                    return null;
                }

                return [
                    'key' => $key,
                    'name' => $plan['name'] ?? $key,
                    'amount' => (int) (($plan['amount'] ?? 0) / 100),
                    'duration_months' => (int) ($plan['months'] ?? (($plan['years'] ?? 1) * 12)),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
