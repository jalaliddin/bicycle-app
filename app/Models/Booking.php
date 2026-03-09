<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'rent_route_id',
        'from_point_id',
        'to_point_id',
        'quantity',
        'start_time',
        'end_time',
        'customer_name',
        'customer_email',
        'customer_phone',
        'total_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'total_price' => 'decimal:2',
        ];
    }

    public function rentRoute(): BelongsTo
    {
        return $this->belongsTo(RentRoute::class);
    }

    public function fromPoint(): BelongsTo
    {
        return $this->belongsTo(RentRoutePoint::class, 'from_point_id');
    }

    public function toPoint(): BelongsTo
    {
        return $this->belongsTo(RentRoutePoint::class, 'to_point_id');
    }
}
