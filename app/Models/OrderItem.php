<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'offer_id', 'digital_key_id', 'price_cents'];

    protected function casts(): array
    {
        return ['price_cents' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function digitalKey(): BelongsTo
    {
        return $this->belongsTo(DigitalKey::class);
    }
}
