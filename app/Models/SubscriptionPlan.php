<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['plan_key', 'amount', 'duration_months'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'duration_months' => 'integer',
        ];
    }
}
