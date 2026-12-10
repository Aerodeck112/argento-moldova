<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyTerms extends Model
{
    protected $guarded = [];

    protected $table = 'company_terms';

    public const TERM_DAYS = [0, 15, 20, 30, 45, 60];

    public const TERM_DAYS_EXCEPTION = 90;

    protected $casts = ['term_exception' => 'boolean', 'pickup_only' => 'boolean', 'valid_from' => 'date', 'valid_to' => 'date', 'decided_at' => 'datetime'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function discounts()
    {
        return $this->hasMany(CompanyTermDiscount::class, 'company_terms_id');
    }

    public function itemExceptions()
    {
        return $this->hasMany(CompanyTermItem::class, 'company_terms_id');
    }

    public function proposer()
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
