<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentRoutePrice extends Model
{
    protected $fillable = ['rent_route_id', 'from_point_id', 'to_point_id', 'price'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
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
