<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentRoutePoint extends Model
{
    protected $fillable = ['rent_route_id', 'lat', 'lng', 'label', 'type', 'sort_order'];

    public function rentRoute(): BelongsTo
    {
        return $this->belongsTo(RentRoute::class);
    }

    public function pricesFrom(): HasMany
    {
        return $this->hasMany(RentRoutePrice::class, 'from_point_id');
    }

    public function pricesTo(): HasMany
    {
        return $this->hasMany(RentRoutePrice::class, 'to_point_id');
    }
}
