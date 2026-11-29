@extends('admin.layout')

@section('title', $offer->exists ? 'Edit festival offer' : 'Create festival offer')

@section('content')
    <div class="mb-4">
        <a class="text-decoration-none" href="{{ route('admin.subscriptions.index') }}">&larr; Subscriptions &amp; offers</a>
        <h1 class="h3 mt-3 mb-1">{{ $offer->exists ? 'Edit festival offer' : 'Create festival offer' }}</h1>
        <p class="text-secondary mb-0">Customers apply the coupon code during checkout. Active offers are also shown by the existing offers API.</p>
    </div>

    <div class="card content-card">
        <div class="card-body p-4">
            <form method="post" action="{{ $offer->exists ? route('admin.subscriptions.offers.update', $offer) : route('admin.subscriptions.offers.store') }}">
                @csrf
                @if ($offer->exists)
                    @method('PUT')
                @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="code">Coupon code</label>
                        <input class="form-control" id="code" name="code" value="{{ old('code', $offer->code) }}" maxlength="100" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="offer_title">Offer title</label>
                        <input class="form-control" id="offer_title" name="offer_title" value="{{ old('offer_title', $offer->offer_title) }}" maxlength="150" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="discount_type">Discount type</label>
                        <select class="form-select" id="discount_type" name="discount_type" required>
                            <option value="percentage" @selected(old('discount_type', $offer->discount_type ?: 'percentage') === 'percentage')>Percentage</option>
                            <option value="fixed" @selected(old('discount_type', $offer->discount_type) === 'fixed')>Fixed amount (INR)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="discount_value">Discount value</label>
                        <input class="form-control" type="number" id="discount_value" name="discount_value" min="0.01" step="0.01" value="{{ old('discount_value', $offer->discount_value) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="offer_message">Offer message</label>
                        <textarea class="form-control" id="offer_message" name="offer_message" rows="2" maxlength="2000">{{ old('offer_message', $offer->offer_message) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="starts_at">Starts on</label>
                        <input class="form-control" type="date" id="starts_at" name="starts_at" value="{{ old('starts_at', $offer->starts_at?->toDateString()) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="expires_at">Ends on</label>
                        <input class="form-control" type="date" id="expires_at" name="expires_at" value="{{ old('expires_at', $offer->expires_at?->toDateString()) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="usage_limit">Maximum redemptions</label>
                        <input class="form-control" type="number" id="usage_limit" name="usage_limit" min="1" step="1" value="{{ old('usage_limit', $offer->usage_limit) }}">
                        <div class="form-text">Leave blank for unlimited redemptions, subject to the existing one-use-per-customer rule.</div>
                    </div>
                    <div class="col-md-6">
                        <span class="form-label d-block">Eligible plans</span>
                        <div class="border rounded p-3" style="max-height: 12rem; overflow-y: auto">
                            @php($selectedPlans = old('eligible_plans', $offer->eligible_plans ?? []))
                            @foreach ($plans as $plan)
                                <label class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="eligible_plans[]" value="{{ $plan['key'] }}" @checked(in_array($plan['key'], $selectedPlans, true))>
                                    <span class="form-check-label">{{ $plan['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="form-text">Select no plans to allow this offer on all supported subscription plans.</div>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $offer->exists ? $offer->is_active : true))>
                            <label class="form-check-label" for="is_active">Offer is active</label>
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-primary" type="submit">{{ $offer->exists ? 'Save offer' : 'Create offer' }}</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.subscriptions.index') }}">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
