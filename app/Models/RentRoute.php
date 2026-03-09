<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentRoute extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function points(): HasMany
    {
        return $this->hasMany(RentRoutePoint::class)->orderBy('type')->orderBy('sort_order');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(RentRoutePrice::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function startPoints(): HasMany
    {
        return $this->hasMany(RentRoutePoint::class)->where('type', 'start')->orderBy('sort_order');
    }

    public function endPoints(): HasMany
    {
        return $this->hasMany(RentRoutePoint::class)->where('type', 'end')->orderBy('sort_order');
    }
}
