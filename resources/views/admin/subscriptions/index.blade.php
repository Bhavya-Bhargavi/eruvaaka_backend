@extends('admin.layout')

@section('title', 'Subscriptions and offers')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Subscriptions &amp; offers</h1>
            <p class="text-secondary mb-0">Manage checkout prices, subscription duration, and festival coupons.</p>
        </div>
        <a class="btn btn-success" href="{{ route('admin.subscriptions.offers.create') }}">Create festival offer</a>
    </div>

    <div class="card content-card mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h5 mb-1">Subscription plans</h2>
            <p class="small text-secondary mb-0">Changes apply to new checkouts; existing subscriptions keep their current expiry dates.</p>
        </div>
        <form method="post" action="{{ route('admin.subscriptions.plans.update') }}">
            @csrf
            @method('PUT')
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Plan</th><th>Plan key</th><th>Amount (INR)</th><th>Duration (months)</th></tr></thead>
                    <tbody>
                    @foreach ($plans as $plan)
                        <tr>
                            <td>{{ $plan['name'] }}</td>
                            <td><code>{{ $plan['key'] }}</code></td>
                            <td><input class="form-control" type="number" name="plans[{{ $plan['key'] }}][amount]" min="1" max="1000000" step="1" value="{{ old('plans.'.$plan['key'].'.amount', $plan['amount']) }}" required></td>
                            <td><input class="form-control" type="number" name="plans[{{ $plan['key'] }}][duration_months]" min="1" max="120" step="1" value="{{ old('plans.'.$plan['key'].'.duration_months', $plan['duration_months']) }}" required></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body text-end"><button class="btn btn-primary" type="submit">Save plan changes</button></div>
        </form>
    </div>

    <div class="card content-card">
        <div class="card-header bg-white py-3"><h2 class="h5 mb-0">Festival offers</h2></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Offer</th><th>Code</th><th>Discount</th><th>Campaign dates</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                @forelse ($offers as $offer)
                    <tr>
                        <td>{{ $offer->offer_title ?: 'Coupon' }}</td>
                        <td><code>{{ $offer->code }}</code></td>
                        <td>{{ $offer->discount_value }}{{ $offer->discount_type === 'percentage' ? '%' : ' INR' }}</td>
                        <td>{{ $offer->starts_at?->format('d M Y') ?: 'Any date' }} – {{ $offer->expires_at?->format('d M Y') ?: 'No end date' }}</td>
                        <td><span class="badge text-bg-{{ $offer->is_active ? 'success' : 'secondary' }}">{{ $offer->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.subscriptions.offers.edit', $offer) }}">Edit</a>
                            <form class="d-inline" method="post" action="{{ route('admin.subscriptions.offers.status', $offer) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-sm btn-outline-{{ $offer->is_active ? 'secondary' : 'success' }}" type="submit">{{ $offer->is_active ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">No festival offers have been created.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
