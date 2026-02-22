<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Client extends Model
{
    protected $fillable = [
        'company_name', 'subdomain', 'custom_domain', 'plan_id',
        'status', 'trial_ends_at', 'stripe_customer_id', 'stripe_subscription_id',
        'api_key', 'api_secret', 'timezone',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($client) {
            if (empty($client->api_key)) {
                $client->api_key = Str::random(64);
            }
        });
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function usage()
    {
        return $this->hasMany(ClientUsage::class);
    }

    public function brandKit()
    {
        return $this->hasOne(BrandKit::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['trial', 'active']);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function getCurrentUsage(): ?ClientUsage
    {
        return $this->usage()->where('month', now()->format('Y-m'))->first();
    }
}
