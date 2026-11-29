<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\SubscriptionPlan;
use App\Services\AdminPanelNotifier;
use App\Services\MagazinePlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(MagazinePlanCatalog $plans): View
    {
        return view('admin.subscriptions.index', [
            'plans' => $plans->adminPlans(),
            'offers' => Coupon::query()->latest()->get(),
        ]);
    }

    public function updatePlans(Request $request, MagazinePlanCatalog $catalog, AdminPanelNotifier $notifications): RedirectResponse
    {
        $plans = $catalog->adminPlans();
        $keys = collect($plans)->pluck('key')->all();
        $rules = [
            'plans' => ['required', 'array:'.implode(',', $keys)],
        ];
        foreach ($keys as $key) {
            $rules['plans.'.$key.'.amount'] = ['required', 'integer', 'between:1,1000000'];
            $rules['plans.'.$key.'.duration_months'] = ['required', 'integer', 'between:1,120'];
        }

        $data = $request->validate($rules);
        DB::transaction(function () use ($data): void {
            foreach ($data['plans'] as $key => $values) {
                SubscriptionPlan::query()->updateOrCreate(
                    ['plan_key' => $key],
                    [
                        'amount' => (int) $values['amount'] * 100,
                        'duration_months' => (int) $values['duration_months'],
                    ],
                );
            }
        });

        $notifications->notifyChange($request, 'updated pricing and duration for', 'Subscription plans', 'All plans');

        return redirect()->route('admin.subscriptions.index')->with('status', 'Subscription prices and durations updated.');
    }

    public function createOffer(MagazinePlanCatalog $plans): View
    {
        return view('admin.subscriptions.offer-form', [
            'offer' => new Coupon,
            'plans' => $plans->adminPlans(),
        ]);
    }

    public function storeOffer(Request $request, MagazinePlanCatalog $plans, AdminPanelNotifier $notifications): RedirectResponse
    {
        $data = $this->validatedOffer($request, $plans);
        $offer = Coupon::create($data);
        $notifications->notifyChange($request, 'created', 'Festival offer', $offer->code);

        return redirect()->route('admin.subscriptions.index')->with('status', 'Festival offer created successfully.');
    }

    public function editOffer(Coupon $offer, MagazinePlanCatalog $plans): View
    {
        return view('admin.subscriptions.offer-form', [
            'offer' => $offer,
            'plans' => $plans->adminPlans(),
        ]);
    }

    public function updateOffer(Request $request, Coupon $offer, MagazinePlanCatalog $plans, AdminPanelNotifier $notifications): RedirectResponse
    {
        $data = $this->validatedOffer($request, $plans, $offer);
        $offer->update($data);
        if ($offer->wasChanged()) {
            $notifications->notifyChange($request, 'updated', 'Festival offer', $offer->code);
        }

        return redirect()->route('admin.subscriptions.index')->with('status', 'Festival offer updated successfully.');
    }

    public function toggleOffer(Request $request, Coupon $offer, AdminPanelNotifier $notifications): RedirectResponse
    {
        $offer->update(['is_active' => ! $offer->is_active]);
        $notifications->notifyChange($request, $offer->is_active ? 'activated' : 'deactivated', 'Festival offer', $offer->code);

        return back()->with('status', 'Festival offer status updated.');
    }

    private function validatedOffer(Request $request, MagazinePlanCatalog $plans, ?Coupon $offer = null): array
    {
        $planKeys = collect($plans->adminPlans())->pluck('key')->all();
        $data = $request->validate([
            'code' => [
                'bail',
                'required',
                'string',
                'max:100',
                'alpha_dash',
                function (string $attribute, mixed $value, \Closure $fail) use ($offer): void {
                    $query = Coupon::query()->whereRaw('UPPER(code) = ?', [strtoupper(trim($value))]);
                    if ($offer) {
                        $query->where('id', '!=', $offer->getKey());
                    }
                    if ($query->exists()) {
                        $fail('The coupon code has already been taken.');
                    }
                },
            ],
            'offer_title' => ['required', 'string', 'max:150'],
            'offer_message' => ['nullable', 'string', 'max:2000'],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'gt:0', 'max:100000', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'eligible_plans' => ['nullable', 'array'],
            'eligible_plans.*' => ['string', Rule::in($planKeys)],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($data['discount_type'] === 'percentage' && (float) $data['discount_value'] > 100) {
            $request->validate(['discount_value' => ['lte:100']]);
        }

        $data['code'] = strtoupper(trim($data['code']));
        $data['eligible_plans'] = $data['eligible_plans'] ?? [];
        $data['is_test'] = false;

        return $data;
    }
}
