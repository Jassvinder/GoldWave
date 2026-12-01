<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MembershipPlan extends Model
{
    protected $fillable = [
        'code',
        'name',
        'amount',
        'installment_count',
        'product_category',
        'fixed_weight_grams',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fixed_weight_grams' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The plans a joining form offers (Join, member and store "Register", "Add ID"): active only, highest amount first
     * (the one-time price, or the monthly EMI for an EMI plan), ties by id. User request 01-12-2026.
     *
     * @param  Builder<MembershipPlan>  $query
     */
    #[Scope]
    protected function forJoiningForms(Builder $query): void
    {
        $query->where('is_active', true)->orderByDesc('amount')->orderBy('id');
    }

    /** DOMAIN_LOGIC.md §3: null installment_count means a one-time plan (E/F), not an EMI plan. */
    public function isEmiPlan(): bool
    {
        return $this->installment_count !== null;
    }
}
