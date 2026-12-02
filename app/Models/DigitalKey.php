<?php

namespace App\Models;

use App\Enums\KeyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DigitalKey extends Model
{
    protected $fillable = ['offer_id', 'key', 'status', 'sold_at'];

    /** The activation key itself must never be serialized by accident. */
    protected $hidden = ['key'];

    protected function casts(): array
    {
        return [
            'status' => KeyStatus::class,
            'sold_at' => 'datetime',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function orderItem(): HasOne
    {
        return $this->hasOne(OrderItem::class);
    }
}
