<?php

namespace App\Http\Controllers;

use App\Models\RentRoute;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $rentRoutes = RentRoute::where('is_active', true)
            ->with(['points', 'prices'])
            ->get()
            ->map(fn (RentRoute $route) => [
                'id' => $route->id,
                'name' => $route->name,
                'description' => $route->description,
                'points' => $route->points->map(fn ($p) => [
                    'id' => $p->id,
                    'lat' => (float) $p->lat,
                    'lng' => (float) $p->lng,
                    'label' => $p->label,
                    'type' => $p->type,
                ]),
                'prices' => $route->prices->map(fn ($pr) => [
                    'from_point_id' => $pr->from_point_id,
                    'to_point_id' => $pr->to_point_id,
                    'price' => (float) $pr->price,
                ]),
            ]);

        return Inertia::render('Welcome', [
            'canRegister' => Features::enabled(Features::registration()),
            'rentRoutes' => $rentRoutes,
        ]);
    }
}
