<?php

namespace Database\Seeders;

use App\Models\RentRoute;
use App\Models\RentRoutePoint;
use App\Models\RentRoutePrice;
use Illuminate\Database\Seeder;

class RentRouteSeeder extends Seeder
{
    public function run(): void
    {
        $route = RentRoute::create([
            'name' => 'Old City Loop',
            'description' => 'Pick up and return at any of the main gates.',
            'is_active' => true,
        ]);

        $start1 = RentRoutePoint::create([
            'rent_route_id' => $route->id,
            'lat' => 41.3783,
            'lng' => 60.3614,
            'label' => 'West Gate',
            'type' => 'start',
            'sort_order' => 0,
        ]);
        $start2 = RentRoutePoint::create([
            'rent_route_id' => $route->id,
            'lat' => 41.3790,
            'lng' => 60.3620,
            'label' => 'North Gate',
            'type' => 'start',
            'sort_order' => 1,
        ]);
        $end1 = RentRoutePoint::create([
            'rent_route_id' => $route->id,
            'lat' => 41.3785,
            'lng' => 60.3618,
            'label' => 'East Gate',
            'type' => 'end',
            'sort_order' => 0,
        ]);
        $end2 = RentRoutePoint::create([
            'rent_route_id' => $route->id,
            'lat' => 41.3778,
            'lng' => 60.3610,
            'label' => 'South Gate',
            'type' => 'end',
            'sort_order' => 1,
        ]);

        RentRoutePrice::create(['rent_route_id' => $route->id, 'from_point_id' => $start1->id, 'to_point_id' => $end1->id, 'price' => 25000]);
        RentRoutePrice::create(['rent_route_id' => $route->id, 'from_point_id' => $start1->id, 'to_point_id' => $end2->id, 'price' => 30000]);
        RentRoutePrice::create(['rent_route_id' => $route->id, 'from_point_id' => $start2->id, 'to_point_id' => $end1->id, 'price' => 22000]);
        RentRoutePrice::create(['rent_route_id' => $route->id, 'from_point_id' => $start2->id, 'to_point_id' => $end2->id, 'price' => 28000]);
    }
}
