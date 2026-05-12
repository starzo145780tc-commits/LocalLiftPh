<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
 
class Voucher extends Model
{
    public const TYPE_FIXED   = 'fixed';
    public const TYPE_PERCENT = 'percent';
 
    protected $fillable = [
        'seller_id',
        'code',
        'type',
        'value',
        'minimum_order',
        'usage_limit',
        'used_count',
        'is_active',
        'starts_at',
        'expires_at',
    ];
 
    protected $casts = [
        'value'         => 'decimal:2',
        'minimum_order' => 'decimal:2',
        'is_active'     => 'boolean',
        'starts_at'     => 'datetime',
        'expires_at'    => 'datetime',
    ];
 
  
 
    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
 
    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }
 
    
    public function isValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }
 
        $now = now();
 
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
 
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }
 
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
 
        return true;
    }
 
   
    public function usedByUser(int $userId): bool
    {
        return $this->usages()->where('user_id', $userId)->exists();
    }
 
    
    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal < (float) $this->minimum_order) {
            return 0.0;
        }
 
        if ($this->type === self::TYPE_PERCENT) {
            return round($subtotal * ((float) $this->value / 100), 2);
        }
 
        
        return min((float) $this->value, $subtotal);
    }
 
    public function typeLabel(): string
    {
        return $this->type === self::TYPE_PERCENT ? 'Percent Off' : 'Fixed Amount Off';
    }
}